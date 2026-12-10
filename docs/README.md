# Dokumentasi Teknis — AI Exam Management System

Sistem Manajemen Ujian Sekolah berbasis AI untuk **SMKN 1 Ciamis**. Aplikasi web responsif, arsitektur modular monolith.

## Status dan asal-usul dokumen

Seluruh isi `docs/` berstatus **desain**. Tidak ada kode di repository ini yang menerapkan dokumen ini, tidak ada migration yang dijalankan, dan tidak ada satu pun perilaku yang dijelaskan di sini yang sudah teruji. Setiap klaim perilaku adalah rancangan sampai ada tes yang membuktikannya.

Dokumen disusun ulang pada 2026-12-10 dari rekaman percakapan persetujuan desain: audit PRD, Bagian 1 v1.6 (arsitektur dan keputusan), Database Design §1–§12, dan API Specification. Semuanya disetujui sebagai **baseline desain**, bukan sebagai implementasi.

Konvensi penanda yang dipakai di seluruh dokumen:

| Penanda | Arti |
|---|---|
| `[PRD]` | Requirement eksplisit dari PRD, dirujuk dengan nomor baris `Pasted notes.md` |
| `[DISETUJUI]` | Keputusan yang sudah disetujui sebagai baseline |
| `[REK]` | Rekomendasi arsitek; bisa diubah tanpa merombak kontrak lain |
| `[ASUMSI]` | Nilai yang dipilih karena belum ada keputusan; wajib dikonfirmasi |
| `[OPEN]` | Belum diputuskan; **jangan** dikunci ke dalam implementasi |

Rekonstruksi ini tidak mengarang isi. Keputusan yang tercatat disetujui tetapi isinya tidak tersalin pada bahan rekonstruksi ditulis apa adanya di [`10-open-questions.md`](10-open-questions.md) sebagai butir yang perlu dikonfirmasi, bukan diisi dengan tebakan.

## Daftar dokumen

| # | Dokumen | Isi |
|---|---|---|
| 01 | [Product Requirements](01-product-requirements.md) | Ringkasan PRD, audit requirement, ID requirement, MVP vs masa depan |
| 02 | [System Architecture](02-system-architecture.md) | Batas modul, tanggung jawab, proses sinkron vs asinkron, keputusan arsitektur |
| 03 | [Database Design](03-database-design.md) | Katalog 70 tabel, FK komposit, invarian, jalur kritis, snapshot, migration order |
| 04 | [System Workflows](04-system-workflows.md) | 12 alur end-to-end beserta keadaan gagalnya |
| 05 | [API Specification](05-api-specification.md) | Konvensi, peta endpoint, kontrak autosave/submit, SSE pengawasan |
| 06 | [AI Engineering Design](06-ai-engineering.md) | Abstraksi provider, prompt berversi, grounding, retry, fence, biaya |
| 07 | [Security Design](07-security-design.md) | Auth, otorisasi, IDOR, token QR, berkas, kunci AI, privasi |
| 08 | [Testing Strategy](08-testing-strategy.md) | Unit sampai load test, tes konkurensi T1–T7, anggaran kinerja |
| 09 | [Implementation Roadmap](09-implementation-roadmap.md) | Backlog berurutan dengan ID, dependensi, kriteria terima |
| 10 | [Open Questions](10-open-questions.md) | Register keputusan D-*, butir OPEN, dampaknya bila ditunda |

## Ringkasan produk

Empat peran: `super_admin`, `teacher`, `student`, `exam_supervisor` `[PRD:51-81]`. Guru mengunggah materi, AI menganalisis dan mengusulkan soal, guru menyetujui, soal masuk bank soal, guru menyusun ujian, ujian diakses siswa lewat token QR, jawaban tersimpan otomatis dengan server sebagai sumber kebenaran, pengawas memantau sinyal mentah, penilaian objektif dijalankan server, hasil diterbitkan ke siswa.

Empat batas keras yang tidak boleh dilanggar implementasi:

1. **Tidak ada skor kecurangan otomatis.** Event pemantauan adalah sinyal untuk ditinjau manusia, bukan bukti `[PRD:273-279]`.
2. **Tidak ada perekaman layar, kamera, atau mikrofon tersembunyi** `[PRD:275-279]`.
3. **Kunci jawaban tidak pernah muncul di payload siswa** `[PRD:230]`.
4. **Perubahan soal tidak boleh mengubah ujian yang sudah publish atau sedang berjalan** `[PRD:188-190]`.

## Stack

| Lapis | Pilihan | Catatan |
|---|---|---|
| Backend | Laravel 13 | `[PRD:333]` |
| Frontend | React 19 + Inertia.js v2 | `[PRD:336-339]` |
| Styling | Tailwind CSS 4 | `[PRD:342]` |
| Database | MySQL | `[PRD:289]` |
| Build | Vite 7 | `[PRD:347]` |
| Queue/cache | Redis + Laravel Queue | `[PRD:350]` |
| Realtime | Laravel Reverb atau SSE | `[PRD:353]`; pilihan final `[OPEN]` D-C3 |
| Penyimpanan berkas | Private storage | `[PRD:356]` |
| Arsitektur | Modular monolith | `[PRD:359]` |
| AI | Abstraksi LLM provider-agnostic | `[PRD:362]`; kredensial hanya di backend `[PRD:161]` |

## Cara memakai dokumen ini

Urutan baca untuk mulai implementasi: **01 → 02 → 03 → 05 → 04 → 09**. Dokumen 06, 07, dan 08 dibaca sebelum modul yang bersangkutan dikerjakan, bukan sesudahnya.

Yang **harus** dikonfirmasi sebelum migration pertama ditulis ada di dokumen 10, terutama D-SC1 (tipe ID final). Seluruh butir `[OPEN]` lainnya hanya menentukan nilai dan ambang, bukan bentuk kolom.
