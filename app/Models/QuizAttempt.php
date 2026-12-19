<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class QuizAttempt extends Model
{
    use HasFactory;
    protected $fillable = ['quiz_id','user_id','attempt_number','started_at','expires_at','submitted_at','status','auto_score','manual_score','total_score','max_score','passed','question_order'];

    protected function casts(): array { return ['started_at'=>'datetime','expires_at'=>'datetime','submitted_at'=>'datetime','question_order'=>'array','passed'=>'boolean','auto_score'=>'float','manual_score'=>'float','total_score'=>'float','max_score'=>'float']; }
    public function quiz() { return $this->belongsTo(Quiz::class); }
    public function student() { return $this->belongsTo(User::class, 'user_id'); }
    public function answers() { return $this->hasMany(QuizAnswer::class); }
    public function isExpired(): bool { return $this->status === 'in_progress' && now()->greaterThan($this->expires_at); }
    public function percentage(): ?float { return $this->max_score > 0 && $this->total_score !== null ? round($this->total_score / $this->max_score * 100, 2) : null; }
}
