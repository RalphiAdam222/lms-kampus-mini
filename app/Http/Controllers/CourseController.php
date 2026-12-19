<?php
namespace App\Http\Controllers;
use App\Models\Course;
use Illuminate\Http\Request;
class CourseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $courses = match (true) {
            $user->isAdmin() => Course::with('lecturer')->withCount('students')->orderBy('class_name')->get(),
            $user->isDosen() => $user->teachingCourses()->withCount('students')->orderBy('class_name')->get(),
            default => $user->enrolledCourses()->with('lecturer')->orderBy('class_name')->get(),
        };
        return view('courses.index', compact('courses'));
    }
    public function show(Request $request, Course $course)
    {
        $this->authorize('view', $course);
        $course->load(['lecturer','materials','assignments','announcements.author','quizzes','attendanceSessions.records']);
        $user = $request->user();
        $mySubmissions = $user->isMahasiswa() ? $user->submissions()->whereIn('assignment_id', $course->assignments->pluck('id'))->get()->keyBy('assignment_id') : collect();
        $myAttempts = $user->isMahasiswa() ? $user->quizAttempts()->whereIn('quiz_id', $course->quizzes->pluck('id'))->get()->groupBy('quiz_id') : collect();
        $roster = ($user->isAdmin() || $course->isTaughtBy($user)) ? $course->students()->paginate(20) : collect();
        return view('courses.show', compact('course','mySubmissions','myAttempts','roster'));
    }
}
