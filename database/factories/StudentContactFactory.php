<?php

namespace Database\Factories;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentContact>
 */
class StudentContactFactory extends Factory
{
    protected $model = StudentContact::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'guardian_id' => Guardian::factory(),
            'contact_type' => fake()->randomElement(['guardian', 'emergency']),
            'name' => fake()->name(),
            'relationship' => fake()->randomElement(['father', 'mother', 'uncle', 'guardian']),
            'phone' => fake()->numerify('03#########'),
            'email' => fake()->safeEmail(),
            'is_primary' => false,
        ];
    }
}
