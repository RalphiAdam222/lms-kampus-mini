# PLAN — LMS Kampus Mini

Project portofolio/demo Ralphi Adam Subekti (19 Desember 2026). Data seed seluruhnya fiktif; bukan pengalaman kerja dan bukan sistem produksi kampus.

## Permintaan

> "saya ingin membuat sebuah LMS untuk mahasiswa dengan skala kecil, sekitar 3 kelas berisi 30-40 mahasiswa dengan 2 dosen"
> "tidak hanya pengumpulan tugas saja, tolong buat setup untuk quiz juga dengan tipe isian seperti pilihan ganda, isian singkat, essay, dll"
> "tambahan untuk fitur quiz, yaitu fitur untuk mengacak pertanyaan disetiap nomor. jadi tiap mahasiswa tidak selalu mendapatkan soal yang sesuai dengan nomornya"

## Skala & Seed

- 1 admin, 2 dosen, 105 mahasiswa, 3 kelas × 35 mahasiswa (kapasitas kelas 40)
- IF-3A Pemrograman Web (dosen 1), IF-3B Basis Data (dosen 1), IF-3C Statistika dan Probabilitas (dosen 2)
- Per kelas: 6 materi pertemuan, 3 tugas (dinilai / terlambat sebagian / mendatang), 2 pertemuan absensi, pengumuman, 1 quiz terbit + 1 quiz draft
- Percobaan quiz seed: sebagian tergraded penuh, sebagian essay pending; mahasiswa demo belum mengerjakan quiz IF-3A sehingga tersedia untuk dicoba
- Akun demo kata sandi `demo123` (admin/dosen1/dosen2/mahasiswa @demo.local, mahasiswa lain mhs002–mhs105)

## Keputusan Desain

- **Stack**: Laravel 13 + Breeze Blade + Tailwind, SQLite untuk demo, `.env.example` siap MySQL. Konsisten dengan project Laravel portofolio sebelumnya (Helpdesk, Inventory).
- **Registrasi publik dimatikan**: akun dibuat admin, sesuai alur kampus. Akun nonaktif tidak dapat masuk.
- **Otorisasi**: middleware `role` + `CoursePolicy` (view: admin/dosen pengampu/mahasiswa terdaftar; manage: admin/dosen pengampu). Unduhan berkas memeriksa peran/enrollment/kepemilikan.
- **Tipe soal quiz (8)**: pilihan ganda, pilihan ganda kompleks, benar/salah, isian singkat, numerik, menjodohkan, mengurutkan, essay. Opsi pilihan ganda di tabel `quiz_options`; kunci tipe lain di kolom `config` JSON.
- **Nilai parsial**: kompleks `max(0,(benar−salah)/total benar)`; menjodohkan per pasangan; mengurutkan per posisi tepat. Isian singkat tidak peka kapital/spasi; numerik memakai toleransi.
- **Essay**: pending sampai dosen menilai; total/status lulus final setelah semua essay dinilai. Subtotal otomatis tetap ditampilkan.
- **Kebijakan hasil**: `immediate` / `after_close` / `manual` (rilis dosen). Kunci dan penjelasan tidak dirender sebelum kebijakan mengizinkan.
- **Percobaan**: `started_at`/`expires_at` di server dari durasi; autosave AJAX; kedaluwarsa → otomatis terkumpul dari jawaban tersimpan pada akses berikutnya; batas percobaan ditegakkan server-side.
- **Acak soal per mahasiswa (default aktif)**: saat percobaan dimulai, urutan soal diacak dengan Fisher–Yates `random_int()` (CSPRNG) lalu disimpan di `question_order`, sehingga nomor soal berbeda-beda tiap mahasiswa/perulangan, stabil selama satu percobaan (refresh/autosave/hasil), dan tidak pernah sama persis dengan urutan master dosen bila soal ≥ 2. Dosen dapat mematikan untuk quiz berurutan (studi kasus). Opsi jawaban, sisi kanan menjodohkan, dan item mengurutkan diacak deterministik dari seed (percobaan, soal, konteks): stabil dalam percobaan, berbeda antar-percobaan dan antar-soal. Penilaian dikunci `question_id`/`option_id`, jadi urutan tidak memengaruhi skor. Logika di `app/Services/QuizOrderShuffler.php` dengan tes unit + feature khusus pengacakan.
- **Rekap**: CSV kelas menggabungkan tugas, persentase quiz terbaik, dan kehadiran; CSV quiz terpisah per quiz. Pemisah `;` + BOM agar rapi di Excel Indonesia.

## Di Luar Cakupan (Pengembangan Berikutnya)

Forum diskusi, notifikasi, SSO, bank soal/impor GIFT, proctoring, screenshot README (TODO, tanpa screenshot palsu).

## Verifikasi

- `php artisan migrate:fresh --seed` berhasil; hitungan seed terverifikasi (1/2/105, 35 per kelas)
- `php artisan test`: 52 test lulus (LMS + quiz + pengacakan soal per mahasiswa + auth/profile)
- `npm run build` berhasil; smoke test HTTP login/dashboard per peran
