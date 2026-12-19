<?php
namespace App\Http\Controllers;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Services\QuizGrader;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
class QuizGradingController extends Controller
{
    public function __construct(private QuizGrader $grader) {}

    public function attempts(Request $request, Course $course, Quiz $quiz)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id, 404);
        $attempts = $quiz->attempts()->with('student')
            ->when($request->search, fn ($q) => $q->whereHas('student', fn ($w) => $w->where('name','like',"%{$request->search}%")->orWhere('nim','like',"%{$request->search}%")))
            ->latest()->paginate(20)->withQueryString();
        $graded = $quiz->attempts()->whereIn('status',['graded','pending_essay'])->get();
        $stats = [
            'attempts' => $quiz->attempts()->count(),
            'average' => $graded->count() ? round($graded->avg(fn ($a) => $a->percentage()), 2) : null,
            'highest' => $graded->count() ? $graded->max(fn ($a) => $a->percentage()) : null,
            'lowest' => $graded->count() ? $graded->min(fn ($a) => $a->percentage()) : null,
            'pass_rate' => $graded->where('status','graded')->count() ? round($graded->where('passed', true)->count() / $graded->where('status','graded')->count() * 100, 2) : null,
        ];
        $questionStats = $quiz->questions()->with('options')->get()->map(function ($question) {
            $answers = QuizAnswer::where('quiz_question_id', $question->id)->whereNotNull('score')->get();
            return [
                'question' => $question,
                'answered' => $answers->count(),
                'avg_ratio' => $answers->count() && $question->points > 0 ? round($answers->avg('score') / $question->points * 100, 2) : null,
            ];
        });
        return view('quizzes.attempts', compact('course','quiz','attempts','stats','questionStats'));
    }

    public function gradeEssay(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id && $attempt->quiz_id === $quiz->id, 404);
        $data = $request->validate([
            'scores' => ['required','array'],
            'scores.*' => ['required','numeric','min:0'],
            'feedbacks' => ['nullable','array'],
        ]);
        foreach ($data['scores'] as $answerId => $score) {
            $answer = QuizAnswer::with('question')->where('quiz_attempt_id', $attempt->id)->find($answerId);
            if (! $answer || $answer->question->type !== 'essay') continue;
            abort_if((float) $score > (float) $answer->question->points, 422, 'Nilai essay melebihi poin maksimum soal.');
            $answer->update([
                'score' => $score,
                'feedback' => $data['feedbacks'][$answerId] ?? null,
                'graded_at' => now(),
            ]);
        }
        $this->grader->gradeAttempt($attempt->fresh());
        return back()->with('success', 'Penilaian essay tersimpan dan total diperbarui.');
    }

    public function exportCsv(Course $course, Quiz $quiz): StreamedResponse
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id, 404);
        return response()->streamDownload(function () use ($quiz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIM','Nama Mahasiswa','Percobaan','Mulai','Kumpul','Status','Skor Otomatis','Skor Essay','Total','Maksimum','Persentase','Lulus'], ';');
            foreach ($quiz->attempts()->with('student')->orderBy('user_id')->get() as $a) {
                fputcsv($out, [$a->student->nim, $a->student->name, $a->attempt_number, $a->started_at, $a->submitted_at,
                    $a->status, $a->auto_score, $a->manual_score, $a->total_score, $a->max_score, $a->percentage(),
                    $a->passed === null ? '' : ($a->passed ? 'Ya' : 'Tidak')], ';');
            }
            fclose($out);
        }, 'rekap-quiz-'.$quiz->id.'.csv', ['Content-Type' => 'text/csv']);
    }
}
