<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentEnrollment>
 */
class StudentEnrollmentFactory extends Factory
{
    protected $model = StudentEnrollment::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'class_id' => SchoolClass::factory(),
            'section_id' => static function (array $attributes): ?int {
                $schoolClass = SchoolClass::query()->find($attributes['class_id']);

                return $schoolClass?->section_id ?: Section::factory()->create()->id;
            },
            'roll_no' => strtoupper(fake()->bothify('R-###')),
            'status' => fake()->randomElement(['active', 'promoted', 'left']),
        ];
    }
}
