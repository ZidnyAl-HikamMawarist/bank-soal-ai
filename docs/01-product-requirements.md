# 01 — Kebutuhan Produk

Sistem Manajemen Ujian Berbasis AI untuk **SMKN 1 Ciamis**. Dokumen ini menetapkan apa yang harus dilakukan produk, untuk siapa, dan sejauh mana hal itu benar-benar ada di kode hari ini.

Cara membaca status pada setiap butir:

| Status | Arti |
|---|---|
| **Terpenuhi** | Perilaku ada di kode dan sudah dijalankan manual pada 2026-12-11 |
| **Sebagian** | Sebagian perilaku ada; kekurangannya disebut |
| **Belum** | Tidak ada di kode; masuk daftar celah §7 |

Setiap butir menyebut berkas yang membuktikannya. Bila kode berubah dan perilakunya bergeser, dokumen ini yang harus diperbarui lebih dulu.

## 1. Masalah dan tujuan

Guru di SMK menghabiskan waktu berjam-jam menyusun soal pilihan ganda, memfotokopi lembar ujian, dan mengoreksi satu per satu. Koreksi manual juga rawan salah hitung dan tidak menyisakan data untuk evaluasi kelas.

Tujuan produk:

1. Guru menyusun bank soal sekali, memakainya berulang untuk ujian berbeda.
2. Pembuatan soal dibantu AI, tetapi aplikasi tetap berguna tanpa koneksi atau biaya API.
3. Siswa mengerjakan ujian dengan token dari guru, nilai keluar segera setelah dikirim.
4. Guru melihat hasil dan peringkat kelas tanpa menghitung manual.

Bukan tujuan versi ini: pengganti e-learning penuh, integrasi Dapodik, atau pengawasan ujian berbasis kamera.

## 2. Pengguna dan peran

Peran disimpan pada kolom `users.role` dengan nilai `admin`, `teacher`, atau `student` (`app/Models/User.php`, migrasi `add_role_to_users_table`). Nilai bawaan kolom adalah `student`.

| Peran | Kebutuhan utama | Akses yang diberikan |
|---|---|---|
| **Guru** (`teacher`) | Menyusun bank soal, membuat & menutup ujian, memeriksa hasil | Dasbor ringkasan, CRUD bank soal & soal, generator AI, buat/tutup ujian, halaman hasil |
| **Admin** (`admin`) | Menyiapkan akun dan memantau seluruh data | Sama dengan guru (tidak ada pemisahan wewenang admin pada versi ini) |
| **Siswa** (`student`) | Mengikuti ujian dan melihat nilai | Dasbor ujian tersedia, gabung dengan token, mengerjakan, kirim, lihat nilai |

Akun contoh hasil seeder: `admin@smkn1ciamis.sch.id`, `guru@smkn1ciamis.sch.id` (guru), `aisyah@smkn1ciamis.sch.id`, `rizky@smkn1ciamis.sch.id` (siswa). Kata sandi awal seluruh akun contoh adalah `password` dan wajib diganti sebelum dipakai di sekolah.

## 3. Ruang lingkup versi 0.1

| Ada | Tidak ada (lihat §7) |
|---|---|
| Login/logout sesi, tiga peran, middleware peran | Registrasi mandiri, reset kata sandi lewat email, 2FA |
| Bank soal per mata pelajaran & tingkat | Tahun ajaran, jurusan, penugasan mengajar |
| Soal pilihan ganda: kunci tunggal, pembahasan, status draf/terbit | Tipe soal lain (esai, isian, menjodohkan) |
| Generator soal AI dengan fallback offline | Unggah materi, RAG, sitasi sumber |
| Ujian dari soal terbit, token 10 karakter, penutupan ujian | Penjadwalan ujian, kelas sasaran, sesi berjendela waktu |
| Pengerjaan sekali per siswa, penilaian otomatis, peringkat | Autosave, pengawasan realtime, impor/ekspor Excel |

## 4. Kebutuhan fungsional

### FR-01 Login dan logout — Terpenuhi

Pengguna masuk dengan email dan kata sandi, sesi diperbarui setelah login (regenerasi ID sesi), dan logout membatalkan sesi serta token CSRF.

- `routes/web.php:30-35` — route `login` (GET/POST `/masuk`) hanya untuk tamu, `logout` (POST `/keluar`) hanya untuk pengguna masuk.
- `app/Http/Controllers/AuthController.php:26-44` — `Auth::attempt`, `session()->regenerate()`, `invalidate()`.

