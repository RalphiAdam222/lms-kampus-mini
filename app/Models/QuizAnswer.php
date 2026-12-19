<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class QuizAnswer extends Model
{
    use HasFactory;
    protected $fillable = ['quiz_attempt_id','quiz_question_id','answer','score','is_correct','feedback','graded_at'];

    protected function casts(): array { return ['answer'=>'array','graded_at'=>'datetime','is_correct'=>'boolean','score'=>'float']; }
    public function attempt() { return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id'); }
    public function question() { return $this->belongsTo(QuizQuestion::class, 'quiz_question_id'); }
}
