<?php

namespace App\Actions\Fees;

use App\Models\AuditEvent;
use App\Models\Invoice;
use App\Models\MinistryReceipt;
use App\Models\Money;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class RecordMinistryReceipt
{
    /**
     * Keep a receipt from the ministry's portal until it is checked. It
     * changes nothing on the bill yet.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(School $school, Student $student, Invoice $invoice, ?User $actor, array $data, ?string $scanPath = null): MinistryReceipt
    {
        if ($student->school_id !== $school->id || $invoice->student_id !== $student->id) {
            throw new InvalidArgumentException('The invoice and student must belong to the school.');
        }

        if (! $invoice->hasMinistryFees()) {
            throw ValidationException::withMessages(['invoice_id' => __('Nothing on this bill is paid to the ministry. Mark the fee in the fee structure first.')]);
        }

        $key = MinistryReceipt::keyFor((string) $data['reference']);
        $matricule = MinistryReceipt::keyFor((string) $data['national_matricule']);

        if (MinistryReceipt::withoutGlobalScope('school')->where('reference_key', $key)->exists()) {
            throw $this->alreadyUsed();
        }

        $otherChild = MinistryReceipt::where('school_id', $school->id)
            ->where('national_matricule', $matricule)
            ->where('student_id', '!=', $student->id)
            ->where('status', '!=', MinistryReceipt::REFUSED)
            ->exists();

        if ($otherChild) {
            throw ValidationException::withMessages(['national_matricule' => __('Another student’s receipt already uses this national matricule. Check whose receipt this is.')]);
        }

        try {
            return DB::transaction(function () use ($school, $student, $invoice, $actor, $data, $scanPath, $key, $matricule) {
                $receipt = MinistryReceipt::create([
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'invoice_id' => $invoice->id,
                    'reference' => trim((string) $data['reference']),
                    'reference_key' => $key,
                    'national_matricule' => $matricule,
                    'amount' => Money::decimal(Money::units((string) $data['amount'])),
                    'paid_on' => $data['paid_on'],
                    'scan_path' => $scanPath,
                    'status' => MinistryReceipt::TO_CHECK,
                    'recorded_by' => $actor?->id,
                ]);

                AuditEvent::record($school, $actor, 'ministry_receipt', $receipt->id, 'recorded', $receipt->only(['reference', 'national_matricule', 'amount']));

                return $receipt;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadyUsed();
        }
    }

    private function alreadyUsed(): ValidationException
    {
        return ValidationException::withMessages(['reference' => __('This payment ID has already been recorded. A ministry receipt counts only once.')]);
    }
}
