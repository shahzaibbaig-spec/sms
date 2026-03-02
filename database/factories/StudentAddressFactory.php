<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentAddress>
 */
class StudentAddressFactory extends Factory
{
    protected $model = StudentAddress::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'address_type' => fake()->randomElement(['current', 'permanent']),
            'line_1' => fake()->streetAddress(),
            'line_2' => fake()->boolean(40) ? fake()->secondaryAddress() : null,
            'city' => fake()->city(),
            'state' => fake()->state(),
            'postal_code' => fake()->postcode(),
            'country' => fake()->country(),
            'is_primary' => false,
        ];
    }
}
