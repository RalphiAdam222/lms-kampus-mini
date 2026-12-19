<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Assignment extends Model
{
    use HasFactory;
    protected $fillable = ['course_id','title','description','deadline','max_score','file_path','file_name'];

    protected function casts(): array { return ['deadline'=>'datetime']; }
    public function course() { return $this->belongsTo(Course::class); }
    public function submissions() { return $this->hasMany(Submission::class); }
}
