# Catatan Implementasi — Bank Soal AI SMKN 1 Ciamis

Dokumen kerja, bukan spesifikasi. Isinya keputusan yang tidak tertulis di `docs/01`–`03`:
asumsi yang diambil saat dokumentasi ambigu atau bertentangan, selisih dokumen-vs-kode yang
sudah diperiksa, dan hal yang masih terbuka.

## Cara membaca

- Setiap tafsiran yang diambil dicatat di **§Asumsi** dengan nomor `A-xx`.
- Di kode, tafsiran itu ditandai komentar satu baris: `[ASUMSI A-xx] <inti asumsi>`.
- Laporan milestone mengutip nomor dari sini, bukan menjelaskannya ulang.
- Asumsi tidak boleh dibiarkan hidup hanya di kepala; kalau sebuah asumsi terbukti salah,
  barisnya diperbarui di sini dan tanda `[ASUMSI]` di kode ikut disesuaikan.

Aturan pemilik yang berlaku saat catatan ini dibuat: semua penulisan hanya di dalam folder
proyek; branch kerja `dev`, tanpa `--force`; `docs/01`–`03` adalah baseline yang disetujui,
sehingga requirement, nama tabel, kolom, dan endpoint tidak boleh dikarang di luar itu.

## Asumsi

### A-01 — Basis data lokal dan tes tetap SQLite

- **Asumsi.** Izin memakai MySQL `bank_soal_ai_test` tidak diartikan sebagai kewajiban memakainya.
  Konfigurasi basis data tidak diubah; MySQL baru dipakai kalau ada kebutuhan nyata (misalnya
  perilaku yang hanya muncul di MySQL).
- **Dasar.** `.env:23` → `DB_CONNECTION=sqlite`; `phpunit.xml` → `DB_CONNECTION=sqlite`,
  `DB_DATABASE=:memory:`. Keduanya sudah begitu sebelum aturan ini ditulis.
- **Dampak.** Tes berjalan di SQLite in-memory, bukan MySQL. Perbedaan dialek (tipe kolom,
  perilaku `ORDER BY` huruf besar/kecil, `JSON`) karena itu tidak tertangkap tes.
- **Penanda di kode.** Belum ada. Tidak ada perubahan kode yang memutuskan hal ini; yang ada
  hanya konfigurasi warisan. Menambahkan komentar ke `phpunit.xml` atau `.env` bukan perbaikan
  yang diminta, jadi berkas itu dibiarkan.
- **Status.** Berlaku.

### A-02 — Pekerjaan yang bergantung pada `docs/04`–`09` ditunda

- **Asumsi.** Dokumen 04–09 belum ada (`docs/README.md:26`). Pekerjaan yang aturannya menunggu
  dokumen itu — modul AI (butuh 06), auth/otorisasi/unggah (butuh 07), penulisan tes modul
  (butuh 08) — tidak dimulai, sedangkan pekerjaan yang tidak bergantung padanya tetap jalan.
- **Dasar.** `docs/README.md:26` menyatakan nomor 04 dan seterusnya belum ditulis dan baru dibuat
  bersama kodenya. Pencarian `0[4-8]-*` di `docs/` tidak menemukan berkas apa pun.
- **Dampak.** Isi `tests/` masih `tests/Feature/ExampleTest.php` dan `tests/Unit/ExampleTest.php`.
  `tests/Feature/ExampleTest.php` sudah memuat satu kasus modul AI
  (halaman generator dapat dibuka guru) — ditulis sebelum aturan 06 berlaku, tidak diubah.
- **Penanda di kode.** Belum ada, karena belum ada kode yang ditulis di bawah asumsi ini.
- **Status.** Berlaku, sampai dokumen 06–08 ditulis.

### A-03 — Bagian pesan pemilik yang terputus tidak ditebak

- **Asumsi.** Bila instruksi datang terpotong, hanya bagian yang utuh yang dijalankan; sisanya
  menunggu dan disebut di laporan, tidak diisi dengan dugaan.
- **Dasar.** Beberapa instruksi sesi ini berhenti di tengah kalimat, termasuk daftar larangan dan
  daftar izin. Menebak daftar larangan berisiko melewati batas yang justru dilarang.
- **Dampak.** Pekerjaan bisa tertunda satu pesan; tidak ada batas yang dilanggar tanpa terlihat.
- **Status.** Berlaku sebagai konvensi kerja, bukan keputusan teknis.

## Keputusan pemilik

