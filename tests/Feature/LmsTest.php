<?php
namespace Tests\Feature;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LmsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin; private User $dosen; private User $dosenLain;
    private User $mahasiswa; private User $mahasiswaLuar; private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->dosen = User::factory()->dosen()->create();
        $this->dosenLain = User::factory()->dosen()->create();
        $this->mahasiswa = User::factory()->mahasiswa()->create();
        $this->mahasiswaLuar = User::factory()->mahasiswa()->create();
        $this->course = Course::factory()->create(['lecturer_id' => $this->dosen->id]);
        $this->course->students()->attach($this->mahasiswa->id);
    }

    public function test_login_per_role_redirects_to_dashboard(): void
    {
        foreach ([$this->admin, $this->dosen, $this->mahasiswa] as $user) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route('dashboard'));
            $this->get('/dashboard')->assertOk();
            $this->post('/logout');
        }
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_authorization_boundaries(): void
    {
        // Mahasiswa tidak terdaftar tidak bisa melihat kelas.
        $this->actingAs($this->mahasiswaLuar)->get(route('courses.show', $this->course))->assertForbidden();
        // Dosen lain tidak bisa mengelola kelas dosen ini.
        $this->actingAs($this->dosenLain)->post(route('courses.materials.store', $this->course), [
            'week' => 1, 'title' => 'X', 'type' => 'link', 'url' => 'https://example.com',
        ])->assertForbidden();
        // Mahasiswa tidak bisa membuat tugas / menilai.
        $this->actingAs($this->mahasiswa)->post(route('courses.assignments.store', $this->course), [
            'title' => 'X', 'deadline' => now()->addDay(), 'max_score' => 100,
        ])->assertForbidden();
        // Mahasiswa tidak bisa akses admin.
        $this->actingAs($this->mahasiswa)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('admin.courses.index'))->assertForbidden();
    }

    public function test_admin_crud_user_and_course(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Dosen Baru', 'email' => 'dosenbaru@demo.local', 'password' => 'password123',
            'role' => 'dosen', 'nidn' => '0499999999', 'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['email' => 'dosenbaru@demo.local', 'role' => 'dosen']);

        $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'code' => 'IF999', 'name' => 'Kelas Baru', 'class_name' => 'IF-9Z',
            'lecturer_id' => $this->dosen->id, 'semester' => 5, 'academic_year' => '2026/2027 Ganjil',
            'schedule_day' => 'Senin', 'schedule_time' => '08:00-10:30', 'room' => 'R.1', 'capacity' => 40,
        ])->assertRedirect(route('admin.courses.index'));
        $this->assertDatabaseHas('courses', ['code' => 'IF999']);
    }

    public function test_enrollment_capacity_guard(): void
    {
        $small = Course::factory()->create(['lecturer_id' => $this->dosen->id, 'capacity' => 1]);
        $small->students()->attach($this->mahasiswa->id);
        $this->actingAs($this->admin)->post(route('admin.courses.enroll', $small), ['user_id' => $this->mahasiswaLuar->id])
            ->assertStatus(422);
        $this->assertSame(1, $small->students()->count());

        $this->actingAs($this->admin)->post(route('admin.courses.enroll', $this->course), ['user_id' => $this->mahasiswaLuar->id])
            ->assertRedirect();
        $this->assertTrue($this->course->hasStudent($this->mahasiswaLuar));
        $this->actingAs($this->admin)->delete(route('admin.courses.unenroll', [$this->course, $this->mahasiswaLuar]))->assertRedirect();
        $this->assertFalse($this->course->hasStudent($this->mahasiswaLuar));
    }

    public function test_dosen_creates_material_and_assignment(): void
    {
        $this->actingAs($this->dosen)->post(route('courses.materials.store', $this->course), [
            'week' => 1, 'title' => 'Materi 1', 'type' => 'link', 'url' => 'https://example.com/materi',
        ])->assertRedirect();
        $this->assertDatabaseHas('materials', ['title' => 'Materi 1']);

        $this->actingAs($this->dosen)->post(route('courses.assignments.store', $this->course), [
            'title' => 'Tugas 1', 'description' => 'Kerjakan', 'deadline' => now()->addDays(3)->format('Y-m-d H:i:s'), 'max_score' => 100,
        ])->assertRedirect();
        $this->assertDatabaseHas('assignments', ['title' => 'Tugas 1']);
    }

    public function test_submission_late_flag_resubmit_and_grading(): void
    {
        $assignment = $this->course->assignments()->create([
            'title' => 'Tugas Telat', 'deadline' => now()->subHour(), 'max_score' => 100,
        ]);
        $this->actingAs($this->mahasiswa)->post(route('courses.assignments.submit', [$this->course, $assignment]), [
            'content' => 'Jawaban saya',
        ])->assertRedirect();
        $submission = $assignment->submissions()->first();
        $this->assertTrue($submission->is_late);

        // Kumpul ulang sebelum dinilai.
        $this->actingAs($this->mahasiswa)->post(route('courses.assignments.submit', [$this->course, $assignment]), [
            'content' => 'Jawaban revisi',
        ])->assertRedirect();
        $this->assertSame('Jawaban revisi', $submission->fresh()->content);
        $this->assertSame(1, $assignment->submissions()->count());

        // Dosen menilai; mahasiswa melihat nilai; kumpul ulang ditolak.
        $this->actingAs($this->dosen)->post(route('courses.assignments.grade', [$this->course, $assignment, $submission]), [
            'score' => 85, 'feedback' => 'Bagus',
        ])->assertRedirect();
        $this->actingAs($this->mahasiswa)->get(route('courses.show', $this->course))->assertOk()->assertSee('85');
        $this->actingAs($this->mahasiswa)->post(route('courses.assignments.submit', [$this->course, $assignment]), [
            'content' => 'Coba lagi',
        ])->assertStatus(422);
    }

    public function test_upload_validation_and_authorized_download(): void
    {
        Storage::fake('local');
        // Tipe berkas tidak diizinkan.
        $this->actingAs($this->dosen)->post(route('courses.materials.store', $this->course), [
            'week' => 1, 'title' => 'Materi', 'type' => 'file',
            'file' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors('file');

        $this->actingAs($this->dosen)->post(route('courses.materials.store', $this->course), [
            'week' => 1, 'title' => 'Materi PDF', 'type' => 'file',
            'file' => UploadedFile::fake()->create('materi.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $material = $this->course->materials()->first();
        $this->actingAs($this->mahasiswa)->get(route('courses.materials.download', [$this->course, $material]))->assertOk();
        $this->actingAs($this->mahasiswaLuar)->get(route('courses.materials.download', [$this->course, $material]))->assertForbidden();
    }

    public function test_attendance_marking_and_student_view(): void
    {
        $this->actingAs($this->dosen)->post(route('courses.attendance.store', $this->course), [
            'meeting_number' => 1, 'date' => now()->toDateString(), 'topic' => 'Pembuka',
        ])->assertRedirect();
        $session = $this->course->attendanceSessions()->first();
        $this->actingAs($this->dosen)->post(route('courses.attendance.mark', [$this->course, $session]), [
            'status' => [$this->mahasiswa->id => 'izin'],
        ])->assertRedirect();
        $this->assertDatabaseHas('attendance_records', ['user_id' => $this->mahasiswa->id, 'status' => 'izin']);
        $this->actingAs($this->mahasiswa)->get(route('courses.attendance.my', $this->course))->assertOk()->assertSee('Izin');
    }

    public function test_grade_recap_csv_export(): void
    {
        $assignment = $this->course->assignments()->create(['title' => 'Tugas CSV', 'deadline' => now()->addDay(), 'max_score' => 100]);
        $assignment->submissions()->create([
            'user_id' => $this->mahasiswa->id, 'content' => 'x', 'submitted_at' => now(), 'score' => 90, 'graded_at' => now(),
        ]);
        $response = $this->actingAs($this->dosen)->get(route('courses.grades.export', $this->course));
        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString($this->mahasiswa->nim, $content);
        $this->assertStringContainsString('Tugas CSV', $content);
        $this->actingAs($this->mahasiswa)->get(route('courses.grades.export', $this->course))->assertForbidden();
    }

    public function test_announcements_global_and_course(): void
    {
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), [
            'title' => 'Info Global', 'body' => 'Isi global',
        ])->assertRedirect();
        $this->actingAs($this->dosen)->post(route('courses.announcements.store', $this->course), [
            'title' => 'Info Kelas', 'body' => 'Isi kelas',
        ])->assertRedirect();
        $this->actingAs($this->mahasiswa)->get('/dashboard')->assertOk()->assertSee('Info Global')->assertSee('Info Kelas');
    }
}
