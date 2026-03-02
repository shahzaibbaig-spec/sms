<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();
        $fullName = trim($firstName.' '.$lastName);

        return [
            'admission_number' => strtoupper(fake()->unique()->bothify('ADM-####')),
            'admission_no' => strtoupper(fake()->unique()->bothify('SIS-####')),
            'name' => $fullName,
            'father_name' => fake()->name('male'),
            'phone' => fake()->numerify('03#########'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'guardian_name' => fake()->name(),
            'guardian_phone' => fake()->numerify('03#########'),
            'date_of_birth' => fake()->dateTimeBetween('-16 years', '-7 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['male', 'female']),
            'admission_date' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'nationality' => 'Pakistani',
            'religion' => fake()->randomElement(['Islam', 'Christianity', 'Hinduism']),
            'monthly_fee' => fake()->randomFloat(2, 5000, 15000),
            'fee_due_day' => fake()->numberBetween(1, 20),
            'status' => 'active',
            'is_active' => true,
        ];
    }
}
