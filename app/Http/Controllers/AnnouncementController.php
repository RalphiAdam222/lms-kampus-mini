<?php
namespace App\Http\Controllers;
use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\Request;
class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $announcements = Announcement::with(['author','course'])->latest()->paginate(15);
        return view('announcements.index', compact('announcements'));
    }
    public function storeGlobal(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['title' => ['required','string','max:255'], 'body' => ['required','string']]);
        Announcement::create($data + ['author_id' => $request->user()->id, 'course_id' => null]);
        return back()->with('success', 'Pengumuman global diterbitkan.');
    }
    public function store(Request $request, Course $course)
    {
        $this->authorize('manage', $course);
        $data = $request->validate(['title' => ['required','string','max:255'], 'body' => ['required','string']]);
        $course->announcements()->create($data + ['author_id' => $request->user()->id]);
        return back()->with('success', 'Pengumuman kelas diterbitkan.');
    }
    public function destroy(Request $request, Announcement $announcement)
    {
        abort_unless($request->user()->isAdmin() || $announcement->author_id === $request->user()->id, 403);
        $announcement->delete();
        return back()->with('success', 'Pengumuman dihapus.');
    }
}
