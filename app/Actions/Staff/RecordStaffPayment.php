<?php

namespace App\Actions\Staff;

use App\Enums\PayBasis;
use App\Models\AuditEvent;
use App\Models\Money;
use App\Models\School;
use App\Models\StaffPay;
use App\Models\StaffPayment;
use App\Models\StaffPayMonth;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Record money given to a PTA teacher for one month. A teacher paid by
 * the period has the month's periods counted in the same step.
 */
class RecordStaffPayment
{
    /**
     * @param  array{month: string, amount: string|int|float, method: string, date: string, reference?: string|null, periods?: int|string|null}  $data
     */
    public function handle(School $school, User $member, ?User $actor, array $data): StaffPayment
    {
        if ($member->school_id !== $school->id || ! $member->isPtaTeacher()) {
            throw new InvalidArgumentException('Only a school-paid teacher of the school is paid here.');
        }

        return DB::transaction(function () use ($school, $member, $actor, $data) {
            $locked = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $salary = StaffPay::of($locked)->salaryIn($data['month']);

            if ($salary === null) {
                throw ValidationException::withMessages(['month' => __('No salary is set for this month yet.')]);
            }

            if ($salary->basis === PayBasis::PerPeriod) {
                if (! isset($data['periods'])) {
                    throw ValidationException::withMessages(['periods' => __('Enter the periods taught this month.')]);
                }

                StaffPayMonth::updateOrCreate(
                    ['staff_id' => $locked->id, 'month' => $data['month']],
                    ['school_id' => $school->id, 'periods' => (int) $data['periods']],
                );
                $locked->unsetRelation('payMonths');
            }

            $month = StaffPay::of($locked)->month($data['month']);

            if ($month['paid'] > $month['due']) {
                throw ValidationException::withMessages(['periods' => __('More than this is already paid for the month.')]);
            }

            if (Money::units((string) $data['amount']) > $month['owed']) {
                throw ValidationException::withMessages([
                    'amount' => $month['owed'] > 0
                        ? __('That is more than the :amount still owed.', ['amount' => number_format(Money::number($month['owed']), 2)])
                        : __('This month is already paid in full.'),
                ]);
            }

            $payment = StaffPayment::create([
                'school_id' => $school->id,
                'staff_id' => $locked->id,
                'month' => $data['month'],
                'amount' => Money::decimal(Money::units((string) $data['amount'])),
                'method' => $data['method'],
                'reference' => isset($data['reference']) ? trim($data['reference']) : null,
                'paid_on' => $data['date'],
                'recorded_by' => $actor?->id,
            ]);

            AuditEvent::record($school, $actor, 'staff_payment', $payment->id, 'recorded', [
                'staff' => $locked->id,
                'month' => $payment->month,
                'periods' => $month['periods'],
                'amount' => $payment->amount,
                'method' => $payment->method->value,
            ]);

            return $payment;
        });
    }
}
