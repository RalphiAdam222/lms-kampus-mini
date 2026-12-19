<?php
namespace App\Http\Controllers;
use App\Models\AttendanceSession;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class AttendanceController extends Controller
{
    public function storeSession(Request $request, Course $course)
    {
        $this->authorize('manage', $course);
        $data = $request->validate([
            'meeting_number' => ['required','integer','min:1','max:16', Rule::unique('attendance_sessions')->where('course_id', $course->id)],
            'date' => ['required','date'],
            'topic' => ['nullable','string','max:255'],
        ]);
        $course->attendanceSessions()->create($data);
        return back()->with('success', 'Pertemuan absensi dibuat.');
    }
    public function mark(Request $request, Course $course, AttendanceSession $session)
    {
        $this->authorize('manage', $course);
        abort_unless($session->course_id === $course->id, 404);
        $data = $request->validate(['status' => ['required','array'], 'status.*' => ['required','in:hadir,izin,sakit,alpa']]);
        foreach ($data['status'] as $userId => $status) {
            if ($course->students()->where('users.id', $userId)->exists()) {
                $session->records()->updateOrCreate(['user_id' => $userId], ['status' => $status]);
            }
        }
        return back()->with('success', 'Absensi tersimpan.');
    }
    public function myAttendance(Request $request, Course $course)
    {
        $this->authorize('view', $course);
        $records = $course->attendanceSessions()->with(['records' => fn ($q) => $q->where('user_id', $request->user()->id)])->get();
        return view('attendance.my', compact('course','records'));
    }
}
