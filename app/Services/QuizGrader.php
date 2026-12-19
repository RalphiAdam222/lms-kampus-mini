<?php
namespace App\Services;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
/**
 * Penilaian otomatis soal objektif.
 * Aturan nilai parsial:
 * - Pilihan ganda kompleks: max(0, (benar dipilih - salah dipilih) / total jawaban benar) x poin.
 * - Menjodohkan: proporsi pasangan yang benar x poin.
 * - Mengurutkan: proporsi posisi item yang tepat x poin.
 * - Isian singkat: tidak peka huruf besar/kecil dan spasi berlebih.
 * - Numerik: benar bila selisih <= toleransi.
 * - Essay: menunggu penilaian manual dosen (pending).
 */
class QuizGrader
{
    /** @return array{score: float|null, is_correct: bool|null, pending: bool} */
    public function gradeAnswer(QuizQuestion $question, mixed $answer): array
    {
        $points = (float) $question->points;
        $config = $question->config ?? [];
        switch ($question->type) {
            case 'multiple_choice':
                $correct = $question->options->firstWhere('is_correct', true);
                $ok = $correct && (int) $answer === $correct->id;
                return ['score' => $ok ? $points : 0.0, 'is_correct' => (bool) $ok, 'pending' => false];
            case 'multiple_response':
                $correctIds = $question->options->where('is_correct', true)->pluck('id')->all();
                $selected = array_map('intval', (array) $answer);
                if (count($correctIds) === 0) return ['score' => 0.0, 'is_correct' => false, 'pending' => false];
                $hit = count(array_intersect($selected, $correctIds));
                $miss = count(array_diff($selected, $correctIds));
                $ratio = max(0, ($hit - $miss) / count($correctIds));
                return ['score' => round($ratio * $points, 2), 'is_correct' => $ratio >= 1, 'pending' => false];
            case 'true_false':
                $ok = filter_var($answer, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === (bool) ($config['correct'] ?? false);
                return ['score' => $ok ? $points : 0.0, 'is_correct' => $ok, 'pending' => false];
            case 'short_answer':
                $norm = fn ($s) => preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $s)));
                $accepted = array_map($norm, $config['accepted'] ?? []);
                $ok = in_array($norm($answer), $accepted, true);
                return ['score' => $ok ? $points : 0.0, 'is_correct' => $ok, 'pending' => false];
            case 'numeric':
                $ok = is_numeric($answer) && abs((float) $answer - (float) ($config['answer'] ?? 0)) <= (float) ($config['tolerance'] ?? 0);
                return ['score' => $ok ? $points : 0.0, 'is_correct' => $ok, 'pending' => false];
            case 'matching':
                $pairs = $config['pairs'] ?? [];
                if (count($pairs) === 0) return ['score' => 0.0, 'is_correct' => false, 'pending' => false];
                $correct = 0;
                foreach ($pairs as $i => $pair) {
                    if ((string) (($answer[$i] ?? $answer[(string) $i] ?? '')) === (string) $pair['right']) $correct++;
                }
                $ratio = $correct / count($pairs);
                return ['score' => round($ratio * $points, 2), 'is_correct' => $ratio >= 1, 'pending' => false];
            case 'ordering':
                $items = $config['items'] ?? [];
                if (count($items) === 0) return ['score' => 0.0, 'is_correct' => false, 'pending' => false];
                $correct = 0;
                foreach ($items as $i => $item) {
                    if ((string) (($answer[$i] ?? '')) === (string) $item) $correct++;
                }
                $ratio = $correct / count($items);
                return ['score' => round($ratio * $points, 2), 'is_correct' => $ratio >= 1, 'pending' => false];
            case 'essay':
                return ['score' => null, 'is_correct' => null, 'pending' => true];
            default:
                return ['score' => 0.0, 'is_correct' => false, 'pending' => false];
        }
    }

    /** Nilai semua jawaban objektif pada attempt dan perbarui total/status. */
    public function gradeAttempt(QuizAttempt $attempt): QuizAttempt
    {
        $attempt->loadMissing(['quiz.questions.options', 'answers']);
        $auto = 0.0; $manual = 0.0; $pending = false;
        foreach ($attempt->quiz->questions as $question) {
            $answer = $attempt->answers->firstWhere('quiz_question_id', $question->id);
            if (! $answer) {
                $answer = QuizAnswer::create(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $question->id]);
            }
            if ($question->type === 'essay') {
                if ($answer->graded_at && $answer->score !== null) {
                    $manual += (float) $answer->score;
                } else {
                    $pending = true;
                }
                continue;
            }
            $result = $this->gradeAnswer($question, $answer->answer['value'] ?? null);
            $answer->update(['score' => $result['score'], 'is_correct' => $result['is_correct'], 'graded_at' => now()]);
            $auto += (float) $result['score'];
        }
        $max = $attempt->quiz->totalPoints();
        $total = $auto + $manual;
        $attempt->update([
            'auto_score' => round($auto, 2),
            'manual_score' => round($manual, 2),
            'total_score' => round($total, 2),
            'max_score' => $max,
            'status' => $pending ? 'pending_essay' : 'graded',
            'passed' => $pending ? null : ($max > 0 && ($total / $max * 100) >= $attempt->quiz->passing_score),
        ]);
        return $attempt->fresh();
    }
}
