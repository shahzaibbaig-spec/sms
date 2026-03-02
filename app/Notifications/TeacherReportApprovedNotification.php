<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherReportApprovedNotification extends Notification
{
    use Queueable;

    /**
     * @param array<string, mixed> $payload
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
        $channels = ['database'];

        if ($this->shouldSendMail($notifiable)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = (string) ($this->payload['report_title'] ?? 'Teacher report');
        $teacher = (string) ($this->payload['teacher_name'] ?? 'Teacher');
        $student = (string) ($this->payload['student_name'] ?? 'Student');
        $comments = trim((string) ($this->payload['principal_comments'] ?? ''));
        $actionUrl = (string) ($this->payload['action_url'] ?? url('/'));

        $message = (new MailMessage)
            ->subject('Teacher Report Approved')
            ->greeting('Teacher report approved')
            ->line("Title: {$title}")
            ->line("Teacher: {$teacher}")
            ->line("Student: {$student}");

        if ($comments !== '') {
            $message->line("Principal comments: {$comments}");
        }

        return $message->action('View Student Attendance', $actionUrl);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            ...$this->payload,
            'type' => 'teacher_report_approved',
            'message' => 'A teacher report for your child was approved by principal.',
        ];
    }

    private function shouldSendMail(object $notifiable): bool
    {
        return (bool) config('mail.teacher_reports_via_mail', false)
            && ! empty($notifiable->email);
    }
}

