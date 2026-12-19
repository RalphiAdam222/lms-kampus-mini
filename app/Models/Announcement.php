<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Announcement extends Model
{
    use HasFactory;
    protected $fillable = ['course_id','author_id','title','body'];

    public function course() { return $this->belongsTo(Course::class); }
    public function author() { return $this->belongsTo(User::class, 'author_id'); }
}
