<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Course extends Model
{
    use HasFactory;
    protected $fillable = ['code','name','class_name','lecturer_id','semester','academic_year','schedule_day','schedule_time','room','capacity','description'];

    public function lecturer() { return $this->belongsTo(User::class, 'lecturer_id'); }
    public function students() { return $this->belongsToMany(User::class, 'enrollments')->withTimestamps()->orderBy('name'); }
    public function materials() { return $this->hasMany(Material::class)->orderBy('week'); }
    public function assignments() { return $this->hasMany(Assignment::class)->orderBy('deadline'); }
    public function announcements() { return $this->hasMany(Announcement::class)->latest(); }
    public function attendanceSessions() { return $this->hasMany(AttendanceSession::class)->orderBy('meeting_number'); }
    public function quizzes() { return $this->hasMany(Quiz::class)->latest(); }
    public function isTaughtBy(User $user): bool { return $this->lecturer_id === $user->id; }
    public function hasStudent(User $user): bool { return $this->students()->where('users.id', $user->id)->exists(); }
}
