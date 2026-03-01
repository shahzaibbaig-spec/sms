<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryProfile extends Model
{
    protected $fillable = [
        'name',
        'basic',
        'allowances_json',
        'deductions_json',
    ];

    protected function casts(): array
    {
        return [
            'basic' => 'decimal:2',
            'allowances_json' => 'array',
            'deductions_json' => 'array',
        ];
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }
}
