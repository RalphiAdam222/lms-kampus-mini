<?php
namespace App\Http\Controllers;
use App\Models\Course;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
class GradeRecapController extends Controller
{
    public function show(Course $course)
    {
        $this->authorize('manage', $course);
        [$headers, $rows] = $this->build($course);
        return view('grades.recap', compact('course','headers','rows'));
    }
    public function export(Course $course): StreamedResponse
    {
        $this->authorize('manage', $course);
        [$headers, $rows] = $this->build($course);
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) fputcsv($out, $row, ';');
            fclose($out);
        }, 'rekap-nilai-'.$course->class_name.'.csv', ['Content-Type' => 'text/csv']);
    }
    private function build(Course $course): array
    {
        $assignments = $course->assignments()->get();
        $quizzes = $course->quizzes()->get();
        $headers = array_merge(['NIM','Nama Mahasiswa'], $assignments->pluck('title')->all(),
            $quizzes->map(fn ($q) => 'Quiz: '.$q->title.' (%)')->all(), ['Rata-rata Tugas','Rata-rata Quiz (%)','Hadir (%)']);
        $sessions = $course->attendanceSessions()->with('records')->get();
        $rows = [];
        foreach ($course->students()->get() as $student) {
            $row = [$student->nim, $student->name];
            $scores = [];
            foreach ($assignments as $assignment) {
                $sub = $assignment->submissions()->where('user_id', $student->id)->first();
                $row[] = $sub?->score;
                if ($sub?->score !== null) $scores[] = $sub->score / $assignment->max_score * 100;
            }
            $quizScores = [];
            foreach ($quizzes as $quiz) {
                $attempt = $quiz->attempts()->where('user_id', $student->id)->whereIn('status',['graded','pending_essay'])->orderByDesc('total_score')->first();
                $pct = $attempt?->percentage();
                $row[] = $pct;
                if ($pct !== null) $quizScores[] = $pct;
            }
            $row[] = $scores ? round(array_sum($scores)/count($scores), 2) : null;
            $row[] = $quizScores ? round(array_sum($quizScores)/count($quizScores), 2) : null;
            $present = $sessions->filter(fn ($s) => $s->records->firstWhere('user_id', $student->id)?->status === 'hadir')->count();
            $row[] = $sessions->count() ? round($present / $sessions->count() * 100, 2) : null;
            $rows[] = $row;
        }
        return [$headers, $rows];
    }
}
