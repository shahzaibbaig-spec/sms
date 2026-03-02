<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentActivity>
 */
class StudentActivityFactory extends Factory
{
    protected $model = StudentActivity::class;

    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-2 years', '-1 month');
        $endDate = fake()->boolean(60) ? fake()->dateTimeBetween($startDate, 'now') : null;

        return [
            'student_id' => Student::factory(),
            'activity_type' => fake()->randomElement(['sport', 'club', 'arts']),
            'name' => fake()->randomElement(['Cricket Club', 'Debate Society', 'Science Club', 'Football Team']),
            'role' => fake()->randomElement(['member', 'captain', 'vice-captain']),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate?->format('Y-m-d'),
        ];
    }
}
