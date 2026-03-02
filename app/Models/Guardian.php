<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'guardian_code',
        'first_name',
        'last_name',
        'cnic',
        'phone',
        'email',
        'occupation',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians')
            ->withPivot(['relationship_type', 'is_primary'])
            ->withTimestamps();
    }

    public function studentLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(StudentContact::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim((string) $this->first_name.' '.(string) $this->last_name);
    }
}