Kriteria penerimaan: kredensial salah menampilkan pesan "Email atau kata sandi tidak cocok." pada field email; kredensial benar mengarah ke `/dasbor` (atau halaman yang diminta sebelumnya).

### FR-02 Pembatasan akses per peran — Sebagian

Middleware `EnsureRole` menolak pengguna yang perannya tidak disebut pada route.

- `app/Http/Middleware/EnsureRole.php`, dipakai di `routes/web.php:41` untuk `admin,teacher`.
- Route siswa (`routes/web.php:59-63`) hanya memakai middleware `auth`; lihat celah G-02.

### FR-03 Dasbor per peran — Terpenuhi

`DashboardController` memilih tampilan berdasarkan peran: guru melihat jumlah bank soal, jumlah soal per status, dan ujian terbaru; siswa melihat ujian yang tersedia beserta riwayat pengerjaan.

### FR-04 Bank soal — Terpenuhi

Guru membuat, melihat, mengubah, dan menghapus bank soal (judul, mata pelajaran, tingkat, deskripsi).

- `routes/web.php:42-43`, `app/Http/Controllers/QuestionBankController.php`.
- Penghapusan bank soal ikut menghapus soal dan opsi di dalamnya (foreign key `on delete cascade`).

### FR-05 Soal pilihan ganda — Terpenuhi

Guru menambah, mengubah, dan menghapus soal di dalam sebuah bank soal: pertanyaan, minimal dua opsi, satu kunci jawaban, pembahasan opsional, topik, tingkat kesulitan (`mudah`/`sedang`/`sulit`), dan status `draft`/`published`.

- `app/Http/Controllers/QuestionController.php:24-45` (simpan), `:128-165` (validasi: pertanyaan 5–2000 karakter, 2–6 pilihan, kunci wajib menunjuk salah satu pilihan).
- Opsi disimpan dengan `is_correct` dihitung dari indeks kunci, sehingga hanya satu kunci per soal.

### FR-06 Generator soal AI — Terpenuhi

Guru meminta sejumlah soal (1–10) untuk satu topik; hasilnya disimpan sebagai soal berstatus sesuai pilihan guru.

- `app/Http/Controllers/QuestionGeneratorController.php`, `app/Services/QuestionGenerator.php:10-29`.
- Bila `AI_GENERATOR_ENDPOINT` dan `AI_GENERATOR_TOKEN` terisi (`config/ai.php`), permintaan dikirim ke provider; keluaran divalidasi (2–6 opsi, ada kunci, tidak ada opsi kosong) dan kegagalan apa pun jatuh ke fallback.
- Tanpa kunci API, generator offline menghasilkan soal aritmetika deterministik (`QuestionGenerator.php:36-69`), sehingga aplikasi tetap dapat dipakai di sekolah tanpa jaringan.

### FR-07 Membuat ujian — Terpenuhi

Guru membuat ujian dari sebuah bank soal: judul, durasi, dan jumlah soal.

- `app/Http/Controllers/ExamController.php:15-74`.
- Soal diambil acak dari soal berstatus `published`; bila tidak ada, pembuatan ditolak dengan pesan agar soal diterbitkan lebih dulu.
- Soal dan opsi **disalin** ke `exam_questions`/`exam_question_options` saat ujian dibuat, lengkap dengan kunci jawaban — sehingga menyunting bank soal tidak mengubah ujian yang sudah berjalan.
- Token 10 karakter heksadesimal huruf besar dibuat otomatis (`app/Models/Exam.php::generateToken`).

### FR-08 Menutup ujian — Terpenuhi

Guru menutup ujian; ujian tertutup tidak dapat lagi digabung atau dikerjakan.

- `routes/web.php:54`, `app/Http/Controllers/ExamController.php:76-81`, penjaga `Exam::isOpen()` di `StudentExamController.php:46,55`.

### FR-09 Hasil dan peringkat — Terpenuhi

Guru melihat daftar pengerjaan yang sudah dikirim, diurutkan dari nilai tertinggi, beserta nama, kelas, nilai, dan waktu kirim.

- `app/Http/Controllers/ExamController.php:83-110`.

### FR-10 Alur siswa — Terpenuhi

Siswa melihat ujian yang tersedia, bergabung dengan token, mengerjakan soal, mengirim jawaban, dan melihat nilainya.

