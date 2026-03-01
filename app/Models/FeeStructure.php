<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeStructure extends Model
{
    protected $fillable = [
        'academic_class_id',
        'monthly_fee',
        'misc_fee_default',
    ];

    protected function casts(): array
    {
        return [
            'monthly_fee' => 'decimal:2',
            'misc_fee_default' => 'decimal:2',
        ];
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }
}
