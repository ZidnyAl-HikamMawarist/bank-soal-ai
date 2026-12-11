# 03 — Desain Basis Data

Referensi skema basis data aplikasi. Seluruh isi diturunkan dengan menjalankan migration sungguhan ke SQLite lalu membaca katalognya, bukan dari ingatan:

```bash
touch storage/skema-cek.sqlite
DB_CONNECTION=sqlite DB_DATABASE="$PWD/storage/skema-cek.sqlite" php artisan migrate --force
```

Hasil: **17 tabel** — 9 tabel domain dan 8 tabel bawaan Laravel (termasuk tabel `migrations`, yang menyimpan riwayat migration). Berkas SQLite hasil perintah di atas adalah artefak sementara dan harus dihapus setelah dipakai.

Kolom yang selalu ada pada tabel domain: `id` (integer, primary key autoincrement), `created_at`, `updated_at` (datetime, boleh kosong).

Catatan tipe: `$table->id()` yang dipakai seluruh migrasi menghasilkan `integer primary key autoincrement` di SQLite (yang tercatat di dokumen ini) dan `bigint unsigned auto_increment` di MySQL — lihat A-01 dan D-SC1 di `docs/IMPLEMENTATION-NOTES.md`. Menurut **D-SC1**, `id` adalah kunci internal: resource yang tampil di URL mendapat kolom tambahan `public_id` CHAR(26) ULID. **Kolom `public_id` belum ada di skema mana pun saat ini** — dokumen ini merekam skema as-built, jadi daftar kolom di bawah belum memuatnya.

## 1. Gambaran relasi

```mermaid
erDiagram
    users ||--o{ question_banks : "owner_id"
    users ||--o{ questions : "created_by"
    users ||--o{ exams : "created_by"
    users ||--o{ attempts : "user_id"
    question_banks ||--o{ questions : "question_bank_id"
    question_banks ||--o{ exams : "question_bank_id"
    questions ||--o{ question_options : "question_id"
    exams ||--o{ exam_questions : "exam_id"
    exam_questions ||--o{ exam_question_options : "exam_question_id"
    exams ||--o{ attempts : "exam_id"
    attempts ||--o{ attempt_answers : "attempt_id"
    exam_questions ||--o{ attempt_answers : "exam_question_id"
    exam_question_options ||--o{ attempt_answers : "exam_question_option_id"
```

Dua pasang tabel sengaja dibuat kembar:

| Bank soal (sumber, boleh disunting) | Ujian (salinan, tidak berubah) |
|---|---|
| `questions` | `exam_questions` |
| `question_options` | `exam_question_options` |

Alasan: ujian yang sudah dibuat harus tetap dapat dinilai meski guru menyunting soal di bank soal. Salinan itu **tidak** melindungi dari penghapusan: `exams.question_bank_id` memakai `on delete cascade`, sehingga menghapus bank soal ikut menghapus ujian, attempt, dan nilainya — lihat catatan pada `exams` di §2 dan daftar batasan di §7.

## 2. Tabel domain

### users

Akun guru, admin, dan siswa.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `name` | varchar | tidak | — | Nama tampilan |
| `email` | varchar | tidak | — | Login; **UNIQUE** |
| `email_verified_at` | datetime | ya | — | Tidak dipakai alur saat ini |
| `password` | varchar | tidak | — | Hash kata sandi |
| `remember_token` | varchar | ya | — | "Ingat saya" |
| `role` | varchar | tidak | `student` | `admin`, `teacher`, `student` |
| `identifier` | varchar | ya | — | NIS/NIP |
| `class_name` | varchar | ya | — | Kelas, ditampilkan pada hasil ujian |

Indeks: `UNIQUE(email)`. Dibuat oleh `0001_01_01_000000_create_users_table` dan diubah `2026_12_10_000001_add_role_to_users_table`.

### question_banks

Kumpulan soal untuk satu mata pelajaran dan tingkat.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `title` | varchar | tidak | — | Judul bank soal |
| `subject` | varchar | tidak | — | Mata pelajaran |
| `grade_level` | varchar | tidak | — | Tingkat, mis. "X" |
| `description` | text | ya | — | Catatan |
| `owner_id` | integer | tidak | — | FK → `users.id`, `on delete cascade` |

Indeks: tidak ada selain primary key.

### questions

