<?php

namespace App\Actions\Fees;

use App\Enums\PaymentMethod;
use App\Models\AuditEvent;
use App\Models\Invoice;
use App\Models\MinistryReceipt;
use App\Models\Money;
use App\Models\School;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckMinistryReceipt
{
    /**
     * The bursar found the payment on the portal: put it on the bill, up
     * to what the ministry is still owed. Anything above that is kept
     * apart as extra, never moved to the school's own fees.
     */
    public function confirm(School $school, MinistryReceipt $receipt, ?User $actor): MinistryReceipt
    {
        return $this->settle($receipt, function (MinistryReceipt $fresh) use ($school, $actor): void {
            $invoice = Invoice::lockForLedger($fresh->invoice_id);
            $amount = Money::units($fresh->amount);
            $counted = min($amount, $invoice->ledgerMinor()['ministry']['balance']);
            $extra = $amount - $counted;
            $payment = $counted > 0
                ? $invoice->recordPayment(Money::decimal($counted), PaymentMethod::MinistryPortal, $actor, null, $fresh->reference, $fresh->paid_on)
                : null;

            $fresh->update([
                'status' => MinistryReceipt::CONFIRMED,
                'payment_id' => $payment?->id,
                'extra_amount' => $extra > 0 ? Money::decimal($extra) : null,
                'checked_by' => $actor?->id,
                'checked_at' => now(),
            ]);

            AuditEvent::record($school, $actor, 'ministry_receipt', $fresh->id, 'confirmed', [
                'reference' => $fresh->reference,
                'receipt' => $payment?->receipt_no,
                'counted' => Money::decimal($counted),
                'extra' => Money::decimal($extra),
            ]);
        });
    }

    /**
     * The payment is not on the portal, or not as written. The payment
     * ID is freed, so a corrected receipt can be recorded.
     */
    public function refuse(School $school, MinistryReceipt $receipt, ?User $actor, string $reason): MinistryReceipt
    {
        return $this->settle($receipt, function (MinistryReceipt $fresh) use ($school, $actor, $reason): void {
            $fresh->update([
                'status' => MinistryReceipt::REFUSED,
                'reference_key' => null,
                'refusal_reason' => trim($reason),
                'checked_by' => $actor?->id,
                'checked_at' => now(),
            ]);

            AuditEvent::record($school, $actor, 'ministry_receipt', $fresh->id, 'refused', ['reference' => $fresh->reference, 'reason' => trim($reason)]);
        });
    }

    /**
     * Decide a receipt once, however many people press the button.
     *
     * @param  Closure(MinistryReceipt): void  $decide
     */
    private function settle(MinistryReceipt $receipt, Closure $decide): MinistryReceipt
    {
        return DB::transaction(function () use ($receipt, $decide): MinistryReceipt {
            $fresh = MinistryReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== MinistryReceipt::TO_CHECK) {
                throw ValidationException::withMessages(['receipt' => __('This receipt has already been checked.')]);
            }

            $decide($fresh);

            return $fresh;
        });
    }
}
