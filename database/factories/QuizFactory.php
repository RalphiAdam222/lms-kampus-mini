<?php
namespace Database\Factories;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<\App\Models\Quiz> */
class QuizFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => \App\Models\Course::factory(),
            'title' => 'Quiz '.fake()->word(),
            'description' => 'Kerjakan dengan jujur.',
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDays(7),
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'passing_score' => 60,
            'show_results' => 'immediate',
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'status' => 'published',
        ];
    }
}
