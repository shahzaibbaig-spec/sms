<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        $yearStart = fake()->numberBetween((int) now()->format('Y') - 3, (int) now()->format('Y') + 1);
        $startDate = now()->setDate($yearStart, 4, 1)->startOfDay();
        $endDate = (clone $startDate)->addYear()->subDay();

        return [
            'name' => $yearStart.'-'.($yearStart + 1),
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'is_current' => false,
            'status' => 'active',
        ];
    }
}
