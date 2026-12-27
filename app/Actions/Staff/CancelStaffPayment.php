<?php

namespace App\Actions\Staff;

use App\Models\AuditEvent;
use App\Models\School;
use App\Models\StaffPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Take back a salary payment recorded by mistake. The row stays, with
 * who cancelled it and when; it no longer counts towards the month.
 */
class CancelStaffPayment
{
    public function handle(School $school, StaffPayment $payment, ?User $actor): void
    {
        if ($payment->school_id !== $school->id) {
            throw new InvalidArgumentException('The payment must belong to the school.');
        }

        DB::transaction(function () use ($school, $payment, $actor) {
            User::whereKey($payment->staff_id)->lockForUpdate()->first();
            $payment->refresh();

            if ($payment->cancelled_at !== null) {
                return;
            }

            $payment->update(['cancelled_at' => now(), 'cancelled_by' => $actor?->id]);

            AuditEvent::record($school, $actor, 'staff_payment', $payment->id, 'cancelled', [
                'staff' => $payment->staff_id,
                'month' => $payment->month,
                'amount' => $payment->amount,
                'method' => $payment->method->value,
            ]);
        });
    }
}
