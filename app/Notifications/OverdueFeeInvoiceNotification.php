<?php

namespace App\Notifications;

use App\Models\FeeInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OverdueFeeInvoiceNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected FeeInvoice $feeInvoice
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $studentName = $this->feeInvoice->student?->full_name ?? 'Student';

        return (new MailMessage)
            ->subject('Overdue Fee Invoice Alert')
            ->line("Fee invoice for {$studentName} is overdue.")
            ->line('Please review dues from the Accounts panel.')
            ->action('Open Fees Dashboard', route('accounts.fees.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $student = $this->feeInvoice->student;

        return [
            'invoice_id' => $this->feeInvoice->id,
            'student_id' => $this->feeInvoice->student_id,
            'student_name' => $student?->full_name,
            'admission_number' => $student?->admission_number,
            'due_date' => optional($this->feeInvoice->due_date)->toDateString(),
            'amount' => (float) $this->feeInvoice->amount,
            'message' => 'Fee invoice is overdue and requires follow-up.',
            'panel' => 'accounts',
        ];
    }
}
