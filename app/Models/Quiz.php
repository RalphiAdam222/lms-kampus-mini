<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Quiz extends Model
{
    use HasFactory;
    protected $attributes = ['shuffle_questions' => true, 'shuffle_options' => true];
    protected $fillable = ['course_id','title','description','opens_at','closes_at','duration_minutes','max_attempts','passing_score','shuffle_questions','shuffle_options','show_results','results_released_at','status'];

    protected function casts(): array { return ['opens_at'=>'datetime','closes_at'=>'datetime','results_released_at'=>'datetime','shuffle_questions'=>'boolean','shuffle_options'=>'boolean','passing_score'=>'float']; }
    public function course() { return $this->belongsTo(Course::class); }
    public function questions() { return $this->hasMany(QuizQuestion::class)->orderBy('sort_order'); }
    public function attempts() { return $this->hasMany(QuizAttempt::class); }
    public function isOpen(): bool { return $this->status === 'published' && now()->between($this->opens_at, $this->closes_at); }
    public function totalPoints(): float { return (float) $this->questions()->sum('points'); }
    public function resultsVisible(): bool
    {
        return match ($this->show_results) {
            'immediate' => true,
            'after_close' => now()->greaterThan($this->closes_at),
            'manual' => $this->results_released_at !== null,
            default => false,
        };
    }
}
