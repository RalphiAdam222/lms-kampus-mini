<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class QuizQuestion extends Model
{
    use HasFactory;
    protected $fillable = ['quiz_id','type','question','points','explanation','config','sort_order'];

    public const TYPES = [
        'multiple_choice' => 'Pilihan Ganda',
        'multiple_response' => 'Pilihan Ganda Kompleks',
        'true_false' => 'Benar / Salah',
        'short_answer' => 'Isian Singkat',
        'numeric' => 'Numerik',
        'matching' => 'Menjodohkan',
        'ordering' => 'Mengurutkan',
        'essay' => 'Essay',
    ];
    protected function casts(): array { return ['config'=>'array','points'=>'float']; }
    public function quiz() { return $this->belongsTo(Quiz::class); }
    public function options() { return $this->hasMany(QuizOption::class)->orderBy('sort_order'); }
    public function typeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
}
