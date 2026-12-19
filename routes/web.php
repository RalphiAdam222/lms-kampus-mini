<?php
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeRecapController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizAttemptController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuizGradingController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', AdminUserController::class)->except(['show']);
        Route::resource('courses', AdminCourseController::class)->except(['show']);
        Route::get('courses/{course}/enrollments', [AdminCourseController::class, 'enrollments'])->name('courses.enrollments');
        Route::post('courses/{course}/enrollments', [AdminCourseController::class, 'enroll'])->name('courses.enroll');
        Route::delete('courses/{course}/enrollments/{user}', [AdminCourseController::class, 'unenroll'])->name('courses.unenroll');
        Route::post('announcements', [AnnouncementController::class, 'storeGlobal'])->name('announcements.store');
    });

    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    // Kelas
    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');

    Route::prefix('courses/{course}')->name('courses.')->group(function () {
        // Materi
        Route::post('materials', [MaterialController::class, 'store'])->name('materials.store');
        Route::put('materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
        Route::delete('materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');
        Route::get('materials/{material}/download', [MaterialController::class, 'download'])->name('materials.download');
        // Tugas & pengumpulan
        Route::post('assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::put('assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::get('assignments/{assignment}/download', [AssignmentController::class, 'download'])->name('assignments.download');
        Route::post('assignments/{assignment}/submit', [SubmissionController::class, 'store'])->name('assignments.submit');
        Route::get('assignments/{assignment}/submissions', [AssignmentController::class, 'submissions'])->name('assignments.submissions');
        Route::post('assignments/{assignment}/submissions/{submission}/grade', [AssignmentController::class, 'grade'])->name('assignments.grade');
        Route::get('assignments/{assignment}/submissions/{submission}/download', [AssignmentController::class, 'downloadSubmission'])->name('assignments.submission.download');
        // Pengumuman kelas
        Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        // Absensi
        Route::post('attendance', [AttendanceController::class, 'storeSession'])->name('attendance.store');
        Route::post('attendance/{session}/mark', [AttendanceController::class, 'mark'])->name('attendance.mark');
        Route::get('my-attendance', [AttendanceController::class, 'myAttendance'])->name('attendance.my');
        // Rekap nilai
        Route::get('grades', [GradeRecapController::class, 'show'])->name('grades.show');
        Route::get('grades/export', [GradeRecapController::class, 'export'])->name('grades.export');
        // Quiz: setup dosen
        Route::post('quizzes', [QuizController::class, 'store'])->name('quizzes.store');
        Route::get('quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
        Route::put('quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
        Route::delete('quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');
        Route::post('quizzes/{quiz}/release-results', [QuizController::class, 'releaseResults'])->name('quizzes.release');
        Route::post('quizzes/{quiz}/questions', [QuizController::class, 'storeQuestion'])->name('quizzes.questions.store');
        Route::put('quizzes/{quiz}/questions/{question}', [QuizController::class, 'updateQuestion'])->name('quizzes.questions.update');
        Route::delete('quizzes/{quiz}/questions/{question}', [QuizController::class, 'destroyQuestion'])->name('quizzes.questions.destroy');
        Route::post('quizzes/{quiz}/questions/{question}/move', [QuizController::class, 'moveQuestion'])->name('quizzes.questions.move');
        // Quiz: pengerjaan mahasiswa
        Route::post('quizzes/{quiz}/start', [QuizAttemptController::class, 'start'])->name('quizzes.start');
        Route::get('quizzes/{quiz}/attempts/{attempt}', [QuizAttemptController::class, 'show'])->name('quizzes.attempts.show');
        Route::post('quizzes/{quiz}/attempts/{attempt}/autosave', [QuizAttemptController::class, 'autosave'])->name('quizzes.attempts.autosave');
        Route::post('quizzes/{quiz}/attempts/{attempt}/submit', [QuizAttemptController::class, 'submit'])->name('quizzes.attempts.submit');
        Route::get('quizzes/{quiz}/attempts/{attempt}/result', [QuizAttemptController::class, 'result'])->name('quizzes.attempts.result');
        // Quiz: penilaian & rekap dosen
        Route::get('quizzes/{quiz}/attempts', [QuizGradingController::class, 'attempts'])->name('quizzes.attempts.index');
        Route::post('quizzes/{quiz}/attempts/{attempt}/grade-essay', [QuizGradingController::class, 'gradeEssay'])->name('quizzes.attempts.grade-essay');
        Route::get('quizzes/{quiz}/export', [QuizGradingController::class, 'exportCsv'])->name('quizzes.export');
    });
});

require __DIR__.'/auth.php';
