# Dokumentasi — Bank Soal AI SMKN 1 Ciamis

Sistem manajemen ujian sekolah untuk **SMKN 1 Ciamis**: guru menyusun bank soal (dengan bantuan AI), siswa mengerjakan ujian lewat token, nilai keluar setelah jawaban dikirim. Laravel 13.46 + PHP 8.3, tampilan Blade, tanpa build front-end.

Dokumentasi ini untuk siapa pun yang mengambil alih proyek: pengembang, guru yang menguji, atau admin sekolah yang memasangnya.

## Mulai dari mana

| Pertanyaan Anda | Baca |
|---|---|
| "Apa aplikasi ini, untuk siapa, dan fitur mana yang benar-benar ada?" | `01-product-requirements.md` |
| "Bagaimana sistem ini bekerja dan mengapa dirancang begitu?" | `02-system-architecture.md` |
| "Tabel dan kolom apa saja yang ada?" | `03-database-design.md` |
| "Bagaimana cara menjalankannya di laptop ini?" | §Menjalankan aplikasi di bawah |

Semua berkas di tabel itu berada di folder `docs/`. Pembaca baru sebaiknya membaca 01 → 02 → 03 berurutan; masing-masing hanya bergantung pada dokumen sebelumnya.

## Peta dokumen

| No | Berkas | Jenis | Isi | Keadaan |
|---|---|---|---|---|
| 01 | `01-product-requirements.md` | Penjelasan (mengapa & apa) | Masalah, peran, kebutuhan fungsional dengan status, aturan bisnis, celah yang diketahui, kriteria penerimaan | Menjelaskan kode yang ada |
| 02 | `02-system-architecture.md` | Penjelasan (bagaimana) | Arsitektur as-built (§1–§2), peta selisih terhadap desain target, lalu desain target (§3–§11) | Dua lapis, ditandai jelas |
| 03 | `03-database-design.md` | Referensi | 17 tabel, kolom, tipe, foreign key, indeks, siklus status, data seeder | Diturunkan dari migration yang dijalankan |
| — | `IMPLEMENTATION-NOTES.md` | Catatan kerja | Asumsi bernomor `A-xx`, selisih dokumen-vs-kode yang sudah diperiksa, pekerjaan yang masih terbuka | Diperbarui setiap kali ada tafsiran baru |

Nomor 04 dan seterusnya **belum ditulis**. Desain target menyebut modul materi, QR, pengawasan, ekspor, dan audit; semuanya belum ada di kode, jadi belum punya dokumen sendiri. Dokumen baru dibuat bersama kodenya, bukan sebelum.

## Menjalankan aplikasi

Dijalankan dari akar proyek (di laptop pengembang: `C:\laragon\www\bank-soal-ai`), dengan PHP 8.3, Composer, dan Node hanya bila Anda ingin memakai alat bantu JS (tidak dibutuhkan untuk menjalankan aplikasi).

1. Pasang dependensi PHP (sekali saja). Berkas `vendor/` sudah ada di repo ini, jadi langkah ini hanya perlu bila folder itu hilang.

```bash
composer install
```

2. Siapkan berkas `.env` dan kunci aplikasi. `.env` sudah ada di repo ini; untuk instalasi baru salin dari contoh.

```bash
cp .env.example .env
php artisan key:generate
```

3. Siapkan basis data. Bawaan `.env` memakai SQLite; untuk MySQL, isi `DB_CONNECTION=mysql` beserta `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.

```bash
php artisan migrate --seed
```

Hasil yang diharapkan: 8 migration berjalan, lalu seeder membuat 4 pengguna, 1 bank soal, 3 soal, 12 opsi, dan 1 ujian bertoken `RPL2024X01`.

4. Jalankan server pengembangan.

```bash
php artisan serve
```

5. Buka `http://127.0.0.1:8000` dan masuk dengan akun contoh (kata sandi `password`, wajib diganti sebelum dipakai di sekolah):

| Email | Peran |
|---|---|
| `admin@smkn1ciamis.sch.id` | admin |
| `guru@smkn1ciamis.sch.id` | guru |
| `aisyah@smkn1ciamis.sch.id` | siswa |
| `rizky@smkn1ciamis.sch.id` | siswa |

## Konfigurasi

