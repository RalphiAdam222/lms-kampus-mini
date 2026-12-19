<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class AttendanceSession extends Model
{
    use HasFactory;
    protected $fillable = ['course_id','meeting_number','date','topic'];

    protected function casts(): array { return ['date'=>'date']; }
    public function course() { return $this->belongsTo(Course::class); }
    public function records() { return $this->hasMany(AttendanceRecord::class); }
}
