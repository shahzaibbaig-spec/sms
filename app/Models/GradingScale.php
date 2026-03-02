<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradingScale extends Model
{
    protected $fillable = [
        'name',
        'min_percentage',
        'max_percentage',
        'grade',
        'gpa',
    ];

    protected function casts(): array
    {
        return [
            'min_percentage' => 'decimal:2',
            'max_percentage' => 'decimal:2',
            'gpa' => 'decimal:2',
        ];
    }
}

