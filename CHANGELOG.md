# Changelog

Semua perubahan penting pada proyek ini dicatat di berkas ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/),
dan versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Belum dirilis]

### Ditambahkan

- Autentikasi berbasis sesi Laravel: halaman `masuk`, proses login, dan `keluar`
  dengan regenerasi sesi (`app/Http/Controllers/AuthController.php`).
- Peran pengguna `admin`, `teacher`, `student` melalui kolom `role` pada tabel
  `users`, dilengkapi `User::isTeacher()` dan `User::isStudent()`.
- Middleware `role` (`app/Http/Middleware/EnsureRole.php`) untuk membatasi route
  dasbor, bank soal, dan ujian sesuai peran.
- Dasbor per peran: guru melihat ringkasan bank soal dan ujian, siswa melihat
  daftar ujian yang tersedia.
- CRUD bank soal: daftar, buat, lihat, ubah, hapus (`QuestionBankController`).
- CRUD soal pilihan ganda di dalam bank soal, termasuk status `draft`/`published`,
  kunci jawaban, dan pembahasan (`QuestionController`, model `Question`,
  `QuestionOption`).
- Generator soal AI di halaman `banks/{bank}/generate`
  (`QuestionGeneratorController`, `app/Services/QuestionGenerator.php`):
  - Mode remote opsional lewat `config/ai.php`
    (`AI_GENERATOR_ENDPOINT`, `AI_GENERATOR_TOKEN`, `AI_GENERATOR_MODEL`,
    `AI_GENERATOR_TIMEOUT`), menghasilkan 1–10 soal sekaligus.
  - Fallback generator offline deterministik tanpa API key, sehingga aplikasi
    tetap berfungsi di sekolah tanpa koneksi atau anggaran API.
- Ujian: membuat ujian dari bank soal yang memiliki soal `published`, token ujian
  unik, penutupan ujian, halaman hasil beserta peringkat
  (`ExamController`, model `Exam`, `ExamQuestion`, `ExamQuestionOption`).
- Alur siswa: daftar ujian, gabung memakai token, mengerjakan soal, mengirim
  jawaban, penilaian otomatis, dan melihat nilai
  (`StudentExamController`, model `Attempt`, `AttemptAnswer`).
- Seeder akun contoh: satu admin, satu guru, dan dua siswa kelas XII RPL 1
  (`DatabaseSeeder`).
- Skema basis data baru: migrasi `role` pada `users`, tabel `question_banks`,
  `questions`, `exams`, dan `attempts`.
- Tampilan Blade lengkap untuk seluruh halaman (beranda, masuk, dasbor, bank
  soal, soal, generator, ujian, sisi siswa) dengan CSS statis
  `public/css/app.css`.

### Dokumentasi

- Dokumentasi teknis di `docs/`: indeks beserta petunjuk menjalankan,
  konfigurasi, dan troubleshooting (`docs/README.md`); kebutuhan produk dengan
  status per butir (`docs/01-product-requirements.md`); arsitektur as-built,
  peta selisih, dan desain target (`docs/02-system-architecture.md`); referensi
  skema basis data yang diturunkan dari migration
  (`docs/03-database-design.md`).
- Daftar celah yang diketahui (G-01 sampai G-10) beserta rujukan kode, agar
  kekurangan tidak tersembunyi di balik dokumen desain.

### Diubah

- `routes/web.php` kini memuat seluruh alur aplikasi (27 route), menggantikan
  route beranda tunggal.
- `HandleInertiaRequests::share()` membagikan data pengguna (termasuk `role`,
  `identifier`, `class_name`) dan pesan flash `success`/`error`.
- `User` menerima mass-assignment `role`, `identifier`, dan `class_name`.
- `bootstrap/app.php` mendaftarkan alias middleware `role`.
- Test fitur diperbarui: beranda merespons 200 dan guru dapat membuka halaman
  generator soal.

### Catatan

- Antarmuka utama dirender server-side memakai Blade melalui
  `App\Support\Page`; halaman Inertia React yang tersisa belum dirujuk oleh
  route mana pun.
