# 02 — Arsitektur Sistem

Dokumen ini punya dua lapis yang sengaja dipisah agar tidak saling menyesatkan:

- **§1–§2 — arsitektur yang berjalan hari ini**, diturunkan dari kode di repositori ini (Laravel 13.46, PHP 8.3).
- **§3–§11 — desain target** dari fase perencanaan (modular monolith, 14 modul, MySQL + Redis, SSE). Bagian ini adalah arah, bukan keadaan.

Bila keduanya berbeda, §1 yang menggambarkan aplikasi dan §2 yang menyebut selisihnya. Jangan membaca §3 sebagai daftar fitur yang sudah ada.

## 1. Arsitektur yang berjalan sekarang

### 1.1 Bentuk

```
Peramban (HTML Blade + public/css/app.css, tanpa build front-end)
        │  HTTP + sesi (cookie), formulir POST/PUT/PATCH/DELETE + token CSRF
        ▼
Laravel 13 — route web (routes/web.php, 27 route)
        │
        ├── Middleware: web (sesi, CSRF) · auth · guest · EnsureRole:admin,teacher
        ├── Controller (7 controller di app/Http/Controllers + 1 kelas dasar)
        │       └── App\Services\QuestionGenerator — panggilan AI + fallback offline
        ├── Model Eloquent (9 model di app/Models)
        └── App\Support\Page::render — jembatan controller → view Blade
        │
        ▼
Basis data: SQLite (bawaan .env) atau MySQL 8 — 17 tabel: 9 tabel domain + 8 tabel bawaan Laravel
```

Satu proses PHP, tanpa queue worker aktif (antrean berjalan sinkron), tanpa cache eksternal, tanpa SSE/WebSocket. Semua efek terjadi di dalam request HTTP.

### 1.2 Komponen dan tanggung jawab

| Komponen | Lokasi | Tanggung jawab |
|---|---|---|
| Routing | `routes/web.php` | 27 route: publik (beranda, login), guru/admin (bank soal, soal, generator, ujian), siswa (daftar, gabung, kerjakan, nilai) |
| Autentikasi | `app/Http/Controllers/AuthController.php` | Login sesi, regenerasi sesi, logout |
| Otorisasi | `app/Http/Middleware/EnsureRole.php` | Menolak pengguna yang peran tidak ada di daftar route |
| Dasbor | `DashboardController` | Ringkasan berbeda per peran |
| Bank soal | `QuestionBankController` | CRUD bank soal |
| Soal | `QuestionController` | CRUD soal + sinkronisasi opsi dan kunci |
| Generator | `QuestionGeneratorController` + `app/Services/QuestionGenerator.php` | Minta soal ke provider AI; validasi keluaran; fallback offline |
| Ujian | `ExamController` | Buat ujian (snapshot soal), tutup, lihat hasil |
| Pengerjaan | `StudentExamController` | Gabung token, kerjakan, kirim + nilai, lihat nilai |
| Render | `app/Support/Page.php` | Meneruskan array payload controller sebagai variabel view Blade |
| Konfigurasi AI | `config/ai.php` | Endpoint, token, nama model, timeout |

### 1.3 Alur permintaan yang sebenarnya

**Membuat ujian** (`ExamController::store`):

1. Validasi judul, bank soal, durasi 5–180 menit, jumlah soal 1–50.
2. Ambil soal `published` milik bank itu secara acak sebanyak yang diminta; gagal bila kosong.
3. Dalam satu `DB::transaction`: buat baris `exams` (token 10 karakter heksadesimal), lalu salin setiap soal dan opsinya ke `exam_questions`/`exam_question_options` beserta `is_correct`.
4. Alihkan ke halaman bank soal dengan pesan berisi token.

**Mengerjakan ujian** (`StudentExamController`):

1. `join` — token di-`trim` dan di-`strtoupper`, ujian harus `isOpen()`.
2. `take` — `Attempt::firstOrCreate` per (ujian, siswa), lalu kirim payload soal **tanpa** `is_correct`.
3. `submit` — dalam satu transaksi: hapus jawaban lama, simpan jawaban terpilih, hitung jumlah benar, set status `submitted`, `score`, `max_score`.
4. `result` — attempt harus `submitted`; jawaban dan kunci ditampilkan untuk pembelajaran.

### 1.4 Di mana logika bisnis tinggal

Desain target menuntut Action/DTO terpisah dan controller tanpa Eloquent. Kenyataannya logika berada di controller dan satu service:

- Perhitungan nilai, guard attempt, dan snapshot soal ada langsung di controller.
- Satu-satunya service adalah `QuestionGenerator`; ia memvalidasi keluaran AI dan menyediakan fallback deterministik.
- Tidak ada kelas `FormRequest`, `Policy`, `Action`, `DTO`, `Job`, atau `Event`.

