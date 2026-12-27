<?php

namespace App\Http;

use App\Models\MinistryReceipt;
use App\Models\Money;

class MinistryReceiptPresentation
{
    /**
     * A ministry receipt as the bursar reads it.
     *
     * @return array<string, mixed>
     */
    public static function row(MinistryReceipt $receipt): array
    {
        return [
            'id' => $receipt->id,
            'reference' => $receipt->reference,
            'national_matricule' => $receipt->national_matricule,
            'amount' => Money::number(Money::units($receipt->amount)),
            'paid_on' => $receipt->paid_on->toDateString(),
            'status' => $receipt->status,
            'reason' => $receipt->refusal_reason,
            'extra' => $receipt->extra_amount !== null ? Money::number(Money::units($receipt->extra_amount)) : null,
            'has_scan' => $receipt->scan_path !== null,
            'recorded_by' => $receipt->recorder?->full_name,
            'checked_by' => $receipt->checker?->full_name,
            'receipt' => $receipt->payment ? ['id' => $receipt->payment->id, 'no' => $receipt->payment->receipt_no] : null,
        ];
    }
}
