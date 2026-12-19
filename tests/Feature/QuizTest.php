<?php
namespace Tests\Feature;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen; private User $mahasiswa; private User $luar; private Course $course; private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dosen = User::factory()->dosen()->create();
        $this->mahasiswa = User::factory()->mahasiswa()->create();
        $this->luar = User::factory()->mahasiswa()->create();
        $this->course = Course::factory()->create(['lecturer_id' => $this->dosen->id]);
        $this->course->students()->attach($this->mahasiswa->id);
        $this->quiz = $this->makeQuiz();
    }

    private function makeQuiz(array $overrides = []): Quiz
    {
        $quiz = $this->course->quizzes()->create(array_merge([
            'title' => 'Quiz Uji', 'description' => 'Instruksi',
            'opens_at' => now()->subDay(), 'closes_at' => now()->addDays(7),
            'duration_minutes' => 30, 'max_attempts' => 2, 'passing_score' => 60,
            'show_results' => 'immediate', 'status' => 'published',
        ], $overrides));
        // Pilihan ganda (10)
        $q = $quiz->questions()->create(['type' => 'multiple_choice', 'question' => 'Ibu kota Indonesia?', 'points' => 10, 'sort_order' => 1]);
        $q->options()->createMany([
            ['text' => 'Jakarta', 'is_correct' => true, 'sort_order' => 1],
            ['text' => 'Bandung', 'is_correct' => false, 'sort_order' => 2],
        ]);
        // Pilihan ganda kompleks (20): 2 benar dari 4
        $q = $quiz->questions()->create(['type' => 'multiple_response', 'question' => 'Pilih bilangan genap', 'points' => 20, 'sort_order' => 2]);
        $q->options()->createMany([
            ['text' => '2', 'is_correct' => true, 'sort_order' => 1],
            ['text' => '3', 'is_correct' => false, 'sort_order' => 2],
            ['text' => '4', 'is_correct' => true, 'sort_order' => 3],
            ['text' => '5', 'is_correct' => false, 'sort_order' => 4],
        ]);
        // Benar/salah (10)
        $quiz->questions()->create(['type' => 'true_false', 'question' => 'Air mendidih pada 100C', 'points' => 10, 'config' => ['correct' => true], 'sort_order' => 3]);
        // Isian singkat (10)
        $quiz->questions()->create(['type' => 'short_answer', 'question' => 'Framework PHP?', 'points' => 10, 'config' => ['accepted' => ['Laravel']], 'sort_order' => 4]);
        // Numerik (10)
        $quiz->questions()->create(['type' => 'numeric', 'question' => 'Nilai pi 2 desimal?', 'points' => 10, 'config' => ['answer' => 3.14, 'tolerance' => 0.01], 'sort_order' => 5]);
        // Menjodohkan (20): 2 pasangan
        $quiz->questions()->create(['type' => 'matching', 'question' => 'Jodohkan', 'points' => 20, 'sort_order' => 6,
            'config' => ['pairs' => [['left' => 'HTML', 'right' => 'Struktur'], ['left' => 'CSS', 'right' => 'Tampilan']]]]);
        // Mengurutkan (10): 3 item
        $quiz->questions()->create(['type' => 'ordering', 'question' => 'Urutkan', 'points' => 10, 'sort_order' => 7,
            'config' => ['items' => ['Satu', 'Dua', 'Tiga']]]);
        // Essay (20)
        $quiz->questions()->create(['type' => 'essay', 'question' => 'Jelaskan konsep MVC', 'points' => 20, 'sort_order' => 8]);
        return $quiz->fresh();
    }

    private function correctAnswers(Quiz $quiz): array
    {
        $answers = [];
        foreach ($quiz->questions()->with('options')->get() as $q) {
            $answers[$q->id] = match ($q->type) {
                'multiple_choice' => $q->options->firstWhere('is_correct', true)->id,
                'multiple_response' => $q->options->where('is_correct', true)->pluck('id')->all(),
                'true_false' => '1',
                'short_answer' => '  laravel ',
                'numeric' => 3.145,
                'matching' => ['Struktur', 'Tampilan'],
                'ordering' => ['Satu', 'Dua', 'Tiga'],
                'essay' => 'MVC memisahkan Model, View, dan Controller...',
                default => null,
            };
        }
        return $answers;
    }

    private function startAttempt(User $user, ?Quiz $quiz = null): QuizAttempt
    {
        $quiz ??= $this->quiz;
        $this->actingAs($user)->post(route('courses.quizzes.start', [$this->course, $quiz]))->assertRedirect();
        return $quiz->attempts()->where('user_id', $user->id)->latest()->first();
    }

    public function test_dosen_creates_quiz_and_each_question_type(): void
    {
        $this->actingAs($this->dosen)->post(route('courses.quizzes.store', $this->course), [
            'title' => 'Quiz Baru', 'opens_at' => now()->format('Y-m-d H:i:s'), 'closes_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'duration_minutes' => 30, 'max_attempts' => 1, 'passing_score' => 60, 'show_results' => 'immediate', 'status' => 'draft',
        ])->assertRedirect();
        $quiz = Quiz::where('title', 'Quiz Baru')->first();
        $this->assertNotNull($quiz);

        $payloads = [
            ['type' => 'multiple_choice', 'question' => 'Q1', 'points' => 10, 'options' => ['A','B'], 'correct_options' => [0]],
            ['type' => 'multiple_response', 'question' => 'Q2', 'points' => 10, 'options' => ['A','B','C'], 'correct_options' => [0,2]],
            ['type' => 'true_false', 'question' => 'Q3', 'points' => 10, 'correct_boolean' => '1'],
            ['type' => 'short_answer', 'question' => 'Q4', 'points' => 10, 'accepted_answers' => "Jakarta\nDKI Jakarta"],
            ['type' => 'numeric', 'question' => 'Q5', 'points' => 10, 'numeric_answer' => 42, 'tolerance' => 0.5],
            ['type' => 'matching', 'question' => 'Q6', 'points' => 10, 'match_left' => ['A','B'], 'match_right' => ['1','2']],
            ['type' => 'ordering', 'question' => 'Q7', 'points' => 10, 'order_items' => ['A','B','C']],
            ['type' => 'essay', 'question' => 'Q8', 'points' => 20],
        ];
        foreach ($payloads as $payload) {
            $this->actingAs($this->dosen)->post(route('courses.quizzes.questions.store', [$this->course, $quiz]), $payload)
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame(8, $quiz->questions()->count());
        $this->assertSame(8, $quiz->questions()->distinct()->count('type'));
    }

    public function test_question_validation_failures(): void
    {
        // Pilihan ganda tanpa jawaban benar.
        $this->actingAs($this->dosen)->post(route('courses.quizzes.questions.store', [$this->course, $this->quiz]), [
            'type' => 'multiple_choice', 'question' => 'Q', 'points' => 10, 'options' => ['A','B'], 'correct_options' => [],
        ])->assertSessionHasErrors();
        // Pilihan ganda tunggal dengan dua jawaban benar.
        $this->actingAs($this->dosen)->post(route('courses.quizzes.questions.store', [$this->course, $this->quiz]), [
            'type' => 'multiple_choice', 'question' => 'Q', 'points' => 10, 'options' => ['A','B'], 'correct_options' => [0,1],
        ])->assertSessionHasErrors();
        // Toleransi numerik negatif.
        $this->actingAs($this->dosen)->post(route('courses.quizzes.questions.store', [$this->course, $this->quiz]), [
            'type' => 'numeric', 'question' => 'Q', 'points' => 10, 'numeric_answer' => 1, 'tolerance' => -1,
        ])->assertSessionHasErrors('tolerance');
        // Menjodohkan kurang dari 2 pasangan.
        $this->actingAs($this->dosen)->post(route('courses.quizzes.questions.store', [$this->course, $this->quiz]), [
            'type' => 'matching', 'question' => 'Q', 'points' => 10, 'match_left' => ['A'], 'match_right' => ['1'],
        ])->assertSessionHasErrors();
    }

    public function test_student_cannot_access_quiz_outside_enrollment_window_or_draft(): void
    {
        $this->actingAs($this->luar)->post(route('courses.quizzes.start', [$this->course, $this->quiz]))->assertForbidden();
        $draft = $this->makeQuiz(['status' => 'draft', 'title' => 'Draft']);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.start', [$this->course, $draft]))->assertForbidden();
        $closed = $this->makeQuiz(['opens_at' => now()->subDays(5), 'closes_at' => now()->subDay(), 'title' => 'Tutup']);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.start', [$this->course, $closed]))->assertForbidden();
        $future = $this->makeQuiz(['opens_at' => now()->addDay(), 'closes_at' => now()->addDays(3), 'title' => 'Nanti']);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.start', [$this->course, $future]))->assertForbidden();
    }

    public function test_autosave_submit_and_auto_grading_all_objective_types(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $answers = $this->correctAnswers($this->quiz);
        $this->actingAs($this->mahasiswa)->postJson(route('courses.quizzes.attempts.autosave', [$this->course, $this->quiz, $attempt]), [
            'answers' => $answers,
        ])->assertOk()->assertJsonStructure(['saved_at']);
        $this->assertSame(8, $attempt->answers()->count());

        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.attempts.submit', [$this->course, $this->quiz, $attempt]), [
            'answers' => $answers,
        ])->assertRedirect();
        $attempt->refresh();
        // Semua objektif benar: 10+20+10+10+10+20+10 = 90; essay pending.
        $this->assertSame(90.0, $attempt->auto_score);
        $this->assertSame('pending_essay', $attempt->status);
        $this->assertNull($attempt->passed);
    }

    public function test_partial_credit_rules(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $answers = $this->correctAnswers($this->quiz);
        $questions = $this->quiz->questions()->with('options')->get()->keyBy('type');
        // Kompleks: 1 benar + 1 salah dari 2 benar -> max(0,(1-1)/2)=0
        $mr = $questions['multiple_response'];
        $answers[$mr->id] = [$mr->options[0]->id, $mr->options[1]->id];
        // Menjodohkan: 1 dari 2 pasangan benar -> 10 dari 20
        $answers[$questions['matching']->id] = ['Struktur', 'Struktur'];
        // Mengurutkan: 1 posisi tepat dari 3 -> 3.33 dari 10
        $answers[$questions['ordering']->id] = ['Satu', 'Tiga', 'Dua'];
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.attempts.submit', [$this->course, $this->quiz, $attempt]), [
            'answers' => $answers,
        ]);
        $attempt->refresh();
        // 10 (MC) + 0 (MR) + 10 (TF) + 10 (short) + 10 (numeric) + 10 (matching) + 3.33 (ordering) = 53.33
        $this->assertEqualsWithDelta(53.33, $attempt->auto_score, 0.01);
    }

    public function test_essay_manual_grading_updates_total_and_pass(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.attempts.submit', [$this->course, $this->quiz, $attempt]), [
            'answers' => $this->correctAnswers($this->quiz),
        ]);
        $essay = $attempt->answers()->whereHas('question', fn ($q) => $q->where('type','essay'))->first();
        $this->actingAs($this->dosen)->post(route('courses.quizzes.attempts.grade-essay', [$this->course, $this->quiz, $attempt]), [
            'scores' => [$essay->id => 16], 'feedbacks' => [$essay->id => 'Baik'],
        ])->assertRedirect();
        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertSame(106.0, $attempt->total_score);
        $this->assertTrue($attempt->passed);
        // Skor melebihi poin ditolak.
        $this->actingAs($this->dosen)->post(route('courses.quizzes.attempts.grade-essay', [$this->course, $this->quiz, $attempt]), [
            'scores' => [$essay->id => 999],
        ])->assertStatus(422);
    }

    public function test_attempt_limit_enforced(): void
    {
        $quiz = $this->makeQuiz(['max_attempts' => 1, 'title' => 'Sekali']);
        $attempt = $this->startAttempt($this->mahasiswa, $quiz);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.attempts.submit', [$this->course, $quiz, $attempt]), [
            'answers' => $this->correctAnswers($quiz),
        ]);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.start', [$this->course, $quiz]))->assertStatus(422);
    }

    public function test_results_visibility_policies(): void
    {
        // after_close: kunci tidak bocor sebelum tutup.
        $quiz = $this->makeQuiz(['show_results' => 'after_close', 'title' => 'AfterClose']);
        $attempt = $this->startAttempt($this->mahasiswa, $quiz);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.attempts.submit', [$this->course, $quiz, $attempt]), [
            'answers' => $this->correctAnswers($quiz),
        ]);
        $this->actingAs($this->mahasiswa)->get(route('courses.quizzes.attempts.result', [$this->course, $quiz, $attempt]))
            ->assertOk()->assertDontSee('jawaban benar')->assertSee('belum dapat ditampilkan');
        // Dosen tetap bisa melihat.
        $this->actingAs($this->dosen)->get(route('courses.quizzes.attempts.result', [$this->course, $quiz, $attempt]))
            ->assertOk()->assertSee('jawaban benar');

        // manual: tampil setelah dirilis.
        $quiz2 = $this->makeQuiz(['show_results' => 'manual', 'title' => 'Manual']);
        $attempt2 = $this->startAttempt($this->mahasiswa, $quiz2);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.attempts.submit', [$this->course, $quiz2, $attempt2]), [
            'answers' => $this->correctAnswers($quiz2),
        ]);
        $this->actingAs($this->mahasiswa)->get(route('courses.quizzes.attempts.result', [$this->course, $quiz2, $attempt2]))
            ->assertDontSee('jawaban benar');
        $this->actingAs($this->dosen)->post(route('courses.quizzes.release', [$this->course, $quiz2]))->assertRedirect();
        $this->actingAs($this->mahasiswa)->get(route('courses.quizzes.attempts.result', [$this->course, $quiz2, $attempt2]))
            ->assertSee('jawaban benar');
    }

    public function test_expired_attempt_auto_submitted_from_saved_answers(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $this->actingAs($this->mahasiswa)->postJson(route('courses.quizzes.attempts.autosave', [$this->course, $this->quiz, $attempt]), [
            'answers' => $this->correctAnswers($this->quiz),
        ])->assertOk();
        $attempt->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($this->mahasiswa)->get(route('courses.quizzes.attempts.show', [$this->course, $this->quiz, $attempt]))
            ->assertRedirect(route('courses.quizzes.attempts.result', [$this->course, $this->quiz, $attempt]));
        $attempt->refresh();
        $this->assertNotNull($attempt->submitted_at);
        $this->assertSame(90.0, $attempt->auto_score);
    }

    public function test_quiz_recap_and_csv_export_contain_scores(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.attempts.submit', [$this->course, $this->quiz, $attempt]), [
            'answers' => $this->correctAnswers($this->quiz),
        ]);
        $this->actingAs($this->dosen)->get(route('courses.quizzes.attempts.index', [$this->course, $this->quiz]))
            ->assertOk()->assertSee($this->mahasiswa->name);
        $csv = $this->actingAs($this->dosen)->get(route('courses.quizzes.export', [$this->course, $this->quiz]))->streamedContent();
        $this->assertStringContainsString($this->mahasiswa->nim, $csv);
        $this->assertStringContainsString('90', $csv);
        // Rekap nilai kelas memuat kolom quiz.
        $recap = $this->actingAs($this->dosen)->get(route('courses.grades.export', $this->course))->streamedContent();
        $this->assertStringContainsString('Quiz: Quiz Uji', $recap);
        $this->actingAs($this->mahasiswa)->get(route('courses.quizzes.export', [$this->course, $this->quiz]))->assertForbidden();
    }

    public function test_dosen_other_class_cannot_manage_quiz(): void
    {
        $other = User::factory()->dosen()->create();
        $this->actingAs($other)->get(route('courses.quizzes.edit', [$this->course, $this->quiz]))->assertForbidden();
        $this->actingAs($this->mahasiswa)->post(route('courses.quizzes.store', $this->course), [
            'title' => 'X', 'opens_at' => now(), 'closes_at' => now()->addDay(), 'duration_minutes' => 10,
            'max_attempts' => 1, 'passing_score' => 60, 'show_results' => 'immediate', 'status' => 'draft',
        ])->assertForbidden();
    }

    private function makeManyQuestionQuiz(bool $shuffle): Quiz
    {
        $quiz = $this->course->quizzes()->create([
            'title' => 'Quiz Acak '.($shuffle ? 'Aktif' : 'Nonaktif'),
            'opens_at' => now()->subDay(), 'closes_at' => now()->addDays(7),
            'duration_minutes' => 30, 'max_attempts' => 3, 'passing_score' => 60,
            'shuffle_questions' => $shuffle, 'shuffle_options' => true,
            'show_results' => 'immediate', 'status' => 'published',
        ]);
        for ($i = 1; $i <= 10; $i++) {
            $q = $quiz->questions()->create([
                'type' => 'multiple_choice', 'question' => "Soal acak nomor master {$i}?",
                'points' => 10, 'sort_order' => $i,
            ]);
            $q->options()->createMany([
                ['text' => "Benar {$i}", 'is_correct' => true, 'sort_order' => 1],
                ['text' => "Salah {$i}", 'is_correct' => false, 'sort_order' => 2],
            ]);
        }
        return $quiz->fresh();
    }

    public function test_shuffle_on_gives_each_student_different_numbering_never_master_order(): void
    {
        $quiz = $this->makeManyQuestionQuiz(true);
        $master = $quiz->questions()->pluck('id')->all();
        $orders = [];
        for ($i = 0; $i < 6; $i++) {
            $student = User::factory()->mahasiswa()->create();
            $this->course->students()->attach($student->id);
            $attempt = $this->startAttempt($student, $quiz);
            $order = $attempt->question_order;
            $sorted = $order;
            sort($sorted);
            $this->assertSame($master, $sorted, 'Urutan percobaan harus permutasi semua soal');
            $this->assertNotSame($master, $order, 'Nomor soal mahasiswa tidak boleh sama persis dengan urutan master');
            $orders[] = implode(',', $order);
        }
        $this->assertGreaterThan(1, count(array_unique($orders)), 'Mahasiswa berbeda mendapat urutan berbeda');

        // Penomoran di halaman pengerjaan mengikuti urutan percobaan itu.
        $attempt = $quiz->attempts()->latest()->first();
        $student = User::find($attempt->user_id);
        $content = $this->actingAs($student)
            ->get(route('courses.quizzes.attempts.show', [$this->course, $quiz, $attempt]))
            ->assertOk()->assertSee('Urutan soal diacak khusus untukmu')->getContent();
        $positions = [];
        foreach ($attempt->question_order as $questionId) {
            $positions[] = strpos($content, 'id="soal-'.$questionId.'"');
        }
        $sortedPositions = $positions;
        sort($sortedPositions);
        $this->assertSame($sortedPositions, $positions, 'Soal tampil sesuai urutan acak percobaan');
    }

    public function test_shuffled_order_persists_across_reopen_and_autosave(): void
    {
        $quiz = $this->makeManyQuestionQuiz(true);
        $attempt = $this->startAttempt($this->mahasiswa, $quiz);
        $order = $attempt->question_order;

        // Membuka ulang halaman dan menekan mulai lagi tidak mengacak ulang.
        $this->actingAs($this->mahasiswa)
            ->get(route('courses.quizzes.attempts.show', [$this->course, $quiz, $attempt]))->assertOk();
        $this->actingAs($this->mahasiswa)
            ->post(route('courses.quizzes.start', [$this->course, $quiz]))
            ->assertRedirect(route('courses.quizzes.attempts.show', [$this->course, $quiz, $attempt]));
        $this->actingAs($this->mahasiswa)->postJson(
            route('courses.quizzes.attempts.autosave', [$this->course, $quiz, $attempt]),
            ['answers' => [$order[0] => '1']]
        )->assertOk();

        $this->assertSame($order, $attempt->fresh()->question_order);
        $this->assertSame(1, $quiz->attempts()->where('user_id', $this->mahasiswa->id)->count());
    }

    public function test_shuffle_off_keeps_master_order_and_shuffle_is_default(): void
    {
        $quiz = $this->makeManyQuestionQuiz(false);
        $attempt = $this->startAttempt($this->mahasiswa, $quiz);
        $this->assertSame($quiz->questions()->pluck('id')->all(), $attempt->question_order);

        // Default model/factory/form: acak soal aktif.
        $this->assertTrue((new Quiz)->shuffle_questions);
        $this->assertTrue(Quiz::factory()->make()->shuffle_questions);
        $this->actingAs($this->dosen)->get(route('courses.show', $this->course))
            ->assertOk()
            ->assertSee('name="shuffle_questions" value="1" checked', false)
            ->assertSee('nomor soal berbeda-beda tiap mahasiswa');
    }

    public function test_grading_by_question_id_unaffected_by_shuffled_numbering(): void
    {
        $quiz = $this->makeManyQuestionQuiz(true);
        $attempt = $this->startAttempt($this->mahasiswa, $quiz);
        $this->assertNotSame($quiz->questions()->pluck('id')->all(), $attempt->question_order);

        $answers = [];
        foreach ($quiz->questions()->with('options')->get() as $q) {
            $answers[$q->id] = $q->options->firstWhere('is_correct', true)->id;
        }
        $this->actingAs($this->mahasiswa)
            ->post(route('courses.quizzes.attempts.submit', [$this->course, $quiz, $attempt]), ['answers' => $answers])
            ->assertRedirect();
        $attempt->refresh();
        $this->assertSame(100.0, $attempt->auto_score);
        $this->assertSame('graded', $attempt->status);
        $this->assertTrue($attempt->passed);
    }
}
