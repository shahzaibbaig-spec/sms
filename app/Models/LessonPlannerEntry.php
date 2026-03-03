<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonPlannerEntry extends Model
{
    protected $fillable = [
        'user_id',
        'role_context',
        'plan_type',
        'grade',
        'request_payload',
        'lesson_plan',
        'grounding_chunks',
        'logo_path',
        'presentation_slides',
        'presentation_with_images',
        'quiz_type',
        'quiz_text',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'grounding_chunks' => 'array',
            'presentation_slides' => 'array',
            'presentation_with_images' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

