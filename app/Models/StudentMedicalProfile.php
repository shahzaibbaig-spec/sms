<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMedicalProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'blood_group',
        'allergies',
        'conditions',
        'medications',
        'doctor_name',
        'doctor_contact',
        'notes',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
