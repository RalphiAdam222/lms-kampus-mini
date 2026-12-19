# LMS Kampus Mini

![Laravel](https://img.shields.io/badge/Laravel-13-red) ![PHP](https://img.shields.io/badge/PHP-8.4-blue) ![Tailwind](https://img.shields.io/badge/Tailwind-CSS-38bdf8) ![SQLite](https://img.shields.io/badge/SQLite-demo-003b57) ![Tests](https://img.shields.io/badge/tests-52%20passed-brightgreen)

Learning Management System (LMS) skala kecil untuk mahasiswa: **3 kelas, 2 dosen, 105 mahasiswa** (35 per kelas), lengkap dengan materi, tugas, **quiz 8 tipe soal**, absensi, pengumuman, dan rekap nilai.

> **Catatan:** Ini adalah project portofolio/demo dengan data seed fiktif (nama, NIM, dan NIDN adalah data contoh). Bukan pengalaman kerja dan bukan sistem produksi kampus.

![Social preview LMS Kampus Mini](docs/social-preview.png)

## Sekilas

- 3 peran dengan otorisasi server-side: **Admin**, **Dosen**, **Mahasiswa**
- 3 kelas seed: Pemrograman Web (IF-3A), Basis Data (IF-3B), Statistika dan Probabilitas (IF-3C)
- Quiz lengkap: pilihan ganda, pilihan ganda kompleks, benar/salah, isian singkat, numerik bertoleransi, menjodohkan, mengurutkan, dan essay
- Penilaian otomatis soal objektif + penilaian manual essay, autosave jawaban, timer, batas percobaan, kebijakan rilis hasil
- **Urutan soal diacak per mahasiswa** (aktif secara default): nomor soal berbeda-beda tiap mahasiswa dan tiap percobaan, tetapi tetap sama selama satu percobaan
- Rekap nilai kelas (tugas + quiz + kehadiran) dengan ekspor CSV
- 52 test lulus (feature + unit, termasuk tes khusus pengacakan soal per mahasiswa)

## Tangkapan Layar

Screenshot asli dari aplikasi yang berjalan lokal dengan data seed fiktif.

**Dashboard dosen** — kelas yang diampu, pengumpulan belum dinilai, essay menunggu penilaian, tenggat tugas, dan quiz mendatang/berlangsung.

![Dashboard dosen](docs/screenshots/dosen-dashboard.png)

**Quiz builder (dosen)** — pengaturan jadwal, durasi, batas percobaan, nilai lulus, kebijakan hasil, serta opsi **acak urutan soal dan opsi jawaban untuk setiap mahasiswa** (aktif secara default), dengan daftar soal berbagai tipe.

![Quiz builder dosen](docs/screenshots/quiz-builder.png)

**Mengerjakan quiz (mahasiswa)** — sisa waktu, navigasi soal, autosave, dan urutan soal yang diacak khusus per mahasiswa (soal numerik tampil sebagai nomor 1 pada percobaan ini).

![Mahasiswa mengerjakan quiz](docs/screenshots/mahasiswa-quiz.png)

**Dashboard admin** — ringkasan 2 dosen, 105 mahasiswa, 3 kelas, pengumpulan terbaru, dan percobaan quiz terbaru.

![Dashboard admin](docs/screenshots/admin-dashboard.png)

## Akun Demo

Semua akun demo memakai kata sandi **`demo123`**.

| Peran | Email | Keterangan |
|---|---|---|
| Admin | `admin@demo.local` | Kelola pengguna, kelas, peserta, pengumuman global |
| Dosen 1 | `dosen1@demo.local` | Mengampu IF-3A dan IF-3B |
| Dosen 2 | `dosen2@demo.local` | Mengampu IF-3C |
| Mahasiswa | `mahasiswa@demo.local` | Terdaftar di IF-3A, quiz tersedia untuk dicoba |
| Mahasiswa lain | `mhs002@demo.local` … `mhs105@demo.local` | Kata sandi sama (`demo123`) |

## Fitur per Peran

### Admin
- Dashboard total dosen/mahasiswa/kelas dan aktivitas terbaru
- CRUD pengguna (dosen & mahasiswa, NIM/NIDN, status aktif)
- CRUD kelas (dosen pengampu, jadwal, ruang, semester, kapasitas)
- Manajemen peserta kelas: tambah/keluarkan mahasiswa dengan pencarian dan penjaga kapasitas
- Pengumuman global

### Dosen
- Dashboard kelas saya, pengumpulan belum dinilai, essay menunggu penilaian, tenggat mendatang
- Materi per pertemuan (tautan atau unggah berkas)
- Tugas: buat/edit/hapus, lampiran, lihat pengumpulan (terkumpul/terlambat/belum), nilai + umpan balik
- **Quiz builder**: jadwal buka/tutup, durasi, batas percobaan, nilai lulus, **acak urutan soal untuk setiap mahasiswa (default aktif; nomor soal berbeda-beda tiap mahasiswa)** dan acak opsi jawaban, kebijakan hasil (langsung / setelah tutup / rilis manual), status draft/terbit. Pengacakan dapat dimatikan untuk quiz berurutan, misalnya studi kasus bersambung
- **8 tipe soal** dengan form dinamis, tambah/edit/hapus/urutkan soal, poin dan penjelasan per soal
- Penilaian essay, rekap quiz (rata-rata, tertinggi/terendah, tingkat kelulusan, analisis per soal), ekspor CSV hasil quiz
- Absensi per pertemuan (hadir/izin/sakit/alpa)
- Rekap nilai kelas + ekspor CSV (tugas, quiz, kehadiran)
- Pengumuman kelas
- Dosen hanya dapat mengelola kelasnya sendiri (403 untuk kelas dosen lain)

### Mahasiswa
- Dashboard kelas saya, tugas mendatang, quiz tersedia, nilai terbaru, pengumuman
- Materi kelas dan unduh berkas (hanya kelas yang diikuti)
- Pengumpulan tugas (teks dan/atau berkas), status terkumpul/terlambat/dinilai, kumpul ulang sebelum dinilai
- **Mengerjakan quiz**: urutan soal diacak khusus untuk tiap mahasiswa (soal nomor 1 tiap mahasiswa dapat berbeda), timer hitung mundur, navigasi soal dengan indikator terjawab, **autosave** (refresh tidak menghilangkan jawaban dan tidak mengubah urutan soal), konfirmasi kumpul, percobaan kedaluwarsa otomatis terkumpul dari jawaban tersimpan
- Hasil quiz sesuai kebijakan rilis; kunci jawaban tidak bocor sebelum waktunya
- Riwayat absensi dan jadwal kelas

## Aturan Penilaian Quiz

- **Pengacakan soal**: bila aktif (default), urutan soal dibuat acak secara kriptografis aman saat percobaan dimulai dan disimpan per percobaan (`question_order`). Urutan itu stabil selama percobaan (refresh, autosave, dan halaman hasil memakai urutan yang sama), berbeda antar-mahasiswa maupun antar-percobaan ulang, dan tidak pernah sama persis dengan urutan master dosen bila soal ≥ 2. Opsi jawaban, sisi kanan menjodohkan, dan item mengurutkan juga diacak per percobaan + per soal. Jawaban dan penilaian selalu dikunci berdasarkan `question_id`/`option_id`, sehingga urutan tampil tidak pernah memengaruhi skor.

- **Pilihan ganda kompleks**: nilai parsial = `max(0, (benar dipilih − salah dipilih) / total jawaban benar) × poin`
- **Menjodohkan**: proporsi pasangan benar × poin
- **Mengurutkan**: proporsi posisi item yang tepat × poin
- **Isian singkat**: tidak peka huruf besar/kecil dan spasi berlebih; mendukung beberapa jawaban yang diterima
- **Numerik**: benar bila selisih jawaban ≤ toleransi
- **Essay**: dinilai manual oleh dosen (skor 0 s.d. poin soal + umpan balik); total dan status lulus menjadi final setelah semua essay dinilai

## Keahlian yang Ditunjukkan

- **Laravel & Blade**: routing, controller, Eloquent relationship, migration, seeder/factory, policy, middleware peran, validasi form, dan unggah berkas terotorisasi
- **Desain sistem pembelajaran**: model kelas/peserta/materi/tugas/quiz/absensi yang saling terhubung untuk skala 3 kelas dan 105 mahasiswa
- **Mesin quiz**: 8 tipe soal, penilaian otomatis dengan nilai parsial, penilaian manual essay, timer, autosave, batas percobaan, dan kebijakan rilis hasil
- **Pengacakan per mahasiswa**: urutan soal acak kriptografis yang disimpan per percobaan, stabil selama pengerjaan, dan tidak pernah sama dengan urutan master
- **Pengujian**: 52 feature/unit test untuk otorisasi, alur tugas dan quiz, penilaian, ekspor CSV, dan pengacakan soal
- **Antarmuka Bahasa Indonesia**: dashboard per peran dengan Tailwind CSS yang responsif

## Teknologi

- Laravel 13, PHP 8.4, Laravel Breeze (Blade), Tailwind CSS
- SQLite untuk demo (`.env.example` siap dialihkan ke MySQL)
- Eloquent ORM, policy + middleware peran, form validation, file upload tervalidasi

## Skema Data (ERD)

```mermaid
erDiagram
    users ||--o{ courses : "mengampu (lecturer_id)"
    users ||--o{ enrollments : "terdaftar"
    courses ||--o{ enrollments : "peserta"
    courses ||--o{ materials : "materi"
    courses ||--o{ assignments : "tugas"
    assignments ||--o{ submissions : "pengumpulan"
    users ||--o{ submissions : "mengumpulkan"
    courses ||--o{ announcements : "pengumuman"
    courses ||--o{ attendance_sessions : "pertemuan"
    attendance_sessions ||--o{ attendance_records : "kehadiran"
    users ||--o{ attendance_records : "hadir"
    courses ||--o{ quizzes : "quiz"
    quizzes ||--o{ quiz_questions : "soal"
    quiz_questions ||--o{ quiz_options : "opsi"
    quizzes ||--o{ quiz_attempts : "percobaan"
    users ||--o{ quiz_attempts : "mengerjakan"
    quiz_attempts ||--o{ quiz_answers : "jawaban"
    quiz_questions ||--o{ quiz_answers : "dijawab"
```

Tabel utama: `users` (role, nim, nidn, is_active), `courses`, `enrollments`, `materials`, `assignments`, `submissions`, `announcements`, `attendance_sessions`, `attendance_records`, `quizzes`, `quiz_questions` (type + config JSON), `quiz_options`, `quiz_attempts`, `quiz_answers`.

## Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000 lalu masuk dengan akun demo di atas.

Untuk MySQL: ubah `DB_CONNECTION=mysql` dan isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` pada `.env`, lalu jalankan ulang migrasi + seed.

## Pengujian

```bash
php artisan test
```

52 test (feature + unit) mencakup: login per peran, batas otorisasi (dosen kelas lain, mahasiswa tidak terdaftar, mahasiswa tidak bisa menilai), CRUD admin + kapasitas enrollment, CRUD materi/tugas, pengumpulan + flag terlambat + kumpul ulang, penilaian, absensi, ekspor CSV, validasi unggahan, pembuatan quiz dan kedelapan tipe soal beserta validasinya, akses quiz di luar jendela/draft, batas percobaan, autosave + submit, kebenaran penilaian otomatis termasuk nilai parsial, essay pending lalu penilaian manual, kebijakan visibilitas hasil, percobaan kedaluwarsa, serta rekap/ekspor quiz, dan pengacakan soal: urutan berbeda antar-mahasiswa dan tidak pernah sama dengan urutan master, stabil saat dibuka ulang/autosave, urutan master bila pengacakan dimatikan, penilaian berdasarkan question_id, serta acak opsi per percobaan+soal.

## Struktur Project

```
app/Http/Controllers/        Dashboard, Course, Material, Assignment, Submission,
                             Announcement, Attendance, GradeRecap, Quiz,
                             QuizAttempt, QuizGrading, Admin/*
app/Models/                  User, Course, Material, Assignment, Submission,
                             Announcement, Attendance*, Quiz, QuizQuestion,
                             QuizOption, QuizAttempt, QuizAnswer
app/Services/QuizGrader.php  Mesin penilaian otomatis + nilai parsial
app/Services/QuizOrderShuffler.php  Acak urutan soal per percobaan + opsi per soal
app/Policies/CoursePolicy.php
database/migrations/         Skema LMS + quiz
database/seeders/            Data demo fiktif (3 kelas, 2 dosen, 105 mahasiswa)
resources/views/             Blade + Tailwind per peran
tests/Feature/               LmsTest, QuizTest, auth/profile Breeze
scripts/make_social_preview.py  Generator social preview GitHub 1280×640
docs/social-preview.png      Social preview repo
docs/screenshots/            Screenshot asli aplikasi (dashboard, quiz builder, pengerjaan quiz)
```

Social preview dapat dibuat ulang dengan:

```bash
pip install -r scripts/requirements.txt
python3 scripts/make_social_preview.py
```

## Keterbatasan & Pengembangan Berikutnya

- Belum ada forum diskusi, notifikasi email/push, dan SSO kampus
- Bank soal bersama antar-quiz dan impor soal (mis. format GIFT) belum tersedia
- Proctoring/pengawasan ujian tidak termasuk cakupan demo

## Penulis

**Ralphi Adam Subekti** — project portofolio LMS skala kecil (Laravel + Blade + Tailwind).
