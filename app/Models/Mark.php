<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mark extends Model
{
    protected $fillable = [
        'exam_id',
        'student_id',
        'school_class_id',
        'academic_class_id',
        'section_id',
        'subject_id',
        'teacher_id',
        'term',
        'exam_name',
        'marks_obtained',
        'obtained_marks',
        'total_marks',
        'remarks',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'marks_obtained' => 'decimal:2',
            'obtained_marks' => 'decimal:2',
            'total_marks' => 'decimal:2',
            'is_locked' => 'boolean',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(MarkAuditLog::class);
    }
}
