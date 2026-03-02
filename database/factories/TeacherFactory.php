<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state([
                'role' => UserRole::Teacher->value,
                'is_super_user' => false,
            ]),
            'employee_id' => strtoupper(fake()->unique()->bothify('T-####')),
            'name' => fake()->name(),
            'cnic' => fake()->numerify('#####-#######-#'),
            'designation' => fake()->randomElement(['Class Teacher', 'Subject Teacher']),
            'phone' => fake()->numerify('03#########'),
            'base_salary' => fake()->randomFloat(2, 30000, 90000),
            'salary_profile_id' => null,
            'joined_on' => fake()->dateTimeBetween('-10 years', '-1 years')->format('Y-m-d'),
            'joining_date' => fake()->dateTimeBetween('-10 years', '-1 years')->format('Y-m-d'),
            'is_active' => true,
        ];
    }
}
