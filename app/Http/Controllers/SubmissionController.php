<?php
namespace App\Http\Controllers;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class SubmissionController extends Controller
{
    public function store(Request $request, Course $course, Assignment $assignment)
    {
        abort_unless($request->user()->isMahasiswa() && $course->hasStudent($request->user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        $existing = $assignment->submissions()->where('user_id', $request->user()->id)->first();
        abort_if($existing && $existing->score !== null, 422, 'Tugas sudah dinilai dan tidak dapat dikumpulkan ulang.');
        $data = $request->validate([
            'content' => ['nullable','string','max:10000'],
            'file' => ['nullable','file','max:10240','mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,png,jpg'],
        ]);
        abort_if(empty($data['content']) && ! $request->hasFile('file'), 422, 'Isi teks jawaban atau unggah berkas.');
        $values = [
            'content' => $data['content'] ?? null,
            'submitted_at' => now(),
            'is_late' => now()->greaterThan($assignment->deadline),
        ];
        if ($request->hasFile('file')) {
            if ($existing?->file_path) Storage::disk('local')->delete($existing->file_path);
            $values['file_path'] = $request->file('file')->store('submissions', 'local');
            $values['file_name'] = $request->file('file')->getClientOriginalName();
        }
        $assignment->submissions()->updateOrCreate(['user_id' => $request->user()->id], $values);
        return back()->with('success', $values['is_late'] ? 'Tugas terkumpul (terlambat).' : 'Tugas berhasil dikumpulkan.');
    }
}
