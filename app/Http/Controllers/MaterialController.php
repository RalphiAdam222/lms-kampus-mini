<?php
namespace App\Http\Controllers;
use App\Models\Course;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class MaterialController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $this->authorize('manage', $course);
        $data = $request->validate([
            'week' => ['required','integer','min:1','max:16'],
            'title' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'type' => ['required','in:link,file'],
            'url' => ['nullable','url','max:500','required_if:type,link'],
            'file' => ['nullable','file','max:10240','mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,png,jpg','required_if:type,file'],
        ]);
        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('materials', 'local');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
        }
        unset($data['file']);
        $course->materials()->create($data);
        return back()->with('success', 'Materi berhasil ditambahkan.');
    }
    public function update(Request $request, Course $course, Material $material)
    {
        $this->authorize('manage', $course);
        abort_unless($material->course_id === $course->id, 404);
        $data = $request->validate([
            'week' => ['required','integer','min:1','max:16'],
            'title' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'type' => ['required','in:link,file'],
            'url' => ['nullable','url','max:500','required_if:type,link'],
            'file' => ['nullable','file','max:10240','mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,png,jpg'],
        ]);
        if ($request->hasFile('file')) {
            if ($material->file_path) Storage::disk('local')->delete($material->file_path);
            $data['file_path'] = $request->file('file')->store('materials', 'local');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
        }
        unset($data['file']);
        $material->update($data);
        return back()->with('success', 'Materi berhasil diperbarui.');
    }
    public function destroy(Course $course, Material $material)
    {
        $this->authorize('manage', $course);
        abort_unless($material->course_id === $course->id, 404);
        if ($material->file_path) Storage::disk('local')->delete($material->file_path);
        $material->delete();
        return back()->with('success', 'Materi berhasil dihapus.');
    }
    public function download(Course $course, Material $material)
    {
        $this->authorize('view', $course);
        abort_unless($material->course_id === $course->id && $material->file_path, 404);
        return Storage::disk('local')->download($material->file_path, $material->file_name);
    }
}