- `app/Http/Controllers/StudentExamController.php:36-51` (gabung: token di-`trim` dan di-`strtoupper`, ujian harus terbuka), `:53-89` (kerjakan: satu attempt dibuat otomatis per siswa per ujian), `:91-143` (kirim: jawaban disimpan, dinilai, status jadi `submitted`), `:145-191` (nilai: hanya untuk attempt yang sudah dikirim).
- Payload soal ke peramban tidak memuat `is_correct` (`StudentExamController.php:78-87`), sehingga kunci jawaban tidak bocor di HTML.

Kriteria penerimaan yang sudah diuji manual pada 2026-12-11: guru membuat ujian bertoken `RPL2024X01` berdurasi 30 menit; siswa menjawab 2 benar dari 3 soal; halaman nilai menampilkan "Nilai Anda: 2 / 3".

## 5. Aturan bisnis

| ID | Aturan | Bukti |
|---|---|---|
| BR-01 | Soal ujian adalah salinan, bukan referensi ke bank soal | `ExamController.php:38-69` |
| BR-02 | Hanya soal `published` yang boleh masuk ujian | `ExamController.php:26-28` |
| BR-03 | Token ujian 10 karakter heksadesimal huruf besar dan unik di level basis data | `app/Models/Exam.php::generateToken`; `UNIQUE(token)` pada tabel `exams` |
| BR-04 | Satu attempt per pasangan ujian–siswa, dibuat saat siswa pertama membuka ujian. **Digantikan keputusan D-02a–d** (`docs/IMPLEMENTATION-NOTES.md`): attempt dibuat saat redeem token berhasil, `attempt_no` berurutan per (sesi, siswa); kode dan basis data belum mengikuti. | `StudentExamController.php:57-60`; `UNIQUE(exam_id, user_id)` pada tabel `attempts` |
| BR-05 | Nilai = jumlah jawaban benar; nilai maksimum = jumlah soal ujian | `StudentExamController.php:108-138` |
| BR-06 | Jawaban hanya dapat dikirim sekali; pengiriman ulang diarahkan ke halaman nilai | `StudentExamController.php:97-99` |
| BR-07 | Durasi ujian 5–180 menit; jumlah soal 1–50, bawaan 20 | `ExamController.php:16-21` |
| BR-08 | Generator AI dibatasi 1–10 soal per permintaan | `QuestionGenerator.php:12` |
| BR-09 | Satu kunci jawaban per soal; kunci wajib merujuk opsi yang ada | `QuestionController.php:128-165` |
| BR-10 | Ujian hanya dapat diikuti saat berstatus `published` dan belum ditutup | `Exam::isOpen()` |

## 6. Kebutuhan non-fungsional

| ID | Kebutuhan | Status | Catatan |
|---|---|---|---|
| NFR-01 | Kata sandi disimpan sebagai hash | Terpenuhi | `Hash::make` pada seeder; `config/hashing.php` bawaan Laravel (bcrypt) |
| NFR-02 | Semua formulir tulis dilindungi CSRF | Terpenuhi | Middleware web bawaan Laravel; diverifikasi lewat pengiriman token `_token` saat uji alur |
| NFR-03 | Kunci jawaban tidak pernah dikirim ke peramban siswa | Terpenuhi | `StudentExamController.php:78-87` hanya memetakan id, label, teks |
| NFR-04 | Aplikasi dapat dijalankan tanpa jaringan dan tanpa build front-end | Terpenuhi | Generator offline `QuestionGenerator.php:36-69`; tampilan Blade + `public/css/app.css`, tanpa `@vite` di layout |
| NFR-05 | Berjalan pada SQLite (pengembangan) maupun MySQL 8 (produksi) | Sebagian | Migration memakai tipe portabel; MySQL belum diuji pada versi ini |
| NFR-06 | Batas waktu ujian ditegakkan server | **Belum** | Celah G-01 |
| NFR-07 | Jejak audit perubahan data ujian | **Belum** | Celah G-10 |
| NFR-08 | Halaman responsif hingga lebar ponsel 390 px | Belum diverifikasi | Belum ada pengukuran; lihat §8 |

## 7. Celah yang diketahui

Ini daftar yang jujur: perilaku yang **belum** ada, atau ada tetapi dengan risiko yang harus diketahui sebelum dipakai di ujian sungguhan.

