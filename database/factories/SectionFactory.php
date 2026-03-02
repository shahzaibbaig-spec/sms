<?php

namespace Database\Factories;

use App\Models\AcademicClass;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        return [
            'academic_class_id' => AcademicClass::factory(),
            'name' => fake()->randomElement(['A', 'B', 'C']),
        ];
    }
}