Soal di dalam bank soal.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `question_bank_id` | integer | tidak | — | FK → `question_banks.id`, `on delete cascade` |
| `prompt` | text | tidak | — | Pertanyaan |
| `explanation` | text | ya | — | Pembahasan |
| `status` | varchar | tidak | `draft` | `draft` atau `published` |
| `source` | varchar | tidak | `manual` | `manual` atau `ai` |
| `topic` | varchar | ya | — | Topik |
| `difficulty` | varchar | tidak | `sedang` | `mudah`, `sedang`, `sulit` |
| `created_by` | integer | ya | — | FK → `users.id`, `on delete set null` |

Indeks: `(question_bank_id, status)` — mempercepat pemilihan soal terbit saat membuat ujian.

### question_options

Pilihan jawaban pada bank soal.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `question_id` | integer | tidak | — | FK → `questions.id`, `on delete cascade` |
| `label` | varchar | tidak | — | Huruf pilihan, mis. "A" |
| `text` | text | tidak | — | Isi pilihan |
| `is_correct` | tinyint(1) | tidak | `0` | Kunci jawaban |
| `position` | integer | tidak | `0` | Urutan tampil |

Tidak ada indeks tambahan. Aturan satu kunci per soal ditegakkan di aplikasi (`QuestionController::validated`), bukan di basis data.

### exams

Definisi ujian.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `title` | varchar | tidak | — | Judul ujian |
| `question_bank_id` | integer | tidak | — | FK → `question_banks.id`, `on delete cascade` |
| `created_by` | integer | ya | — | FK → `users.id`, `on delete set null` |
| `duration_minutes` | integer | tidak | `60` | Durasi; aplikasi membatasi 5–180 |
| `token` | varchar(12) | tidak | — | Kode 10 karakter heksadesimal buatan `Exam::generateToken()`; kolom menampung 12; **UNIQUE** |
| `status` | varchar | tidak | `draft` | `draft`, `published`, `closed` |
| `published_at` | datetime | ya | — | Waktu terbit |
| `closed_at` | datetime | ya | — | Waktu ditutup |

Indeks: `UNIQUE(token)`.

Catatan penting: `question_bank_id` memakai `on delete cascade`, sehingga menghapus bank soal **ikut menghapus ujian dan seluruh soal ujiannya**, termasuk riwayat nilai. Ini konsekuensi skema yang perlu disadari; bila riwayat harus bertahan, FK perlu diubah menjadi `null` dan kolomnya dibuat boleh kosong.

### exam_questions

Salinan soal pada satu ujian.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `exam_id` | integer | tidak | — | FK → `exams.id`, `on delete cascade` |
| `position` | integer | tidak | `1` | Urutan soal |
| `prompt` | text | tidak | — | Salinan pertanyaan |
| `explanation` | text | ya | — | Salinan pembahasan |

Tidak ada kolom `question_id`: salinan ini tidak merujuk balik ke bank soal, sesuai keputusan A-03.

### exam_question_options

Salinan opsi pada satu soal ujian.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `exam_question_id` | integer | tidak | — | FK → `exam_questions.id`, `on delete cascade` |
| `label` | varchar | tidak | — | Huruf pilihan |
| `text` | text | tidak | — | Salinan isi pilihan |
| `is_correct` | tinyint(1) | tidak | `0` | Kunci yang dipakai penilaian |
| `position` | integer | tidak | `0` | Urutan tampil |

### attempts

Satu kesempatan mengerjakan satu ujian oleh satu siswa.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `exam_id` | integer | tidak | — | FK → `exams.id`, `on delete cascade` |
| `user_id` | integer | tidak | — | FK → `users.id`, `on delete cascade` |
| `status` | varchar | tidak | `in_progress` | `in_progress` atau `submitted` |
| `score` | integer | ya | — | Jumlah jawaban benar |
| `max_score` | integer | ya | — | Jumlah soal ujian saat dinilai |
| `started_at` | datetime | ya | — | Saat attempt dibuat |
| `submitted_at` | datetime | ya | — | Saat jawaban dikirim |

Indeks: `UNIQUE(exam_id, user_id)` — satu attempt per siswa per ujian, ditegakkan basis data, bukan hanya `firstOrCreate`.

Catatan keputusan **D-02a–d** (`docs/IMPLEMENTATION-NOTES.md`): attempt dibuat saat redeem token berhasil dan memperoleh `attempt_no` berurutan per (sesi, siswa). Tabel di atas belum memuat kolom `attempt_no`, dan `UNIQUE(exam_id, user_id)` bertentangan dengan keputusan itu; keduanya harus diubah bersamaan saat D-02 dikerjakan.

### attempt_answers

Jawaban terpilih per soal ujian.