### 1.5 Keputusan arsitektur yang benar-benar berlaku

| ID | Keputusan | Alasan | Bukti |
|---|---|---|---|
| B-01 | Tampilan memakai Blade, bukan Inertia React | Paket `inertiajs/inertia-laravel` terpasang dan `resources/js/Pages` ada, tetapi tidak ada route yang merendernya; halaman dirender `Page::render` | `app/Support/Page.php`, `resources/views/` |
| B-02 | Tanpa build front-end | CSS dilayani statis dari `public/css/app.css`, layout tidak memakai `@vite` | `resources/views/layouts/app.blade.php` |
| B-03 | Snapshot soal saat ujian dibuat | Menyunting bank soal tidak boleh mengubah ujian berjalan | `ExamController.php:53-66` |
| B-04 | Penilaian sinkron saat kirim | Skala satu kelas cukup; tidak perlu queue | `StudentExamController.php:110-138` |
| B-05 | Generator AI dengan fallback offline | Sekolah bisa tanpa jaringan/biaya API; aplikasi tetap berfungsi | `QuestionGenerator.php:10-29,36-69` |
| B-06 | Kunci jawaban disaring di sisi server | Payload siswa hanya id, label, teks opsi | `StudentExamController.php:78-87` |
| B-07 | Sesi disimpan di tabel `sessions` | Tidak butuh Redis | `.env`, migrasi `create_users_table` |
| B-08 | Peran sebagai kolom `users.role` | Tiga peran cukup; tanpa tabel peran terpisah | migrasi `add_role_to_users_table` |

## 2. Peta selisih: desain target vs implementasi

| Area | Desain target (§3–§11) | Sekarang | Rujukan |
|---|---|---|---|
| Struktur kode | `app/Modules/M01…M14` dengan batas namespace | Satu `app/Http/Controllers`, `app/Models`, satu service | — |
| Front-end | Inertia + React 19 + Tailwind 4 | Blade + CSS statis | `resources/views/` |
| API | `/api/v1` untuk klien ujian | Tidak ada route API | `routes/web.php` |
| Proses | `web` + `queue:work` + `schedule:work` | Satu proses web | `.env` |
| Basis data | MySQL 8 + Redis | SQLite (bawaan) atau MySQL, tanpa Redis | `.env`, `config/` |
| Modul tercakup | 14 modul | Identity, Question Bank, Exams (sebagian), Attempts, Grading (sederhana) | §1.2 |
| Kanal pengawasan | SSE + polling cadangan | Tidak ada | — |
| Autosave jawaban | Sinkron per ketikan | Hanya saat submit | G-04 |
| Batas waktu | Jam server, grace 30 detik | Durasi hanya ditampilkan, tidak ditegakkan | G-01 |
| Otorisasi per baris | Policy per resource | Hanya middleware peran; tanpa cek kepemilikan | G-03 |
| Audit | `audit_log` + outbox | Tidak ada | G-10 |
| Berkas | Private disk + route terkontrol | Tidak ada unggahan | — |

## 3. Bentuk sistem (desain target)

Arsitektur: **modular monolith Laravel**. Satu aplikasi, satu basis data, batas modul ditegakkan di level namespace dan aturan dependensi — bukan dengan memecah menjadi service jaringan.

```
Peramban (React 19 + Inertia + Tailwind 4)
        │  HTML/Inertia props  ·  JSON /api/v1  ·  SSE
        ▼
Laravel (HTTP layer: Routes → Middleware → Controller → Policy → FormRequest)
        │
        ├── Modul domain (M01–M14)
        ├── Queue worker (Redis)  ── AI job, penilaian, ekspor, notifikasi
        ├── Scheduler             ── sweeper deadline, outbox relay, rollup biaya
        └── MySQL  ·  Private storage  ·  Redis (cache & queue)
```

Satu proses deploy, tiga peran proses: `web`, `queue`, `scheduler`. Ketiganya menjalankan kode yang sama; pemisahan hanya pada entry point.

## 4. Batas dan tanggung jawab modul (desain target)

Setiap modul memiliki namespace sendiri di `app/Modules/<Nama>/` berisi `Http/`, `Actions/`, `Models/`, `Policies/`, `Jobs/`, `Data/` (DTO), dan `Events/`. Aturan dependensi: **modul boleh bergantung pada modul lain hanya lewat kelas publiknya (Action atau DTO), tidak pernah lewat Model modul lain.**

