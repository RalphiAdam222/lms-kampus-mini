<?php
namespace App\Http\Controllers;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class AssignmentController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $this->authorize('manage', $course);
        $data = $this->validateAssignment($request);
        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('assignments', 'local');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
        }
        unset($data['file']);
        $course->assignments()->create($data);
        return back()->with('success', 'Tugas berhasil dibuat.');
    }
    public function update(Request $request, Course $course, Assignment $assignment)
    {
        $this->authorize('manage', $course);
        abort_unless($assignment->course_id === $course->id, 404);
        $data = $this->validateAssignment($request);
        if ($request->hasFile('file')) {
            if ($assignment->file_path) Storage::disk('local')->delete($assignment->file_path);
            $data['file_path'] = $request->file('file')->store('assignments', 'local');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
        }
        unset($data['file']);
        $assignment->update($data);
        return back()->with('success', 'Tugas berhasil diperbarui.');
    }
    public function destroy(Course $course, Assignment $assignment)
    {
        $this->authorize('manage', $course);
        abort_unless($assignment->course_id === $course->id, 404);
        $assignment->delete();
        return back()->with('success', 'Tugas berhasil dihapus.');
    }
    public function download(Course $course, Assignment $assignment)
    {
        $this->authorize('view', $course);
        abort_unless($assignment->course_id === $course->id && $assignment->file_path, 404);
        return Storage::disk('local')->download($assignment->file_path, $assignment->file_name);
    }
    public function submissions(Request $request, Course $course, Assignment $assignment)
    {
        $this->authorize('manage', $course);
        abort_unless($assignment->course_id === $course->id, 404);
        $submissions = $assignment->submissions()->with('student')
            ->when($request->search, fn ($q) => $q->whereHas('student', fn ($w) => $w->where('name','like',"%{$request->search}%")->orWhere('nim','like',"%{$request->search}%")))
            ->paginate(20)->withQueryString();
        $submittedIds = $assignment->submissions()->pluck('user_id');
        $missing = $course->students()->whereNotIn('users.id', $submittedIds)->get();
        return view('assignments.submissions', compact('course','assignment','submissions','missing'));
    }
    public function grade(Request $request, Course $course, Assignment $assignment, Submission $submission)
    {
        $this->authorize('manage', $course);
        abort_unless($assignment->course_id === $course->id && $submission->assignment_id === $assignment->id, 404);
        $data = $request->validate([
            'score' => ['required','numeric','min:0','max:'.$assignment->max_score],
            'feedback' => ['nullable','string','max:2000'],
        ]);
        $submission->update($data + ['graded_at' => now()]);
        return back()->with('success', 'Nilai dan umpan balik tersimpan.');
    }
    public function downloadSubmission(Course $course, Assignment $assignment, Submission $submission)
    {
        $this->authorize('manage', $course);
        abort_unless($assignment->course_id === $course->id && $submission->assignment_id === $assignment->id && $submission->file_path, 404);
        return Storage::disk('local')->download($submission->file_path, $submission->file_name);
    }
    private function validateAssignment(Request $request): array
    {
        return $request->validate([
            'title' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'deadline' => ['required','date'],
            'max_score' => ['required','integer','min:1','max:1000'],
            'file' => ['nullable','file','max:10240','mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,png,jpg'],
        ]);
    }
}
