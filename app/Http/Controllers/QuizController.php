<?php
namespace App\Http\Controllers;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class QuizController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $this->authorize('manage', $course);
        $quiz = $course->quizzes()->create($this->validateQuiz($request));
        return redirect()->route('courses.quizzes.edit', [$course, $quiz])->with('success', 'Quiz dibuat. Tambahkan soal di bawah.');
    }
    public function edit(Course $course, Quiz $quiz)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id, 404);
        $quiz->load('questions.options');
        return view('quizzes.edit', compact('course','quiz'));
    }
    public function update(Request $request, Course $course, Quiz $quiz)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id, 404);
        $quiz->update($this->validateQuiz($request));
        return back()->with('success', 'Pengaturan quiz diperbarui.');
    }
    public function destroy(Course $course, Quiz $quiz)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id, 404);
        $quiz->delete();
        return redirect()->route('courses.show', $course)->with('success', 'Quiz dihapus.');
    }
    public function releaseResults(Course $course, Quiz $quiz)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id, 404);
        $quiz->update(['results_released_at' => now()]);
        return back()->with('success', 'Hasil quiz dirilis ke mahasiswa.');
    }

    // ---- Question builder ----
    public function storeQuestion(Request $request, Course $course, Quiz $quiz)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id, 404);
        [$data, $options] = $this->validateQuestion($request);
        $data['sort_order'] = ($quiz->questions()->max('sort_order') ?? 0) + 1;
        $question = $quiz->questions()->create($data);
        foreach ($options as $i => $opt) {
            $question->options()->create(['text' => $opt['text'], 'is_correct' => $opt['is_correct'], 'sort_order' => $i + 1]);
        }
        return back()->with('success', 'Soal ditambahkan.');
    }
    public function updateQuestion(Request $request, Course $course, Quiz $quiz, QuizQuestion $question)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id && $question->quiz_id === $quiz->id, 404);
        [$data, $options] = $this->validateQuestion($request);
        $question->update($data);
        $question->options()->delete();
        foreach ($options as $i => $opt) {
            $question->options()->create(['text' => $opt['text'], 'is_correct' => $opt['is_correct'], 'sort_order' => $i + 1]);
        }
        return back()->with('success', 'Soal diperbarui.');
    }
    public function destroyQuestion(Course $course, Quiz $quiz, QuizQuestion $question)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id && $question->quiz_id === $quiz->id, 404);
        $question->delete();
        return back()->with('success', 'Soal dihapus.');
    }
    public function moveQuestion(Request $request, Course $course, Quiz $quiz, QuizQuestion $question)
    {
        $this->authorize('manage', $course);
        abort_unless($quiz->course_id === $course->id && $question->quiz_id === $quiz->id, 404);
        $direction = $request->validate(['direction' => ['required','in:up,down']])['direction'];
        $other = $quiz->questions()
            ->where('sort_order', $direction === 'up' ? '<' : '>', $question->sort_order)
            ->orderBy('sort_order', $direction === 'up' ? 'desc' : 'asc')->first();
        if ($other) {
            [$a, $b] = [$question->sort_order, $other->sort_order];
            $question->update(['sort_order' => $b]);
            $other->update(['sort_order' => $a]);
        }
        return back()->with('success', 'Urutan soal diubah.');
    }

    private function validateQuiz(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'opens_at' => ['required','date'],
            'closes_at' => ['required','date','after:opens_at'],
            'duration_minutes' => ['required','integer','min:1','max:600'],
            'max_attempts' => ['required','integer','min:1','max:10'],
            'passing_score' => ['required','numeric','min:0','max:100'],
            'show_results' => ['required', Rule::in(['immediate','after_close','manual'])],
            'status' => ['required', Rule::in(['draft','published'])],
        ]);
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['shuffle_options'] = $request->boolean('shuffle_options');
        return $data;
    }

    /** @return array{0: array, 1: array<int, array{text:string,is_correct:bool}>} */
    private function validateQuestion(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(QuizQuestion::TYPES))],
            'question' => ['required','string'],
            'points' => ['required','numeric','min:0.5','max:1000'],
            'explanation' => ['nullable','string'],
        ]);
        $type = $data['type'];
        $config = null; $options = [];
        $fail = fn (string $msg) => throw ValidationException::withMessages(['question' => $msg]);

        if (in_array($type, ['multiple_choice','multiple_response'], true)) {
            $texts = array_values(array_filter(array_map(fn ($t) => trim((string) $t), (array) $request->input('options', [])), fn ($t) => $t !== ''));
            $correct = array_map('intval', (array) $request->input('correct_options', []));
            if (count($texts) < 2) $fail('Pilihan ganda memerlukan minimal 2 opsi.');
            if (count($correct) < 1) $fail('Tandai minimal satu jawaban benar.');
            if ($type === 'multiple_choice' && count($correct) !== 1) $fail('Pilihan ganda tunggal harus tepat satu jawaban benar.');
            foreach ($texts as $i => $text) {
                $options[] = ['text' => $text, 'is_correct' => in_array($i, $correct, true)];
            }
        } elseif ($type === 'true_false') {
            $config = ['correct' => filter_var($request->input('correct_boolean'), FILTER_VALIDATE_BOOLEAN)];
        } elseif ($type === 'short_answer') {
            $accepted = array_values(array_filter(array_map(fn ($t) => trim((string) $t), preg_split('/\r\n|\r|\n/', (string) $request->input('accepted_answers', '')))));
            if (count($accepted) < 1) $fail('Isian singkat memerlukan minimal satu jawaban yang diterima.');
            $config = ['accepted' => $accepted];
        } elseif ($type === 'numeric') {
            $request->validate(['numeric_answer' => ['required','numeric'], 'tolerance' => ['required','numeric','min:0']]);
            $config = ['answer' => (float) $request->input('numeric_answer'), 'tolerance' => (float) $request->input('tolerance')];
        } elseif ($type === 'matching') {
            $left = (array) $request->input('match_left', []);
            $right = (array) $request->input('match_right', []);
            $pairs = [];
            foreach ($left as $i => $l) {
                if (trim((string) $l) !== '' && trim((string) ($right[$i] ?? '')) !== '') {
                    $pairs[] = ['left' => trim((string) $l), 'right' => trim((string) $right[$i])];
                }
            }
            if (count($pairs) < 2) $fail('Menjodohkan memerlukan minimal 2 pasangan lengkap.');
            $config = ['pairs' => $pairs];
        } elseif ($type === 'ordering') {
            $items = array_values(array_filter(array_map(fn ($t) => trim((string) $t), (array) $request->input('order_items', [])), fn ($t) => $t !== ''));
            if (count($items) < 2) $fail('Mengurutkan memerlukan minimal 2 item.');
            $config = ['items' => $items];
        }
        $data['config'] = $config;
        return [$data, $options];
    }
}