| Modul | Tanggung jawab | Tidak boleh |
|---|---|---|
| M01 Identity | Akun, peran, sesi, profil siswa, penugasan pengawas | Menyimpan nilai atau data ujian |
| M02 Academic | Tahun ajaran, jurusan, kelas, mapel, penugasan mengajar, KKM | Menyentuh ujian |
| M03 Materials | Unggah, versi, chunking, ekstraksi teks, analisis AI | Membuat soal |
| M04 AI Generation | Job generasi, prompt, validasi keluaran AI, sitasi | Menyimpan soal final |
| M05 Question Bank | Soal, versi soal, opsi, topik, sitasi, siklus status | Mengubah ujian yang sudah publish |
| M06 Exams | Definisi ujian, snapshot soal, kelas sasaran, sesi | Menilai atau menyimpan jawaban |
| M07 QR Access | Token akses, pencabutan, konsumsi | Menentukan identitas siswa |
| M08 Attempts | Pembuatan attempt, urutan soal/opsi, transisi status, penyajian soal | Menilai |
| M09 Answer Sync | Autosave, revisi jawaban, submit | Menyimpan hasil akhir |
| M10 Grading | Penilaian objektif, override, publikasi hasil | Menyajikan soal |
| M11 Monitoring | Event sinyal klien, presence, kanal pengawas | Menghukum atau memutuskan |
| M12 Reporting | Ekspor asinkron XLSX/PDF, analitik turunan | Menyimpan agregat baru |
| M13 Notifications | Notifikasi dalam aplikasi dan kanal luar | — |
| M14 Audit | Audit log, insiden sistem, jejak scheduler | Mengubah data bisnis |

Aturan yang membuat batas itu bermakna: **penilaian tidak pernah membaca `questions` atau `question_options`** — hanya snapshot `exam_questions` dan `exam_question_options`. Ini yang membuat penyuntingan bank soal tidak dapat mengubah hasil ujian yang sudah berjalan. Aturan ini **sudah berlaku** di implementasi (B-03).

## 5. Proses sinkron vs asinkron (desain target)

| Proses | Sinkron / asinkron | Alasan |
|---|---|---|
| Login, CRUD akademik, CRUD soal | Sinkron | Interaksi langsung pengguna |
| Unggah materi | Sinkron untuk berkas, asinkron untuk ekstraksi | Berkas harus tersimpan sebelum diterima; ekstraksi & OCR lambat |
| Analisis materi AI | Asinkron (queue) | Latensi provider 10–120 detik, harus dapat dibatalkan dan dilacak biaya |
| Generasi soal AI | Asinkron per item | Kegagalan satu soal tidak menggagalkan job |
| Publish ujian | Sinkron dalam satu transaksi | Snapshot harus atomik |
| Redeem token QR | Sinkron | Harus selesai sebelum siswa melihat soal |
| Autosave jawaban | Sinkron, satu transaksi per request | "Tersimpan" hanya sah setelah commit |
| Submit ujian | Sinkron klaim, asinkron penilaian | Klaim efek harus atomik; penilaian berat |
| Penilaian objektif | Asinkron (queue) dengan fence | Dua worker tidak boleh menilai attempt yang sama |
| Ekspor laporan | Asinkron | Berkas besar, pengguna tidak menunggu |
| Notifikasi | Asinkron | Kanal luar lambat dan bisa gagal |
| Pemantauan realtime | SSE / polling | Aliran satu arah; lihat §8 |

Yang berlaku sekarang: generasi soal AI **sinkron** di dalam request (`QuestionGeneratorController::store`), penilaian **sinkron** saat submit.

## 6. Keputusan arsitektur (desain target)

| ID | Keputusan | Alternatif yang ditolak | Alasan |
|---|---|---|---|
| A-01 | Modular monolith, bukan microservice | Service terpisah per modul | Beban operasional sekolah tidak sebanding dengan manfaat isolasi |
| A-02 | Inertia, bukan API + SPA terpisah | REST penuh untuk semua layar | Dua sumber kebenaran kontrak; Inertia menjaga satu kontrak server-render. Endpoint `/api/v1` tetap ada untuk klien ujian dan integrasi |
| A-03 | Snapshot soal, bukan referensi | FK `exam_questions → question_versions` | Referensi berarti edit bank soal mengubah ujian yang sudah berjalan |
| A-04 | Waktu server sebagai acuan tunggal | Jam klien + sinkronisasi | Grace period 30 detik setelah deadline ditolak |
| A-05 | Server menerima jawaban, bukan memercayai klien | Timer di klien sebagai otoritas | Klien dapat dimanipulasi; jam klien dipakai hanya untuk peringatan visual |
| A-06 | Session driver basis data, bukan Redis | Sesi di Redis | Redis mati tidak boleh mengeluarkan siswa dari ujian yang sedang berjalan |
| A-07 | Outbox untuk efek keluar | Menulis queue langsung di luar transaksi | Kegagalan antara commit dan enqueue kehilangan efek secara diam-diam |
| A-08 | SSE untuk pengawasan | WebSocket (Reverb) | Aliran satu arah; SSE lolos proxy sekolah yang memblokir upgrade |
| A-09 | Polling cadangan wajib di samping realtime | Realtime sebagai satu-satunya sumber | Jaringan sekolah buruk; kanal realtime yang tunggal akan gagal |
| A-10 | Tanpa tabel agregat analitik | Rollup laporan | Menyimpan agregat menciptakan sumber kebenaran kedua |

