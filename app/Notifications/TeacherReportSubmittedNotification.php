<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherReportSubmittedNotification extends Notification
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
        $student = (string) ($this->payload['student_name'] ?? 'N/A');
        $reportType = ucfirst((string) ($this->payload['report_type'] ?? 'general'));
        $actionUrl = (string) ($this->payload['action_url'] ?? url('/'));

        return (new MailMessage)
            ->subject('New Teacher Report Submitted')
            ->greeting('New report submitted')
            ->line("Type: {$reportType}")
            ->line("Title: {$title}")
            ->line("Teacher: {$teacher}")
            ->line("Student: {$student}")
            ->action('Open Teacher Reports', $actionUrl);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            ...$this->payload,
            'type' => 'teacher_report_submitted',
            'message' => 'A teacher report has been submitted and needs review.',
        ];
    }

    private function shouldSendMail(object $notifiable): bool
    {
        return (bool) config('mail.teacher_reports_via_mail', false)
            && ! empty($notifiable->email);
    }
}

