<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentDisciplineIncident;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentDisciplineIncident>
 */
class StudentDisciplineIncidentFactory extends Factory
{
    protected $model = StudentDisciplineIncident::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'type' => fake()->randomElement(['Misconduct', 'Late Arrival', 'Uniform Violation']),
            'severity' => fake()->randomElement(['low', 'medium', 'high']),
            'date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'description' => fake()->sentence(),
            'action_taken' => null,
            'created_by' => User::factory(),
            'approved_by' => null,
            'approved_at' => null,
        ];
    }
}