| ID | Keputusan | Konsekuensi | Status di kode |
|---|---|---|---|
| D-B1 | Satu sekolah. Tidak ada tabel `schools`, tidak ada kolom `school_id`; konteks sekolah disimpan di `school_profile`. | Semua kueri tidak perlu filter penyewa; tidak boleh ada migrasi yang menambah `school_id` ke tabel mana pun. Identitas sekolah dibaca dari satu sumber, bukan dari relasi. | Belum diimplementasikan: `school_profile` belum ada di kode — pencarian `school` (tanpa beda huruf besar/kecil) di `app/`, `config/`, `routes/`, seluruh migrasi, `resources/views/`, dan `docs/` tidak menemukan satu pun hasil per 2026-12-11. |
| D-C3 | Realtime memakai **SSE** (`text/event-stream`) dengan **polling cadangan** bila SSE tidak tersedia/terputus. **Tidak memasang Reverb/WebSocket** — tidak ada `laravel/reverb`, tidak ada `pusher-php-server`/klien Pusher, tidak ada server WebSocket sendiri. | Arah data satu arah server→klien; klien tidak mengirim perintah lewat kanal realtime, cukup lewat HTTP biasa. Tidak ada `BROADCAST_CONNECTION` yang perlu diisi, tidak ada worker `queue:work` khusus broadcasting, tidak ada port tambahan selain server HTTP aplikasi. Setiap aliran SSE harus punya cadangan polling dan berhenti sendiri (batas waktu) karena `php artisan serve`/PHP-FPM menyumbat bila koneksi dibiarkan terbuka selamanya. | Belum diimplementasikan: pencarian `eventsource`, `text/event-stream`, `broadcast`, `reverb`, `pusher`, `websocket`, `setInterval`, `polling` di `app/`, `routes/`, `resources/`, `config/`, `bootstrap/` tidak menemukan kode aplikasi (hanya `Illuminate\Broadcasting\...` bawaan framework di `bootstrap/cache/services.php`); `composer.json` dan `package.json` tidak memuat reverb/pusher/websocket/livewire. |
| D-10 | Tidak ada **grace period** setelah deadline ujian. **Jam server adalah acuan** — deadline dihitung `attempt.started_at + exam.duration_minutes` memakai waktu server, bukan jam perangkat peserta. | Tidak ada toleransi beberapa detik/menit, tidak ada "kirim terlambat masih diterima", dan tidak ada jam klien yang boleh memperpanjang waktu. Karena itu pemeriksaan deadline wajib di sisi server (di titik pengiriman jawaban dan di titik mulai ujian), timer di UI hanya tampilan. Bila jam klien berbeda dari server, tampilan boleh meleset tetapi keputusan tetap milik server. | Belum diimplementasikan di server: `duration_minutes` ada di skema dan dikirim ke halaman (`app/Http/Controllers/StudentExamController.php:72`, `:161`) serta dipakai timer klien (`resources/js/Pages/Student/Take.jsx:15-26`), tetapi `submit()` (`StudentExamController.php:91-143`) tidak membandingkan waktu sama sekali — jawaban tetap diterima setelah deadline. Timer klien hanya berhenti di 0 detik, dan tidak memicu kirim otomatis. |
| D-SC1 | Kunci utama tabel domain tetap **`id` BIGINT UNSIGNED** (internal, tidak pernah tampil di URL), dan setiap resource yang **diekspos ke URL** mendapat kolom **`public_id` CHAR(26) berisi ULID**. | Dua identitas dengan peran berbeda: `id` untuk foreign key, join, dan urutan internal; `public_id` untuk alamat publik, route model binding, dan payload. Konsekuensi yang mengikat: (1) URL dan respons tidak boleh memuat `id` mentah — yang dikirim `public_id`; (2) `public_id` wajib `unique` (dan terindeks) karena dipakai sebagai kunci pencarian route; (3) tabel anak tetap memakai FK ke `id` BIGINT sehingga tipe FK dan PK harus sama, tidak ada FK berbasis `public_id`; (4) ULID 26 karakter Crockford Base32, terurut waktu, jadi tidak perlu UUID v4 dan tidak perlu kolom tambahan untuk pengurutan; (5) resource yang tidak pernah muncul di URL tidak wajib punya `public_id` — kolom yang tidak dipakai tidak ditambahkan. | **Sebagian berlaku di kode.** Bagian PK sudah benar: seluruh 9 tabel domain memakai `$table->id()` (`migrations/2026_12_10_000002`–`000005`, masing-masing pada baris pertama `Schema::create`), yang di MySQL menjadi `BIGINT UNSIGNED AUTO_INCREMENT` dan di SQLite menjadi `integer primary key autoincrement` (lihat A-01). Bagian `public_id` **belum ada**: pencarian `public_id` di seluruh migrasi dan `app/` tidak menemukan satu pun hasil, dan tidak ada `Str::ulid`/`getRouteKeyName`. URL masih mengekspos `id` numerik — `routes/web.php:43-63` (`{bank}`, `{question}`, `{exam}`) dengan route model binding bawaan, sehingga `/ujian/7/kerjakan` menampilkan kunci internal. `docs/02` §7 baris 185 sudah menyebut `public_id` dari route sebagai desain target, jadi keputusan ini menutup celah antara dokumen dan skema. |
| D-02a–d | Attempt dibuat **saat redeem token berhasil**, bukan saat siswa pertama membuka halaman ujian. `attempt_no` **berurutan per (sesi, siswa)**. | Konsekuensi yang mengikat: (1) pembuatan attempt pindah dari `take()` ke jalur redeem (`join()`), sehingga `started_at` = waktu redeem dan deadline D-10 mulai berjalan sejak saat itu; (2) `attempt_no` harus unik dan tanpa celah di dalam satu pasangan (sesi, siswa), dialokasikan di transaksi yang sama dengan pembuatan attempt, bukan `max()+1` tanpa kunci; (3) satu siswa dapat punya lebih dari satu attempt pada satu ujian, sehingga `UNIQUE(exam_id, user_id)` pada `attempts` tidak lagi boleh menjadi batasnya; (4) karena itu upaya ulang harus dibedakan lewat `attempt_no`, bukan lewat baris baru tanpa nomor. | Belum diimplementasikan: attempt dibuat di `take()` lewat `Attempt::firstOrCreate([exam_id, user_id])` (`app/Http/Controllers/StudentExamController.php:57-60`), sedangkan `join()` (`:44-50`) hanya memvalidasi token lalu mengarahkan; tabel `attempts` tidak punya kolom `attempt_no` dan justru memaksa satu baris per siswa per ujian lewat `UNIQUE(exam_id, user_id)` (migrasi `2026_12_10_000005_create_attempts_table.php:22`). Entitas "sesi" juga belum ada di skema; sampai entitas itu lahir, urutan `attempt_no` hanya dapat ditegakkan per ujian. |

