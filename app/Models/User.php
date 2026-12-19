<?php
namespace App\Models;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
#[Fillable(['name','email','password','role','nim','nidn','is_active'])]
#[Hidden(['password','remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    protected function casts(): array
    {
        return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean'];
    }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isDosen(): bool { return $this->role === 'dosen'; }
    public function isMahasiswa(): bool { return $this->role === 'mahasiswa'; }
    public function teachingCourses() { return $this->hasMany(Course::class, 'lecturer_id'); }
    public function enrolledCourses() { return $this->belongsToMany(Course::class, 'enrollments')->withTimestamps(); }
    public function submissions() { return $this->hasMany(Submission::class); }
    public function quizAttempts() { return $this->hasMany(QuizAttempt::class); }
}
