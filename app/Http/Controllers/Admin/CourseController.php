<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class CourseController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::with('lecturer')->withCount('students')
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('name','like',"%{$request->search}%")->orWhere('code','like',"%{$request->search}%")->orWhere('class_name','like',"%{$request->search}%")))
            ->orderBy('class_name')->paginate(15)->withQueryString();
        return view('admin.courses.index', compact('courses'));
    }
    public function create() { return view('admin.courses.form', ['course' => new Course(['capacity' => 40]), 'dosen' => User::where('role','dosen')->orderBy('name')->get()]); }
    public function store(Request $request)
    {
        Course::create($this->validateCourse($request));
        return redirect()->route('admin.courses.index')->with('success', 'Kelas berhasil ditambahkan.');
    }
    public function edit(Course $course) { return view('admin.courses.form', ['course' => $course, 'dosen' => User::where('role','dosen')->orderBy('name')->get()]); }
    public function update(Request $request, Course $course)
    {
        $course->update($this->validateCourse($request, $course));
        return redirect()->route('admin.courses.index')->with('success', 'Kelas berhasil diperbarui.');
    }
    public function destroy(Course $course)
    {
        $course->delete();
        return redirect()->route('admin.courses.index')->with('success', 'Kelas berhasil dihapus.');
    }
    public function enrollments(Request $request, Course $course)
    {
        $enrolled = $course->students()->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('name','like',"%{$request->search}%")->orWhere('nim','like',"%{$request->search}%")))->paginate(20)->withQueryString();
        $candidates = User::where('role','mahasiswa')->where('is_active', true)
            ->whereNotIn('id', $course->students()->pluck('users.id'))
            ->when($request->candidate_search, fn ($q) => $q->where(fn ($w) => $w->where('name','like',"%{$request->candidate_search}%")->orWhere('nim','like',"%{$request->candidate_search}%")))
            ->orderBy('name')->take(50)->get();
        return view('admin.courses.enrollments', compact('course','enrolled','candidates'));
    }
    public function enroll(Request $request, Course $course)
    {
        $data = $request->validate(['user_id' => ['required', Rule::exists('users','id')->where('role','mahasiswa')]]);
        abort_if($course->students()->count() >= $course->capacity, 422, 'Kapasitas kelas penuh.');
        abort_if($course->students()->where('users.id', $data['user_id'])->exists(), 422, 'Mahasiswa sudah terdaftar di kelas ini.');
        $course->students()->attach($data['user_id']);
        return back()->with('success', 'Mahasiswa berhasil didaftarkan ke kelas.');
    }
    public function unenroll(Course $course, User $user)
    {
        $course->students()->detach($user->id);
        return back()->with('success', 'Mahasiswa dikeluarkan dari kelas.');
    }
    private function validateCourse(Request $request, ?Course $course = null): array
    {
        return $request->validate([
            'code' => ['required','string','max:30', Rule::unique('courses')->ignore($course?->id)],
            'name' => ['required','string','max:255'],
            'class_name' => ['required','string','max:30'],
            'lecturer_id' => ['required', Rule::exists('users','id')->where('role','dosen')],
            'semester' => ['required','integer','min:1','max:14'],
            'academic_year' => ['required','string','max:20'],
            'schedule_day' => ['required','string','max:20'],
            'schedule_time' => ['required','string','max:30'],
            'room' => ['required','string','max:100'],
            'capacity' => ['required','integer','min:1','max:200'],
            'description' => ['nullable','string'],
        ]);
    }
}
