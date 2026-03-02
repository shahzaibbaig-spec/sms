<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentMedicalProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentMedicalProfile>
 */
class StudentMedicalProfileFactory extends Factory
{
    protected $model = StudentMedicalProfile::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'blood_group' => fake()->randomElement(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-']),
            'allergies' => fake()->boolean(35) ? 'Peanuts' : null,
            'conditions' => fake()->boolean(25) ? 'Asthma' : null,
            'medications' => fake()->boolean(30) ? 'Inhaler as needed' : null,
            'doctor_name' => fake()->name(),
            'doctor_contact' => fake()->numerify('03#########'),
            'notes' => fake()->sentence(),
        ];
    }
}
