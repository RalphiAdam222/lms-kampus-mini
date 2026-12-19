<?php
namespace Database\Seeders;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\QuizGrader;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo fiktif untuk portofolio: 1 admin, 2 dosen, 105 mahasiswa,
 * 3 kelas berisi 35 mahasiswa. Semua nama/NIM/NIDN adalah data contoh.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->seedAll());
    }

    private function seedAll(): void
    {
        $password = Hash::make('demo123');
        $admin = User::create(['name' => 'Admin Akademik', 'email' => 'admin@demo.local', 'password' => $password, 'role' => 'admin', 'is_active' => true, 'email_verified_at' => now()]);
        $dosen1 = User::create(['name' => 'Dr. Sari Wulandari, M.Kom.', 'email' => 'dosen1@demo.local', 'password' => $password, 'role' => 'dosen', 'nidn' => '0401018001', 'is_active' => true, 'email_verified_at' => now()]);
        $dosen2 = User::create(['name' => 'Budi Santoso, S.T., M.T.', 'email' => 'dosen2@demo.local', 'password' => $password, 'role' => 'dosen', 'nidn' => '0402028202', 'is_active' => true, 'email_verified_at' => now()]);

        $first = ['Andi','Bunga','Citra','Dimas','Eka','Fajar','Gita','Hadi','Intan','Joko','Kirana','Lukman','Maya','Nanda','Oscar','Putri','Raka','Sinta','Taufik','Umi','Vino','Wulan','Yoga','Zahra','Arif','Bella','Candra','Dewi','Eko','Fitri','Galih','Hana','Ilham','Jihan','Krisna'];
        $last = ['Pratama','Saputra','Nugroho','Rahmawati','Hidayat','Puspita','Anggraini','Firmansyah','Lestari','Gunawan','Maharani','Setiawan','Utama','Ramadhan','Kusuma','Nugraha','Sari','Wibowo','Hartono','Salim','Halim','Pangestu','Azzahra','Maulana','Fadillah'];
        $students = [];
        for ($i = 0; $i < 105; $i++) {
            $name = $first[$i % count($first)].' '.$last[intdiv($i, count($first)) % count($last)];
            $students[] = User::create([
                'name' => $i === 0 ? 'Mahasiswa Demo' : $name,
                'email' => $i === 0 ? 'mahasiswa@demo.local' : sprintf('mhs%03d@demo.local', $i + 1),
                'password' => $password,
                'role' => 'mahasiswa',
                'nim' => sprintf('1301204%03d', $i + 1),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }

        $courseDefs = [
            ['code' => 'IF301', 'name' => 'Pemrograman Web', 'class_name' => 'IF-3A', 'lecturer' => $dosen1, 'day' => 'Senin', 'time' => '08:00-10:30', 'room' => 'Lab Komputer 2',
             'desc' => 'Membangun aplikasi web modern dengan HTML, CSS, JavaScript, PHP, dan framework Laravel.'],
            ['code' => 'IF302', 'name' => 'Basis Data', 'class_name' => 'IF-3B', 'lecturer' => $dosen1, 'day' => 'Rabu', 'time' => '10:30-13:00', 'room' => 'R.304',
             'desc' => 'Model relasional, SQL, normalisasi, transaksi, dan perancangan basis data.'],
            ['code' => 'IF303', 'name' => 'Statistika dan Probabilitas', 'class_name' => 'IF-3C', 'lecturer' => $dosen2, 'day' => 'Jumat', 'time' => '13:00-15:30', 'room' => 'R.201',
             'desc' => 'Statistika deskriptif, probabilitas, distribusi, estimasi, dan pengujian hipotesis.'],
        ];
        $courses = [];
        foreach ($courseDefs as $idx => $def) {
            $course = Course::create([
                'code' => $def['code'], 'name' => $def['name'], 'class_name' => $def['class_name'],
                'lecturer_id' => $def['lecturer']->id, 'semester' => 5, 'academic_year' => '2026/2027 Ganjil',
                'schedule_day' => $def['day'], 'schedule_time' => $def['time'], 'room' => $def['room'],
                'capacity' => 40, 'description' => $def['desc'],
            ]);
            $members = array_slice($students, $idx * 35, 35);
            $course->students()->attach(collect($members)->pluck('id')->all());
            $courses[] = [$course, $members];
            $this->seedCourseContent($course, $members, $def['lecturer']);
        }

        Announcement::create(['course_id' => null, 'author_id' => $admin->id,
            'title' => 'Selamat datang di LMS Kampus Mini',
            'body' => 'Platform demo pembelajaran untuk 3 kelas. Periksa jadwal, materi, tugas, dan quiz pada kelas masing-masing.']);
        Announcement::create(['course_id' => null, 'author_id' => $admin->id,
            'title' => 'Jadwal ujian akhir semester',
            'body' => 'Ujian akhir semester dilaksanakan dua minggu setelah pertemuan terakhir. Kartu ujian dapat diunduh melalui bagian akademik.']);

        $this->seedQuizzes($courses);
    }

    private function seedCourseContent(Course $course, array $members, User $dosen): void
    {
        $topics = [
            'Pemrograman Web' => ['Pengantar Web & HTTP','HTML & CSS Modern','JavaScript Dasar','PHP & Form Handling','Laravel: Routing & Blade','Laravel: Eloquent & CRUD'],
            'Basis Data' => ['Konsep Basis Data','Model Relasional & ERD','SQL Dasar (SELECT)','Join & Agregasi','Normalisasi','Transaksi & Indeks'],
            'Statistika dan Probabilitas' => ['Statistika Deskriptif','Peluang Dasar','Variabel Acak','Distribusi Normal','Estimasi Interval','Uji Hipotesis'],
        ][$course->name];
        foreach ($topics as $i => $topic) {
            $course->materials()->create([
                'week' => $i + 1, 'title' => $topic, 'type' => 'link',
                'description' => 'Materi pertemuan '.($i + 1).': '.$topic.'. Pelajari sebelum kelas dan kerjakan latihan mandiri.',
                'url' => 'https://example.com/materi/'.strtolower($course->code).'/pertemuan-'.($i + 1),
            ]);
        }

        $assignments = [
            ['title' => 'Tugas 1: Latihan '.($topics[1] ?? 'Dasar'), 'deadline' => now()->subDays(10), 'desc' => 'Kerjakan latihan sesuai instruksi pada materi pertemuan 2.'],
            ['title' => 'Tugas 2: Studi Kasus '.($topics[3] ?? 'Lanjutan'), 'deadline' => now()->subDays(2), 'desc' => 'Analisis studi kasus dan kumpulkan laporan singkat.'],
            ['title' => 'Tugas 3: Proyek Mini '.($topics[5] ?? 'Akhir'), 'deadline' => now()->addDays(7), 'desc' => 'Proyek mini berkelompok maksimal 3 orang. Kumpulkan tautan repositori dan laporan.'],
        ];
        foreach ($assignments as $ai => $def) {
            $assignment = $course->assignments()->create([
                'title' => $def['title'], 'description' => $def['desc'],
                'deadline' => $def['deadline'], 'max_score' => 100,
            ]);
            foreach ($members as $mi => $student) {
                $submit = $ai === 0 ? $mi < 32 : ($ai === 1 ? $mi < 27 : $mi < 6);
                if (! $submit) continue;
                $late = $ai === 1 && $mi >= 24;
                $graded = $ai === 0 && $mi < 28;
                $assignment->submissions()->create([
                    'user_id' => $student->id,
                    'content' => 'Jawaban '.$student->name.' untuk '.$def['title'].'. Tautan pengerjaan: https://example.com/tugas/'.$course->code.'/'.($mi + 1),
                    'submitted_at' => $def['deadline']->copy()->subHours($late ? -5 : 12 + $mi),
                    'is_late' => $late,
                    'score' => $graded ? 62 + (($mi * 7) % 38) : null,
                    'feedback' => $graded ? 'Sudah baik, perhatikan kerapian dokumentasi.' : null,
                    'graded_at' => $graded ? now()->subDays(6) : null,
                ]);
            }
        }

        $course->announcements()->create(['author_id' => $dosen->id,
            'title' => 'Pengingat tugas dan quiz '.$course->class_name,
            'body' => 'Tugas 3 dan quiz yang sedang dibuka wajib dikerjakan sebelum tenggat. Gunakan forum kelas bila ada kendala.']);

        foreach ([1, 2] as $meeting) {
            $session = $course->attendanceSessions()->create([
                'meeting_number' => $meeting,
                'date' => now()->subDays(14 - $meeting * 7)->toDateString(),
                'topic' => $topics[$meeting - 1],
            ]);
            foreach ($members as $mi => $student) {
                $status = ($mi + $meeting) % 17 === 0 ? 'sakit' : (($mi + $meeting) % 23 === 0 ? 'izin' : (($mi + $meeting) % 29 === 0 ? 'alpa' : 'hadir'));
                $session->records()->create(['user_id' => $student->id, 'status' => $status]);
            }
        }
    }

    private function seedQuizzes(array $courses): void
    {
        $grader = app(QuizGrader::class);
        $defs = [
            // Kelas IF-3A: quiz mencakup kedelapan tipe soal; mahasiswa demo belum mengerjakan.
            ['course' => 0, 'title' => 'Quiz 1: Dasar Pemrograman Web', 'show' => 'immediate', 'questions' => [
                ['multiple_choice', 'Tag HTML untuk membuat tautan adalah...', 10, null, [['<a>', true], ['<link>', false], ['<href>', false], ['<url>', false]]],
                ['multiple_response', 'Pilih semua bahasa/teknologi sisi klien (client-side).', 15, null, [['HTML', true], ['CSS', true], ['JavaScript', true], ['MySQL', false]]],
                ['true_false', 'HTTP adalah protokol stateless.', 10, ['correct' => true], []],
                ['short_answer', 'Framework PHP yang digunakan pada mata kuliah ini adalah...', 10, ['accepted' => ['Laravel']], []],
                ['numeric', 'Berapa hasil 15 x 4?', 10, ['answer' => 60, 'tolerance' => 0], []],
                ['matching', 'Jodohkan teknologi dengan fungsinya.', 15, ['pairs' => [
                    ['left' => 'HTML', 'right' => 'Struktur halaman'], ['left' => 'CSS', 'right' => 'Tampilan'],
                    ['left' => 'JavaScript', 'right' => 'Interaksi'], ['left' => 'SQL', 'right' => 'Query basis data'],
                ]], []],
                ['ordering', 'Urutkan tahap permintaan web dari awal.', 10, ['items' => ['Browser mengirim request', 'Server memproses', 'Server mengirim response', 'Browser me-render halaman']], []],
                ['essay', 'Jelaskan perbedaan pemrosesan client-side dan server-side beserta contohnya.', 20, null, []],
            ]],
            ['course' => 1, 'title' => 'Quiz 1: SQL dan Model Relasional', 'show' => 'immediate', 'questions' => [
                ['multiple_choice', 'Perintah SQL untuk mengambil data adalah...', 15, null, [['SELECT', true], ['GET', false], ['FETCH ALL', false], ['OPEN', false]]],
                ['multiple_response', 'Pilih semua perintah DDL.', 15, null, [['CREATE TABLE', true], ['ALTER TABLE', true], ['INSERT', false], ['DROP TABLE', true]]],
                ['true_false', 'Primary key boleh bernilai NULL.', 10, ['correct' => false], []],
                ['short_answer', 'Bentuk normal yang menghilangkan dependensi transitif disebut... (tulis singkatannya)', 15, ['accepted' => ['3NF', 'NF3']], []],
                ['numeric', 'Tabel memiliki 4 kolom dan 25 baris. Berapa jumlah sel data?', 10, ['answer' => 100, 'tolerance' => 0], []],
                ['matching', 'Jodohkan istilah basis data dengan artinya.', 15, ['pairs' => [
                    ['left' => 'Primary key', 'right' => 'Pengenal unik baris'], ['left' => 'Foreign key', 'right' => 'Rujukan ke tabel lain'],
                    ['left' => 'Indeks', 'right' => 'Mempercepat pencarian'],
                ]], []],
                ['essay', 'Jelaskan mengapa normalisasi penting dan risiko yang muncul bila tabel tidak dinormalisasi.', 20, null, []],
            ]],
            ['course' => 2, 'title' => 'Quiz 1: Probabilitas Dasar', 'show' => 'after_close', 'questions' => [
                ['multiple_choice', 'Peluang muncul mata dadu 6 pada satu lemparan adalah...', 15, null, [['1/6', true], ['1/3', false], ['1/2', false], ['5/6', false]]],
                ['true_false', 'Nilai peluang selalu berada pada rentang 0 sampai 1.', 10, ['correct' => true], []],
                ['short_answer', 'Ukuran pemusatan data yang paling sering muncul disebut...', 15, ['accepted' => ['Modus', 'Mode']], []],
                ['numeric', 'Rata-rata dari 4, 6, 8, dan 10 adalah...', 15, ['answer' => 7, 'tolerance' => 0.01], []],
                ['ordering', 'Urutkan langkah uji hipotesis.', 15, ['items' => ['Rumuskan H0 dan H1', 'Tentukan taraf signifikansi', 'Hitung statistik uji', 'Ambil keputusan']], []],
                ['matching', 'Jodohkan simbol dengan maknanya.', 10, ['pairs' => [
                    ['left' => 'μ', 'right' => 'Rata-rata populasi'], ['left' => 'σ', 'right' => 'Simpangan baku populasi'],
                    ['left' => 'n', 'right' => 'Ukuran sampel'],
                ]], []],
                ['essay', 'Berikan contoh penerapan probabilitas dalam kehidupan sehari-hari dan jelaskan cara menghitungnya.', 20, null, []],
            ]],
        ];

        foreach ($defs as $def) {
            [$course, $members] = $courses[$def['course']];
            $quiz = $course->quizzes()->create([
                'title' => $def['title'],
                'description' => 'Kerjakan secara mandiri. Jawaban tersimpan otomatis; periksa kembali sebelum mengumpulkan.',
                'opens_at' => now()->subDays(2), 'closes_at' => now()->addDays(7),
                'duration_minutes' => 45, 'max_attempts' => 2, 'passing_score' => 60,
                'shuffle_questions' => true, 'shuffle_options' => true,
                'show_results' => $def['show'], 'status' => 'published',
            ]);
            foreach ($def['questions'] as $qi => [$type, $text, $points, $config, $options]) {
                $question = $quiz->questions()->create([
                    'type' => $type, 'question' => $text, 'points' => $points,
                    'explanation' => 'Pembahasan dibahas pada pertemuan berikutnya.',
                    'config' => $config, 'sort_order' => $qi + 1,
                ]);
                foreach ($options as $oi => [$optText, $correct]) {
                    $question->options()->create(['text' => $optText, 'is_correct' => $correct, 'sort_order' => $oi + 1]);
                }
            }
            // Quiz draft contoh untuk dosen.
            $course->quizzes()->create([
                'title' => 'Quiz 2 (Draft): Materi Lanjutan '.$course->name,
                'description' => 'Masih disusun, belum diterbitkan.',
                'opens_at' => now()->addDays(14), 'closes_at' => now()->addDays(21),
                'duration_minutes' => 60, 'max_attempts' => 1, 'passing_score' => 60,
                'show_results' => 'manual', 'status' => 'draft',
            ]);

            // Percobaan seed: sebagian mahasiswa (bukan mahasiswa demo di kelas A).
            $quiz->load('questions.options');
            foreach ($members as $mi => $student) {
                if ($def['course'] === 0 && $mi === 0) continue; // demo mahasiswa: quiz tersedia untuk dicoba
                if ($mi > 14) continue;
                $attempt = $quiz->attempts()->create([
                    'user_id' => $student->id, 'attempt_number' => 1,
                    'started_at' => now()->subDay()->addMinutes($mi * 3),
                    'expires_at' => now()->subDay()->addMinutes($mi * 3 + 45),
                    'submitted_at' => now()->subDay()->addMinutes($mi * 3 + 25),
                    'status' => 'submitted', 'max_score' => $quiz->totalPoints(),
                    'question_order' => \App\Services\QuizOrderShuffler::questionOrder($quiz->questions->pluck('id')->all(), (bool) $quiz->shuffle_questions),
                ]);
                foreach ($quiz->questions as $qi => $question) {
                    $mostlyCorrect = ($mi + $qi) % 4 !== 0;
                    QuizAnswer::create([
                        'quiz_attempt_id' => $attempt->id,
                        'quiz_question_id' => $question->id,
                        'answer' => ['value' => $this->seedAnswer($question, $mostlyCorrect)],
                    ]);
                }
                $grader->gradeAttempt($attempt->fresh());
                // Sebagian essay sudah dinilai dosen; sisanya pending.
                if ($mi % 3 !== 0) {
                    $essay = $attempt->answers()->whereHas('question', fn ($q) => $q->where('type', 'essay'))->first();
                    if ($essay) {
                        $essay->update(['score' => round($essay->question->points * 0.8, 2),
                            'feedback' => 'Penjelasan runtut, tambahkan contoh konkret.', 'graded_at' => now()->subHours(5)]);
                        $grader->gradeAttempt($attempt->fresh());
                    }
                }
            }
        }
    }

    private function seedAnswer($question, bool $correct): mixed
    {
        $cfg = $question->config ?? [];
        return match ($question->type) {
            'multiple_choice' => $correct
                ? $question->options->firstWhere('is_correct', true)->id
                : $question->options->firstWhere('is_correct', false)->id,
            'multiple_response' => $correct
                ? $question->options->where('is_correct', true)->pluck('id')->all()
                : array_slice($question->options->where('is_correct', true)->pluck('id')->all(), 0, 1),
            'true_false' => $correct ? ($cfg['correct'] ? '1' : '0') : ($cfg['correct'] ? '0' : '1'),
            'short_answer' => $correct ? strtolower($cfg['accepted'][0]) : 'tidak tahu',
            'numeric' => $correct ? $cfg['answer'] : $cfg['answer'] + 5,
            'matching' => collect($cfg['pairs'])->map(fn ($p, $i) => $correct || $i > 0 ? $p['right'] : $cfg['pairs'][1]['right'])->all(),
            'ordering' => $correct ? $cfg['items'] : array_reverse($cfg['items']),
            'essay' => 'Jawaban essay mahasiswa: konsep utama dijelaskan dengan contoh penerapan pada studi kasus kelas.',
            default => null,
        };
    }
}
