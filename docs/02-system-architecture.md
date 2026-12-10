# 02 — System Architecture

Arsitektur: **modular monolith Laravel** `[PRD:359]`. Satu aplikasi, satu database, batas modul ditegakkan di level namespace dan aturan dependensi — bukan dengan memecah menjadi service jaringan.

## 1. Bentuk sistem

```
Peramban (React 19 + Inertia v2 + Tailwind 4)
        │  HTML/Inertia props  ·  JSON /api/v1  ·  SSE
        ▼
Laravel 13 (HTTP layer: Routes → Middleware → Controller → Policy → FormRequest)
        │
        ├── Modul domain (M01–M14)
        ├── Queue worker (Redis)  ── AI job, penilaian, ekspor, notifikasi
        ├── Scheduler             ── sweeper deadline, outbox relay, rollup biaya
        └── MySQL  ·  Private storage  ·  Redis (cache & queue)
```

Satu proses deploy, tiga peran proses: `web`, `queue`, `scheduler`. Ketiganya menjalankan kode yang sama; pemisahan hanya pada entry point.

## 2. Batas dan tanggung jawab modul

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

Aturan yang membuat batas itu bermakna: **penilaian tidak pernah membaca `questions`, `question_versions`, atau `question_options`** — hanya snapshot `exam_questions` dan `exam_question_options`. Ini yang membuat penyuntingan bank soal tidak dapat mengubah hasil ujian yang sudah berjalan.

## 3. Proses sinkron vs asinkron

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
| Pemantauan realtime | SSE / polling | Aliran satu arah; lihat §6 |

## 4. Keputusan arsitektur

| ID | Keputusan | Alternatif yang ditolak | Alasan |
|---|---|---|---|
| A-01 | Modular monolith, bukan microservice | Service terpisah per modul | `[PRD:506]`. Beban operasional sekolah tidak sebanding dengan manfaat isolasi |
| A-02 | Inertia v2, bukan API + SPA terpisah | REST penuh untuk semua layar | Dua sumber kebenaran kontrak; Inertia menjaga satu kontrak server-render. Endpoint `/api/v1` tetap ada untuk klien ujian dan integrasi `[PRD:337-339]` |
| A-03 | Snapshot soal, bukan referensi | FK `exam_questions → question_versions` | `[PRD:188-190]`. Referensi berarti edit bank soal mengubah ujian yang sudah berjalan |
| A-04 | Waktu server sebagai acuan tunggal | Jam klien + sinkronisasi | `[PRD:245]`, `[DISETUJUI D-10]`: grace period 30 detik setelah deadline ditolak |
| A-05 | Server menerima jawaban, bukan memercayai klien | Timer di klien sebagai otoritas | Klien dapat dimanipulasi; jam klien dipakai hanya untuk peringatan visual |
| A-06 | Session driver `database`, bukan Redis | Sesi di Redis | Redis mati tidak boleh mengeluarkan siswa dari ujian yang sedang berjalan `[ASUMSI]` |
| A-07 | Outbox untuk efek keluar | Menulis queue langsung di luar transaksi | Kegagalan antara commit dan enqueue kehilangan efek secara diam-diam |
| A-08 | SSE untuk pengawasan | WebSocket (Reverb) | Aliran satu arah; SSE lolos proxy sekolah yang memblokir upgrade `[REK]`, pilihan final `[OPEN]` D-C3 |
| A-09 | Polling cadangan wajib di samping realtime | Realtime sebagai satu-satunya sumber | Jaringan sekolah buruk; kanal realtime yang tunggal akan gagal `[REK]` |
| A-10 | Tanpa tabel agregat analitik | Rollup laporan | Menyimpan agregat menciptakan sumber kebenaran kedua |

## 5. Lapisan HTTP dan urutan penanganan

Urutan yang wajib sama untuk semua endpoint:

1. **Middleware** — autentikasi, `EnsureRole`, rate limit, CSRF (kecuali jalur token).
2. **FormRequest** — validasi bentuk, whitelist filter & sorting. Parameter tak dikenal → `422`, tidak diabaikan diam-diam.
3. **Policy** — otorisasi per resource, memakai `public_id` dari route dan kepemilikan baris.
4. **Action** — satu kelas per use case (`StartAttempt`, `SaveAnswer`, `SubmitAttempt`, …). Controller tidak berisi logika bisnis.
5. **Transaksi** — action membungkus efeknya dalam `DB::transaction`. Respons sukses dikirim setelah commit.
6. **Event/outbox** — efek keluar ditulis ke `outbox_events` di transaksi yang sama.

Aturan: **controller tidak pernah menyentuh Eloquent secara langsung**, dan **action tidak pernah mengembalikan `Model`** — selalu DTO agar payload yang keluar dapat diaudit terhadap kebocoran kunci jawaban.

## 6. Kanal pengawasan

`GET /api/v1/exam-sessions/{id}/stream` mengirim SSE: `attempt.started`, `attempt.heartbeat`, `attempt.disconnected`, `attempt.submitted`, `attempt.flagged`, `session.closed`. Bila putus, klien kembali ke polling `GET /exam-sessions/{id}/monitor?since=<cursor>` setiap 10 detik. Beban: satu koneksi per pengawas (≤5 per sesi), bukan per siswa.

## 7. Penyimpanan berkas

Berkas materi dan ekspor disimpan di **private disk**, tidak pernah di `public/`. Akses lewat route terkontrol yang memeriksa Policy, bukan URL statis. Nama berkas di disk berupa ULID, bukan nama asli dari pengguna.

## 8. Deployment

| Aspek | Rencana | Status |
|---|---|---|
| Proses | `php-fpm` + `nginx`, `queue:work`, `schedule:work` | `[REK]` |
| Database | MySQL 8, satu instance untuk MVP | `[OPEN]` D-IA1 (topologi & klaim RPO) |
| Cache/queue | Redis | `[PRD:350]` |
| Berkas | Private disk lokal atau object storage | `[OPEN]` |
| Realtime | SSE di belakang nginx dengan `proxy_buffering off` | `[REK]` |

**Larangan operasional `[DISETUJUI]`:** deploy yang mengubah kontrak jalur ujian (autosave, submit, penyajian soal) **dilarang** di tengah jendela ujian aktif. Klien ujian tidak dapat diperbarui saat siswa sedang mengerjakan.

## 9. Yang belum diputuskan dan menghalangi

| Butir | Menghalangi |
|---|---|
| D-SC1 tipe ID final | Seluruh DDL, terutama allocator `attempt_no` |
| D-IA1 topologi DB | Klaim RPO/RTO dan strategi backup |
| D-C3 kanal realtime | Pilihan implementasi M11 |
| D-03 dasar pemrosesan data | Tabel consent; tidak menghalangi skema lain |
