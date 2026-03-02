<?php

namespace Database\Factories;

use App\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    public function definition(): array
    {
        return [
            'guardian_code' => strtoupper(fake()->unique()->bothify('GDN-####')),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'cnic' => fake()->numerify('#####-#######-#'),
            'phone' => fake()->numerify('03#########'),
            'email' => fake()->safeEmail(),
            'occupation' => fake()->jobTitle(),
            'is_active' => true,
        ];
    }
}
