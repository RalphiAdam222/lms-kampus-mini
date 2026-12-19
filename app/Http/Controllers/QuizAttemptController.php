<?php
namespace App\Http\Controllers;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Services\QuizGrader;
use App\Services\QuizOrderShuffler;
use Illuminate\Http\Request;
class QuizAttemptController extends Controller
{
    public function __construct(private QuizGrader $grader) {}

    public function start(Request $request, Course $course, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless($user->isMahasiswa() && $course->hasStudent($user), 403);
        abort_unless($quiz->course_id === $course->id, 404);
        abort_unless($quiz->isOpen(), 403, 'Quiz belum dibuka, sudah ditutup, atau masih draft.');
        abort_if($quiz->questions()->count() === 0, 422, 'Quiz belum memiliki soal.');

        $inProgress = $quiz->attempts()->where('user_id', $user->id)->where('status','in_progress')->latest()->first();
        if ($inProgress) {
            if ($inProgress->isExpired()) {
                $this->finalize($inProgress);
            } else {
                return redirect()->route('courses.quizzes.attempts.show', [$course, $quiz, $inProgress]);
            }
        }
        $count = $quiz->attempts()->where('user_id', $user->id)->count();
        abort_if($count >= $quiz->max_attempts, 422, 'Batas percobaan quiz sudah tercapai.');

        // Urutan soal diacak per percobaan (nomor soal berbeda-beda tiap
        // mahasiswa) lalu disimpan, sehingga stabil selama percobaan ini.
        $order = QuizOrderShuffler::questionOrder(
            $quiz->questions()->pluck('id')->all(),
            (bool) $quiz->shuffle_questions
        );
        $attempt = $quiz->attempts()->create([
            'user_id' => $user->id,
            'attempt_number' => $count + 1,
            'started_at' => now(),
            'expires_at' => now()->addMinutes($quiz->duration_minutes),
            'status' => 'in_progress',
            'max_score' => $quiz->totalPoints(),
            'question_order' => $order,
        ]);
        return redirect()->route('courses.quizzes.attempts.show', [$course, $quiz, $attempt]);
    }

    public function show(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $course, $quiz, $attempt);
        if ($attempt->isExpired()) $this->finalize($attempt);
        if ($attempt->status !== 'in_progress') {
            return redirect()->route('courses.quizzes.attempts.result', [$course, $quiz, $attempt]);
        }
        $questions = $this->orderedQuestions($quiz, $attempt);
        $answers = $attempt->answers()->get()->keyBy('quiz_question_id');
        return view('quizzes.take', compact('course','quiz','attempt','questions','answers'));
    }

    public function autosave(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $course, $quiz, $attempt);
        abort_if($attempt->status !== 'in_progress' || $attempt->isExpired(), 422, 'Percobaan sudah berakhir.');
        $data = $request->validate(['answers' => ['required','array']]);
        $this->saveAnswers($quiz, $attempt, $data['answers']);
        return response()->json(['saved_at' => now()->toTimeString(), 'answered' => $attempt->answers()->whereNotNull('answer')->count()]);
    }

    public function submit(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $course, $quiz, $attempt);
        if ($attempt->status === 'in_progress') {
            if ($request->has('answers') && is_array($request->input('answers'))) {
                $this->saveAnswers($quiz, $attempt, $request->input('answers'));
            }
            $this->finalize($attempt);
        }
        return redirect()->route('courses.quizzes.attempts.result', [$course, $quiz, $attempt])
            ->with('success', 'Quiz berhasil dikumpulkan.');
    }

    public function result(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt)
    {
        $user = $request->user();
        $isOwner = $attempt->user_id === $user->id;
        abort_unless($quiz->course_id === $course->id && $attempt->quiz_id === $quiz->id, 404);
        abort_unless($isOwner || $user->isAdmin() || $course->isTaughtBy($user), 403);
        if ($attempt->isExpired()) $this->finalize($attempt);
        $visible = $user->isAdmin() || $course->isTaughtBy($user) || $quiz->resultsVisible();
        $questions = $this->orderedQuestions($quiz, $attempt);
        $answers = $attempt->answers()->get()->keyBy('quiz_question_id');
        return view('quizzes.result', compact('course','quiz','attempt','questions','answers','visible'));
    }

    private function authorizeAttempt(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt): void
    {
        abort_unless($quiz->course_id === $course->id && $attempt->quiz_id === $quiz->id, 404);
        abort_unless($attempt->user_id === $request->user()->id, 403);
    }
    private function orderedQuestions(Quiz $quiz, QuizAttempt $attempt)
    {
        $questions = $quiz->questions()->with('options')->get()->keyBy('id');
        $order = $attempt->question_order ?: $questions->keys()->all();
        return collect($order)->map(fn ($id) => $questions->get($id))->filter()->values();
    }
    private function saveAnswers(Quiz $quiz, QuizAttempt $attempt, array $answers): void
    {
        $validIds = $quiz->questions()->pluck('id')->all();
        foreach ($answers as $questionId => $value) {
            if (! in_array((int) $questionId, $validIds, true)) continue;
            QuizAnswer::updateOrCreate(
                ['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => (int) $questionId],
                ['answer' => ['value' => $value]]
            );
        }
    }
    private function finalize(QuizAttempt $attempt): void
    {
        $attempt->update(['submitted_at' => now(), 'status' => 'submitted']);
        $this->grader->gradeAttempt($attempt->fresh());
    }
}
