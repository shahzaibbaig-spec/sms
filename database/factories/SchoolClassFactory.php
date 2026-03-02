<?php

namespace Database\Factories;

use App\Models\AcademicClass;
use App\Models\SchoolClass;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    protected $model = SchoolClass::class;

    public function definition(): array
    {
        return [
            'academic_class_id' => AcademicClass::factory(),
            'section_id' => static function (array $attributes): int {
                return Section::factory()->create([
                    'academic_class_id' => $attributes['academic_class_id'],
                ])->id;
            },
            'name' => 'Grade '.fake()->unique()->numberBetween(1, 12),
            'section' => fake()->randomElement(['A', 'B', 'C']),
            'class_teacher_id' => null,
        ];
    }
}
