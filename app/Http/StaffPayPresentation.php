<?php

namespace App\Http;

use App\Enums\PaymentMethod;
use App\Models\Money;
use App\Models\StaffPay;
use App\Models\StaffPayment;
use App\Models\StaffSalary;
use App\Models\TeachingLog;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * PTA teachers' pay as the pages show it. Only pages behind the
 * `pay-staff` ability may use it: nothing here goes to anyone else.
 */
class StaffPayPresentation
{
    /** @var list<PaymentMethod> */
    public const array METHODS = [PaymentMethod::Cash, PaymentMethod::MobileMoney, PaymentMethod::BankTransfer];

    /**
     * Months a salary can start in: the last twelve, and three to come.
     *
     * @return list<string>
     */
    public static function startMonths(): array
    {
        $now = StaffPay::thisMonth();

        return StaffPay::span(StaffPay::shift($now, -11), StaffPay::shift($now, 3));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function methods(): array
    {
        return array_map(fn (PaymentMethod $method) => [
            'value' => $method->value,
            'label' => $method->label(),
        ], self::METHODS);
    }

    /**
     * What the salary form and the payment form need, on every page that
     * opens them.
     *
     * @return array{thisMonth: string, startMonths: list<string>, today: string, methods: list<array{value: string, label: string}>}
     */
    public static function forms(): array
    {
        return [
            'thisMonth' => StaffPay::thisMonth(),
            'startMonths' => self::startMonths(),
            'today' => today()->toDateString(),
            'methods' => self::methods(),
        ];
    }

    /**
     * @return array{basis: string, amount: float, starts_month: string}|null
     */
    public static function salary(?StaffSalary $salary): ?array
    {
        return $salary ? [
            'basis' => $salary->basis->value,
            'amount' => Money::number(Money::units($salary->amount)),
            'starts_month' => $salary->starts_month,
        ] : null;
    }

    /**
     * A teacher's salary now, the one already set to follow it, and the
     * last month paid, before which it can no longer change.
     *
     * @return array{current: array{basis: string, amount: float, starts_month: string}|null, next: array{basis: string, amount: float, starts_month: string}|null, last_paid_month: string|null}
     */
    public static function terms(StaffPay $pay): array
    {
        return [
            'current' => self::salary($pay->salaryIn(StaffPay::thisMonth())),
            'next' => self::salary($pay->salaryAfter(StaffPay::thisMonth())),
            'last_paid_month' => $pay->lastPaidMonth(),
        ];
    }

    /**
     * One month of one teacher's pay.
     *
     * @return array<string, mixed>
     */
    public static function month(StaffPay $pay, string $month, int $logged): array
    {
        $sums = $pay->month($month);

        return [
            'month' => $month,
            'salary' => self::salary($pay->salaryIn($month)),
            'periods' => $sums['periods'],
            'logged' => $logged,
            'due' => $sums['due'] === null ? null : Money::number($sums['due']),
            'paid' => Money::number($sums['paid']),
            'owed' => Money::number($sums['owed']),
            'state' => $sums['state'],
            'payments' => $pay->paymentsIn($month)->map(fn (StaffPayment $payment) => [
                'id' => $payment->id,
                'amount' => Money::number(Money::units($payment->amount)),
                'method' => $payment->method->label(),
                'reference' => $payment->reference,
                'paid_on' => $payment->paid_on->toDateString(),
                'by' => $payment->recorder?->full_name,
            ])->all(),
        ];
    }

    /**
     * Lessons each teacher submitted a teaching log for, month by month:
     * a guide when counting periods, not the count itself.
     *
     * @param  list<string>  $staffIds
     * @return array<string, array<string, int>> staff id => month => lessons
     */
    public static function logged(array $staffIds, string $from, string $until): array
    {
        $counts = [];

        TeachingLog::whereIn('staff_id', $staffIds)
            ->whereNotNull('submitted_at')
            ->whereDate('date', '>=', "{$from}-01")
            ->whereDate('date', '<=', Carbon::parse("{$until}-01")->endOfMonth()->toDateString())
            ->get(['staff_id', 'date'])
            ->each(function (TeachingLog $log) use (&$counts): void {
                $month = $log->date->format('Y-m');
                $counts[(string) $log->staff_id][$month] = ($counts[(string) $log->staff_id][$month] ?? 0) + 1;
            });

        return $counts;
    }

    /**
     * Who the teacher is, in what a bursar may see: no contact details.
     *
     * @return array{id: string, name: string, initials: string, photo_url: string|null, role_label: string, subjects: list<string>, is_pta: bool}
     */
    public static function teacher(User $member): array
    {
        return [
            'id' => $member->id,
            'name' => $member->full_name,
            'initials' => $member->initials,
            'photo_url' => StaffPresentation::photoUrl($member),
            'role_label' => $member->role->label(),
            'subjects' => array_values($member->subjects->map(fn ($subject) => (string) $subject->name)->all()),
            'is_pta' => $member->isPtaTeacher(),
        ];
    }
}
