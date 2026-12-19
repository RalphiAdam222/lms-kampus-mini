<?php
namespace Database\Factories;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<\App\Models\Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('IF###'),
            'name' => fake()->words(2, true),
            'class_name' => 'IF-3A',
            'lecturer_id' => \App\Models\User::factory()->dosen(),
            'semester' => 5,
            'academic_year' => '2026/2027 Ganjil',
            'schedule_day' => 'Senin',
            'schedule_time' => '08:00-10:30',
            'room' => 'R.301',
            'capacity' => 40,
        ];
    }
}