Catatan: pesan instruksi D-02 berhenti di tanda titik koma setelah butir (a) dan (b), sehingga butir (c) dan (d) belum diterima. Baris ini hanya memuat yang utuh; butir sisanya tidak diisi dengan dugaan dan menunggu kiriman berikutnya.

## Selisih dokumen vs kode yang sudah diperiksa

Diperiksa 2026-12-11 terhadap migrasi, seeder, rute, dan `php artisan route:list`; satu penyimpangan
ditemukan dan diperbaiki di commit yang sama.

| Hal | Dokumen | Kode | Putusan |
|---|---|---|---|
| Penghapusan bank soal | `docs/03` §1 (baris 40) menyatakan penghapusan bank soal **tidak** menghapus riwayat ujian, dan menunjuk §3 | `exams.question_bank_id` `on delete cascade` (§2 baris 113, §3 baris 123); `docs/01` G-05 menyebut hal yang sama | **Dokumen salah, sudah diperbaiki.** Kalimat §1 diganti: salinan soal melindungi dari penyuntingan, bukan dari penghapusan; cascade ikut menghapus ujian, attempt, dan nilai. |
| Panjang kolom `token` | `docs/03` §2: "varchar, kode 10 karakter" | `string('token', 12)` di migrasi; `Exam::generateToken()` menghasilkan 10 karakter (`app/Models/Exam.php:44-47`) | **Dokumen kurang tepat, sudah diperbaiki**: ditulis `varchar(12)` dengan nilai 10 karakter. |
| Jumlah tabel | `docs/03` §1 baris 10: **17 tabel** = 9 domain + 8 bawaan, termasuk `migrations` | Seeder dijalankan ke SQLite sementara: 17 tabel; `Schema::create` hanya 16 | Dokumen benar. Tabel ke-17, `migrations`, dibuat migrator framework. |
| Data seeder | `docs/03` §5 | Hasil `migrate --seed`: 4 users, 1 bank, 3 soal, 12 opsi, 1 ujian (`RPL2024X01`, `published`, 30 menit), 3 `exam_questions`, 0 attempt | Cocok seluruhnya. |
| Nilai status | `docs/03` §2: `draft`/`published`, `draft`/`published`/`closed`, `in_progress`/`submitted` | Kolom `varchar` dengan default `draft`, `draft`, `in_progress` | Cocok; validasi nilai ada di aplikasi, bukan di basis data. |
| Jumlah rute dan model | `docs/02` §1: 27 rute, 7 controller, 9 model | `php artisan route:list` → 27 rute; 7 controller di `app/Http/Controllers`; 9 berkas di `app/Models` | Cocok. |
| Lapisan tampilan | `docs/README.md:3` dan `:105`: yang berjalan adalah Blade, tanpa build front-end | `app/Support/Page.php:14` merender Blade; sisa Inertia masih terpasang (`bootstrap/app.php:16`, `composer.json:10`, `package.json:19-21`) tetapi tidak dipanggil (`Inertia::render` nol hasil di `app/`) | Dokumen benar. Inertia adalah sisa fase perencanaan (`docs/README.md:105`), bukan UI yang dipakai. Tidak dihapus tanpa izin. |

## Terbuka

- `docs/04`–`09` belum ditulis; urutan kerja yang disepakati (02 → 05 → 04 → 06 → 07 → 08 → 09)
  belum bisa dijalankan sampai isinya disiapkan.
- Berkas sementara masih ada di dalam proyek dan harus hilang sebelum commit milestone:
  `storage/e2e.jar`, `storage/e2e_siswa.jar`, `storage/g.jar`, `storage/s.jar`, `storage/out.html`,
  `storage/out1.html`, `storage/out2.html`, `storage/tok.txt`, `home_check.html`, `esb.out`.
- Perubahan branch `dev` belum di-commit.