| ID | Celah | Dampak | Rujukan |
|---|---|---|---|
| G-01 | Durasi ujian hanya ditampilkan, tidak ditegakkan server. `submit` tidak memeriksa `started_at` + `duration_minutes` | Siswa dapat mengirim jawaban setelah waktu habis | `StudentExamController.php:91-143` |
| G-02 | Route siswa tidak memakai middleware peran | Guru/admin dapat membuka `/ujian`; data tetap terbatas pada attempt miliknya, tetapi permukaan akses keliru | `routes/web.php:59-63` |
| G-03 | Tidak ada pemeriksaan kepemilikan pada bank soal dan ujian | Guru mana pun dapat mengubah bank soal guru lain serta menutup ujian dan melihat hasilnya | `QuestionBankController`, `ExamController.php:76-109` |
| G-04 | Tidak ada autosave; jawaban hanya tersimpan saat dikirim | Koneksi putus atau peramban tertutup menghapus seluruh jawaban | `StudentExamController.php:91-143` |
| G-05 | `exams.question_bank_id` memakai `on delete cascade` | Menghapus satu bank soal ikut menghapus ujian, soal ujian, dan nilai siswa tanpa peringatan | migration `create_exams_table`; `03-database-design.md` §2 |
| G-06 | Login tanpa rate limit | Tebakan kata sandi tidak dibatasi | `routes/web.php:32` |
| G-07 | Tidak ada pengawasan realtime, QR, atau sesi berjendela waktu | Fitur M07/M11 pada desain target belum ada | `docs/02-system-architecture.md` |
| G-08 | Tidak ada impor soal dari Excel/Word dan tidak ada ekspor nilai | Guru menyusun soal satu per satu; nilai dibaca di layar | `routes/web.php` |
| G-09 | Halaman Inertia React (`resources/js/Pages`) tidak dirujuk route mana pun | Kode mati; semua tampilan memakai Blade | `app/Support/Page.php` |
| G-10 | Tidak ada audit log perubahan soal/ujian | Sulit menelusuri siapa mengubah apa | — |

## 8. Kriteria penerimaan rilis 0.1

Rilis dianggap layak untuk uji coba terbatas bila seluruh butir berikut lulus. Perintah dijalankan dari akar proyek.

```bash
php artisan test
```

Hasil yang diharapkan: `Tests: 3 passed (4 assertions)`.

```bash
php artisan migrate:fresh --seed
```

Hasil yang diharapkan: seluruh migration berjalan tanpa galat, lalu seeder membuat 4 pengguna, 1 bank soal, 3 soal, 12 opsi, dan 1 ujian bertoken `RPL2024X01`.

Alur manual: login guru → buat bank soal → tambah soal berstatus `published` → buat ujian → login siswa → gabung dengan token → kirim jawaban → nilai tampil.

Pengukuran tampilan pada lebar ponsel (390 px) dan desktop (1280 px) belum dilakukan; NFR-08 tetap terbuka sampai ada pengukuran.

## 9. Asumsi dan pertanyaan terbuka

- **Asumsi:** satu sekolah, satu instansi deploy. Tidak ada isolasi data antar-sekolah.
- **Asumsi:** akun siswa dibuat admin/guru lewat seeder atau basis data; belum ada antarmuka manajemen pengguna.
- **Pertanyaan terbuka:** apakah admin perlu wewenang berbeda dari guru, atau cukup sebagai akun guru dengan nama lain?
- **Pertanyaan terbuka:** batas waktu ujian ditegakkan di server dengan toleransi berapa detik (desain target menyebut grace 30 detik)?
- **Pertanyaan terbuka:** apakah satu siswa boleh mengulang ujian yang sama (attempt kedua) untuk remedial?

## 10. Glosarium

| Istilah | Arti |
|---|---|
| **Bank soal** | Kumpulan soal untuk satu mata pelajaran dan tingkat |
| **Soal terbit** | Soal berstatus `published`; satu-satunya yang boleh dipakai ujian |
| **Ujian** | Definisi ujian beserta salinan soal, token, dan durasi |
| **Attempt** | Satu kesempatan mengerjakan satu ujian oleh satu siswa |
| **Token** | Kode 10 karakter yang dibagikan guru agar siswa dapat bergabung |
| **Snapshot** | Salinan soal dan opsi ke tabel `exam_questions` milik ujian |
