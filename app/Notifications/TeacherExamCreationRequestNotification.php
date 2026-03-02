<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TeacherExamCreationRequestNotification extends Notification
{
    use Queueable;

    /**
     * @param array{
     *   teacher_id:int,
     *   teacher_name:string,
     *   school_class_id:int,
     *   class_name:string,
     *   requested_exam_name:string,
     *   reason:?string,
     *   requested_at:string
     * } $payload
     */
    public function __construct(
        protected array $payload
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            ...$this->payload,
            'type' => 'teacher_exam_creation_request',
            'message' => 'Teacher requested creation of a new exam type.',
            'panel' => 'principal',
            'action_url' => route('principal.exams.index'),
        ];
    }
}

