<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\FeeInvoice;
use App\Models\User;
use App\Notifications\OverdueFeeInvoiceNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class OverdueFeeProcessor
{
    /**
     * @return Collection<int, FeeInvoice>
     */
    public function process(?CarbonImmutable $asOf = null): Collection
    {
        $today = ($asOf ?? CarbonImmutable::now())->startOfDay();

        $becameOverdue = FeeInvoice::query()
            ->with('student')
            ->whereDate('due_date', '<', $today->toDateString())
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->get();

        if ($becameOverdue->isEmpty()) {
            return collect();
        }

        $accountsUsers = User::query()
            ->where(function ($query): void {
                $query->where('role', UserRole::Accounts->value)
                    ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', UserRole::Accounts->value));
            })
            ->get();

        foreach ($becameOverdue as $invoice) {
            $invoice->update([
                'status' => 'overdue',
                'payment_status' => 'overdue',
            ]);

            foreach ($accountsUsers as $accountsUser) {
                $accountsUser->notify(new OverdueFeeInvoiceNotification($invoice));
            }
        }

        return $becameOverdue;
    }
}
