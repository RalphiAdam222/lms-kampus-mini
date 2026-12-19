<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class AttendanceRecord extends Model
{
    use HasFactory;
    protected $fillable = ['attendance_session_id','user_id','status'];

    public function session() { return $this->belongsTo(AttendanceSession::class, 'attendance_session_id'); }
    public function student() { return $this->belongsTo(User::class, 'user_id'); }
}
