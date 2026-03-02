<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentNote>
 */
class StudentNoteFactory extends Factory
{
    protected $model = StudentNote::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'note' => fake()->paragraph(),
            'visibility_scope' => fake()->randomElement(['all_staff', 'teachers_only', 'principal_only']),
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }
}
