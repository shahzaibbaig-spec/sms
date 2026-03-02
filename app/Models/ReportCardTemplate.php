<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportCardTemplate extends Model
{
    protected $fillable = [
        'name',
        'description',
        'grading_scale_type',
        'show_attendance',
        'show_teacher_remarks',
        'show_principal_signature',
        'layout_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'show_attendance' => 'boolean',
            'show_teacher_remarks' => 'boolean',
            'show_principal_signature' => 'boolean',
            'layout_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }
}

