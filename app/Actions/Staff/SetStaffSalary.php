<?php

namespace App\Actions\Staff;

use App\Enums\PayBasis;
use App\Models\AuditEvent;
use App\Models\Money;
use App\Models\School;
use App\Models\StaffPay;
use App\Models\StaffSalary;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Agree what a PTA teacher earns from a month on. Setting it again for
 * the same month corrects it; a later month adds to the history.
 */
class SetStaffSalary
{
    /**
     * @param  array{basis: string, amount: string|int|float, starts_month: string}  $data
     */
    public function handle(School $school, User $member, ?User $actor, array $data): StaffSalary
    {
        if ($member->school_id !== $school->id || ! $member->isPtaTeacher()) {
            throw new InvalidArgumentException('Only a school-paid teacher of the school has a salary.');
        }

        return DB::transaction(function () use ($school, $member, $actor, $data) {
            $locked = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $pay = StaffPay::of($locked);
            $paid = $pay->lastPaidMonth();

            // What was already paid must keep the salary it was paid at.
            if ($paid !== null && $paid >= $data['starts_month']) {
                throw ValidationException::withMessages([
                    'starts_month' => __('A payment is already recorded for :month. Start this salary in a later month, or cancel that payment first.', [
                        'month' => Carbon::parse("{$paid}-01")->translatedFormat('F Y'),
                    ]),
                ]);
            }

            $before = $pay->salaryIn($data['starts_month']);
            $beforeTerms = $before?->only(['basis', 'amount', 'starts_month']);
            $salary = StaffSalary::updateOrCreate(
                ['staff_id' => $locked->id, 'starts_month' => $data['starts_month']],
                [
                    'school_id' => $school->id,
                    'basis' => PayBasis::from($data['basis']),
                    'amount' => Money::decimal(Money::units((string) $data['amount'])),
                    'set_by' => $actor?->id,
                ],
            );

            AuditEvent::record($school, $actor, 'staff_salary', $locked->id, 'set', [
                'before' => $beforeTerms,
                'after' => $salary->only(['basis', 'amount', 'starts_month']),
            ]);

            return $salary;
        });
    }
}
