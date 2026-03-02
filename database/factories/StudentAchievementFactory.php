<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentAchievement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentAchievement>
 */
class StudentAchievementFactory extends Factory
{
    protected $model = StudentAchievement::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'title' => fake()->randomElement(['Top Scorer', 'Best Attendance', 'Science Fair Winner']),
            'category' => fake()->randomElement(['academic', 'sports', 'behavior']),
            'date' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'description' => fake()->sentence(),
            'awarded_by' => fake()->company(),
        ];
    }
}
