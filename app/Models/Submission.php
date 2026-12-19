<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Submission extends Model
{
    use HasFactory;
    protected $fillable = ['assignment_id','user_id','content','file_path','file_name','submitted_at','is_late','score','feedback','graded_at'];

    protected function casts(): array { return ['submitted_at'=>'datetime','graded_at'=>'datetime','is_late'=>'boolean','score'=>'float']; }
    public function assignment() { return $this->belongsTo(Assignment::class); }
    public function student() { return $this->belongsTo(User::class, 'user_id'); }
}
