<?php
namespace App\Http\Controllers;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $data = ['user' => $user];
        if ($user->isAdmin()) {
            $data += [
                'totalDosen' => User::where('role','dosen')->count(),
                'totalMahasiswa' => User::where('role','mahasiswa')->count(),
                'totalKelas' => Course::count(),
                'courses' => Course::with('lecturer')->withCount('students')->latest()->get(),
                'recentSubmissions' => Submission::with(['student','assignment.course'])->latest('submitted_at')->take(5)->get(),
                'recentAttempts' => QuizAttempt::with(['student','quiz.course'])->latest()->take(5)->get(),
            ];
        } elseif ($user->isDosen()) {
            $courseIds = $user->teachingCourses()->pluck('id');
            $data += [
                'courses' => $user->teachingCourses()->withCount('students')->get(),
                'ungraded' => Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))->whereNull('score')->count(),
                'pendingEssay' => QuizAttempt::whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))->where('status','pending_essay')->count(),
                'upcoming' => Assignment::whereIn('course_id', $courseIds)->where('deadline','>=',now())->orderBy('deadline')->take(5)->get(),
                'upcomingQuizzes' => Quiz::whereIn('course_id', $courseIds)->where('closes_at','>=',now())->orderBy('closes_at')->take(5)->get(),
            ];
        } else {
            $courseIds = $user->enrolledCourses()->pluck('courses.id');
            $data += [
                'courses' => $user->enrolledCourses()->with('lecturer')->get(),
                'upcoming' => Assignment::whereIn('course_id', $courseIds)->where('deadline','>=',now())->with('course')->orderBy('deadline')->take(5)->get(),
                'availableQuizzes' => Quiz::whereIn('course_id', $courseIds)->where('status','published')->where('closes_at','>=',now())->with('course')->orderBy('closes_at')->take(5)->get(),
                'recentGrades' => $user->submissions()->whereNotNull('score')->with('assignment.course')->latest('graded_at')->take(5)->get(),
            ];
        }
        $data['announcements'] = Announcement::where(function ($q) use ($user) {
                $q->whereNull('course_id');
                if ($user->isMahasiswa()) $q->orWhereIn('course_id', $user->enrolledCourses()->pluck('courses.id'));
                if ($user->isDosen()) $q->orWhereIn('course_id', $user->teachingCourses()->pluck('id'));
                if ($user->isAdmin()) $q->orWhereNotNull('course_id');
            })->with(['author','course'])->latest()->take(5)->get();
        return view('dashboard', $data);
    }
}