| Variabel | Berkas | Arti |
|---|---|---|
| `APP_URL` | `.env` | Alamat dasar aplikasi |
| `DB_CONNECTION`, `DB_DATABASE`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` | `.env` | Basis data yang dipakai |
| `SESSION_DRIVER` | `.env` | Penyimpanan sesi; tabel `sessions` dipakai bila berbasis basis data |
| `QUEUE_CONNECTION` | `.env` | Antrean; seluruh proses berjalan sinkron saat ini |
| `AI_GENERATOR_ENDPOINT` | `config/ai.php` | URL provider AI untuk generator soal; kosong = generator offline |
| `AI_GENERATOR_TOKEN` | `config/ai.php` | Kunci API provider; jangan pernah ditulis di repo |
| `AI_GENERATOR_MODEL` | `config/ai.php` | Nama model yang diminta ke provider |
| `AI_GENERATOR_TIMEOUT` | `config/ai.php` | Batas waktu panggilan AI dalam detik |

Bila `AI_GENERATOR_ENDPOINT` atau `AI_GENERATOR_TOKEN` kosong, generator memakai jalur offline deterministik (`app/Services/QuestionGenerator.php:36-69`) — fitur tetap berjalan, soal tidak berasal dari AI.

## Troubleshooting

| Gejala | Sebab yang paling sering | Tindakan |
|---|---|---|
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL Laragon tidak menyala | Nyalakan MySQL di Laragon, lalu jalankan ulang `php artisan migrate` |
| `SQLSTATE[HY000]: General error: 1 no such table` | Migration belum dijalankan untuk basis data yang dipakai | `php artisan migrate` |
| Halaman tampil tanpa gaya | `public/css/app.css` tidak termuat | Periksa `APP_URL`, lalu muat ulang dengan cache kosong |
| Login selalu gagal padahal akun benar | Seeder belum dijalankan atau kata sandi sudah diubah | `php artisan db:seed` pada basis data kosong |
| Siswa tidak bisa bergabung | Ujian belum `published`, sudah `closed`, atau token salah ketik | Buka halaman ujian guru; token 10 karakter huruf besar |
| `419 Page Expired` saat menyimpan formulir | Sesi kedaluwarsa atau cookie diblokir | Muat ulang halaman, ulangi penyimpanan |
| Soal AI tidak muncul | Provider menolak atau waktu habis | Lihat `storage/logs/laravel.log`; generator otomatis memakai jalur offline |

## Konvensi dokumen

- **Bahasa:** Indonesia untuk narasi dan pesan aplikasi. Istilah teknis yang lazim dipakai apa adanya: *bank soal*, *attempt*, *snapshot*, *token*, *migration*, *seeder*.
- **Sapaan:** "Anda" untuk pembaca.
- **Rujukan kode:** setiap klaim perilaku menyebut `path/berkas.php:baris` agar dapat diperiksa.
- **Status:** `Terpenuhi`, `Sebagian`, `Belum`, atau `Belum diverifikasi`. Tidak ada status "seharusnya sudah".
- **Penomoran:** `FR-` kebutuhan fungsional, `BR-` aturan bisnis, `NFR-` kebutuhan non-fungsional, `G-` celah, `A-` keputusan desain target, `B-` keputusan yang berlaku di kode.

## Dua lapis yang tidak boleh dicampur

Fase perencanaan menyusun desain besar: 14 modul, `app/Modules/`, Inertia + React, MySQL + Redis, SSE. Yang dibangun dan berjalan sekarang adalah bagian jujur dari itu: satu `app/`, tiga peran, Blade, 17 tabel, tanpa antrean.

Karena itu dokumen 02 menyebut §1–§2 sebagai keadaan dan §3–§11 sebagai arah. Jika keduanya bertabrakan, keadaan yang menang, dan selisihnya wajib masuk tabel peta selisih — bukan dihapus diam-diam.

## Menjaga dokumen tetap benar

1. Setiap perubahan yang menggeser perilaku memperbarui dokumen terkait pada perubahan yang sama.
2. Sebelum menyatakan sesuatu "terpenuhi", jalankan perintahnya dan baca hasilnya; hasil uji manual sebutkan tanggalnya.
3. Perubahan yang terlihat pengguna dicatat di `CHANGELOG.md` akar proyek.
4. Tautan antar-dokumen memakai nama berkas di folder `docs/`; jangan menautkan berkas yang belum ada.

## Memeriksa ulang isi dokumentasi

Dijalankan dari akar proyek:

```bash
php artisan test
```

Hasil 2026-12-11: `Tests: 3 passed (4 assertions)`.

```bash
php artisan route:list
```

Dipakai untuk memastikan jumlah route pada dokumen 02 masih cocok (27 route saat dokumen ini ditulis).

```bash
php artisan migrate:status
```

Dipakai untuk memastikan daftar migration pada dokumen 03 masih cocok.

Pemeriksaan tautan antar-dokumen dilakukan manual; proyek belum punya pipeline dokumen (belum ada Docusaurus/MkDocs). Bila nanti dipasang, pemeriksaan tautan dan build ketat perlu masuk CI.
