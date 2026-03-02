<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentDocument>
 */
class StudentDocumentFactory extends Factory
{
    protected $model = StudentDocument::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'type' => fake()->randomElement(['birth_certificate', 'id_copy', 'report_card']),
            'file_path' => 'private/sis/students/'.fake()->numberBetween(1, 999).'/documents/'.now()->format('Y/m').'/'.fake()->uuid().'.pdf',
            'uploaded_by' => User::factory(),
            'verified_by' => null,
            'verified_at' => null,
        ];
    }
}