Catatan status: A-03, A-05, dan A-06 sudah diterapkan. A-01, A-02, A-04, A-07, A-08, A-09, A-10 belum.

## 7. Lapisan HTTP dan urutan penanganan (desain target)

Urutan yang wajib sama untuk semua endpoint:

1. **Middleware** — autentikasi, `EnsureRole`, rate limit, CSRF (kecuali jalur token).
2. **FormRequest** — validasi bentuk, whitelist filter & sorting. Parameter tak dikenal → `422`, tidak diabaikan diam-diam.
3. **Policy** — otorisasi per resource, memakai `public_id` dari route dan kepemilikan baris.
4. **Action** — satu kelas per use case (`StartAttempt`, `SaveAnswer`, `SubmitAttempt`, …). Controller tidak berisi logika bisnis.
5. **Transaksi** — action membungkus efeknya dalam `DB::transaction`. Respons sukses dikirim setelah commit.
6. **Event/outbox** — efek keluar ditulis ke `outbox_events` di transaksi yang sama.

Aturan: **controller tidak pernah menyentuh Eloquent secara langsung**, dan **action tidak pernah mengembalikan `Model`** — selalu DTO agar payload yang keluar dapat diaudit terhadap kebocoran kunci jawaban.

Yang berlaku sekarang: langkah 1 dan 5 ada (middleware peran pada grup guru/admin; `DB::transaction` pada pembuatan ujian, penyimpanan soal, dan submit). Langkah 2, 3, 4, 6 belum ada — validasi masih ditulis di controller.

## 8. Kanal pengawasan (desain target)

`GET /api/v1/exam-sessions/{id}/stream` mengirim SSE: `attempt.started`, `attempt.heartbeat`, `attempt.disconnected`, `attempt.submitted`, `attempt.flagged`, `session.closed`. Bila putus, klien kembali ke polling `GET /exam-sessions/{id}/monitor?since=<cursor>` setiap 10 detik. Beban: satu koneksi per pengawas (≤5 per sesi), bukan per siswa.

## 9. Penyimpanan berkas (desain target)

Berkas materi dan ekspor disimpan di **private disk**, tidak pernah di `public/`. Akses lewat route terkontrol yang memeriksa Policy, bukan URL statis. Nama berkas di disk berupa ULID, bukan nama asli dari pengguna.

## 10. Deployment

| Aspek | Rencana (desain target) | Sekarang |
|---|---|---|
| Proses | `php-fpm` + `nginx`, `queue:work`, `schedule:work` | `php artisan serve` (pengembangan); tidak ada worker/scheduler |
| Database | MySQL 8, satu instance untuk MVP | SQLite di `.env`; migration portabel, MySQL belum diuji |
| Cache/queue | Redis | Driver bawaan Laravel, tanpa Redis |
| Berkas | Private disk lokal atau object storage | Tidak ada unggahan |
| Realtime | SSE di belakang nginx dengan `proxy_buffering off` | Tidak ada |

**Larangan operasional:** deploy yang mengubah kontrak jalur ujian (autosave, submit, penyajian soal) **dilarang** di tengah jendela ujian aktif. Klien ujian tidak dapat diperbarui saat siswa sedang mengerjakan.

## 11. Yang belum diputuskan dan menghalangi (desain target)

| Butir | Menghalangi |
|---|---|
| D-SC1 tipe ID final | Seluruh DDL lanjutan, terutama allocator `attempt_no` |
| D-IA1 topologi DB | Klaim RPO/RTO dan strategi backup |
| D-C3 kanal realtime | Pilihan implementasi M11 |
| D-03 dasar pemrosesan data | Tabel consent; tidak menghalangi skema lain |

## 12. Cara memverifikasi dokumen ini

```bash
php artisan route:list
```

Harus menampilkan 27 route aplikasi. `route:list` juga menampilkan route bawaan framework (`/up`, `storage/{path}`, devtools Inertia) sehingga jumlah totalnya 32; bila angka route aplikasi berubah, §1.2 sudah usang.

```bash
php artisan test
```

Harus `3 passed`. Test saat ini hanya memeriksa beranda dan satu unit test; perilaku ujian diverifikasi manual (lihat `docs/01-product-requirements.md` §4 FR-10).

Rincian tabel dan kolom ada di `03-database-design.md`.