| Kolom | Tipe | Null | Bawaan | Keterangan |
|---|---|---|---|---|
| `attempt_id` | integer | tidak | — | FK → `attempts.id`, `on delete cascade` |
| `exam_question_id` | integer | tidak | — | FK → `exam_questions.id`, `on delete cascade` |
| `exam_question_option_id` | integer | ya | — | FK → `exam_question_options.id`, `on delete set null` |

Indeks: `UNIQUE(attempt_id, exam_question_id)` — satu jawaban per soal per attempt. `on delete set null` pada opsi membuat jawaban tetap ada bila opsi hilang, sehingga penilaian ulang harus tahan terhadap nilai kosong.

## 3. Tabel bawaan Laravel

| Tabel | Isi | Dipakai saat ini |
|---|---|---|
| `password_reset_tokens` | Token reset kata sandi (`UNIQUE(email)`) | Tidak ada alur reset |
| `sessions` | Sesi pengguna; indeks pada `last_activity`, `user_id`, `UNIQUE(id)` | Ya, bila `SESSION_DRIVER` basis data |
| `cache`, `cache_locks` | Cache bawaan | Hanya bila driver cache memakai basis data |
| `jobs`, `job_batches`, `failed_jobs` | Antrean | Tidak dipakai; antrean berjalan sinkron |
| `migrations` | Riwayat migration | Ya |

## 4. Siklus status

Nilai status tidak divalidasi oleh basis data (kolom `varchar` biasa); nilainya ditentukan aplikasi.

| Entitas | Nilai | Perpindahan yang ada di kode |
|---|---|---|
| `questions.status` | `draft`, `published` | Dipilih pengguna saat menyimpan soal |
| `questions.source` | `manual`, `ai` | `manual` dari formulir, `ai` dari generator |
| `exams.status` | `draft`, `published`, `closed` | Dibuat sebagai `draft` atau `published`; `closed` lewat `ExamController::close` |
| `attempts.status` | `in_progress`, `submitted` | `in_progress` saat pertama dibuka; `submitted` saat kirim |

Perhatikan: `Exam::isOpen()` menuntut status `published` dan `closed_at` kosong. Ujian berstatus `draft` **tidak** dapat diikuti siswa.

## 5. Data hasil seeder

`php artisan db:seed` pada basis data kosong menghasilkan:

| Tabel | Baris |
|---|---|
| `users` | 4 (`admin@smkn1ciamis.sch.id`, `guru@smkn1ciamis.sch.id`, `aisyah@smkn1ciamis.sch.id`, `rizky@smkn1ciamis.sch.id`), kata sandi `password` |
| `question_banks` | 1 — "Dasar Pemrograman" |
| `questions` | 3 — berstatus `published` |
| `question_options` | 12 — 4 opsi per soal, tepat satu kunci per soal |
| `exams` | 1 — "Penilaian Harian Dasar Pemrograman", token `RPL2024X01`, `published`, 30 menit |
| `exam_questions` | 3 — salinan soal ujian |
| `attempts` | 0 |

Data itu cukup untuk mencoba alur siswa tanpa membuat data apa pun lebih dulu.

## 6. Invarian yang dipegang

| Invarian | Penjaga |
|---|---|
| Satu attempt per (ujian, siswa) | `UNIQUE(exam_id, user_id)` + `Attempt::firstOrCreate` |
| Satu jawaban per (attempt, soal) | `UNIQUE(attempt_id, exam_question_id)` |
| Satu token per ujian | `UNIQUE(token)` |
| Ujian dinilai dari salinan, bukan bank soal | Tidak ada kolom penghubung `exam_questions → questions` |
| Menghapus bank soal menghapus soalnya | `on delete cascade` pada `questions.question_bank_id` |

## 7. Batasan yang belum ada di skema

| Batasan | Akibat |
|---|---|
| `exams.question_bank_id` cascade | Menghapus bank soal menghapus riwayat ujian dan nilai |
| Tidak ada kolom batas waktu ujian per sesi | Batas waktu tidak dapat ditegakkan server (celah G-01 di dokumen 01) |
| Tidak ada kolom `deadline_at`/`grace_seconds` | Desain target A-04 belum dapat diterapkan |
| Status berupa teks bebas | Nilai salah tidak ditolak basis data |
| Tidak ada `deleted_at` | Penghapusan permanen; tidak ada pemulihan |

## 8. Cara memeriksa ulang skema

```bash
php artisan migrate:status
```

Menampilkan 8 migration beserta statusnya. Untuk melihat tabel yang benar-benar terbentuk, jalankan perintah pada §1 lalu buka berkas SQLite hasilnya dengan alat SQLite pilihan Anda; hapus berkas itu setelah selesai.
