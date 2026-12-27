<?php

namespace App\Models;

use App\Enums\PayBasis;
use Illuminate\Support\Collection;

/**
 * One school-paid teacher's pay, worked out month by month from the
 * salaries set, the periods counted and the payments that stand.
 * Amounts are in hundredths, as Money counts them.
 */
final readonly class StaffPay
{
    /**
     * @param  Collection<int, StaffSalary>  $salaries
     * @param  Collection<int, StaffPayMonth>  $months
     * @param  Collection<int, StaffPayment>  $payments
     */
    public function __construct(
        private Collection $salaries,
        private Collection $months,
        private Collection $payments,
    ) {}

    /**
     * From the member's loaded pay, so a list can load it all at once.
     */
    public static function of(User $member): self
    {
        $member->loadMissing(['salaries', 'payMonths', 'salaryPayments']);

        return new self($member->salaries, $member->payMonths, $member->salaryPayments);
    }

    /**
     * The salary in force in a month: the last one to have started.
     */
    public function salaryIn(string $month): ?StaffSalary
    {
        return $this->salaries
            ->filter(fn (StaffSalary $salary) => $salary->starts_month <= $month)
            ->sortByDesc('starts_month')
            ->first();
    }

    /**
     * The next salary to start after a month, when one is already set.
     */
    public function salaryAfter(string $month): ?StaffSalary
    {
        return $this->salaries
            ->filter(fn (StaffSalary $salary) => $salary->starts_month > $month)
            ->sortBy('starts_month')
            ->first();
    }

    /**
     * What a month comes to. A month paid by the period has nothing due
     * until its periods are counted.
     *
     * @return array{periods: int|null, due: int|null, paid: int, owed: int, state: 'no_salary'|'uncounted'|'unpaid'|'partial'|'paid'}
     */
    public function month(string $month): array
    {
        $salary = $this->salaryIn($month);
        $periods = $salary?->basis === PayBasis::PerPeriod
            ? $this->months->firstWhere('month', $month)?->periods
            : null;
        $due = match ($salary?->basis) {
            null => null,
            PayBasis::Monthly => Money::units($salary->amount),
            PayBasis::PerPeriod => $periods === null ? null : Money::units($salary->amount) * $periods,
        };
        $paid = Money::sum($this->paymentsIn($month)->pluck('amount'));

        return [
            'periods' => $periods,
            'due' => $due,
            'paid' => $paid,
            'owed' => max(0, ($due ?? 0) - $paid),
            'state' => match (true) {
                $salary === null => 'no_salary',
                $due === null => 'uncounted',
                $paid >= $due => 'paid',
                $paid > 0 => 'partial',
                default => 'unpaid',
            },
        ];
    }

    /**
     * The payments that count towards a month, newest first.
     *
     * @return Collection<int, StaffPayment>
     */
    public function paymentsIn(string $month): Collection
    {
        return $this->payments
            ->filter(fn (StaffPayment $payment) => $payment->month === $month && $payment->cancelled_at === null)
            ->sortByDesc(fn (StaffPayment $payment) => [$payment->paid_on->toDateString(), (string) $payment->created_at])
            ->values();
    }

    /**
     * The last month with a payment that stands.
     */
    public function lastPaidMonth(): ?string
    {
        return $this->payments
            ->filter(fn (StaffPayment $payment) => $payment->cancelled_at === null)
            ->max('month');
    }

    /**
     * Every month from the first salary to the one given, newest first.
     *
     * @return list<string>
     */
    public function monthsUntil(string $last): array
    {
        $first = $this->salaries->min('starts_month');

        return is_string($first) ? self::span($first, $last) : [];
    }

    /**
     * The months between two, both included, newest first.
     *
     * @return list<string>
     */
    public static function span(string $first, string $last): array
    {
        $months = [];

        for ($month = $last; $month >= $first; $month = self::shift($month, -1)) {
            $months[] = $month;
        }

        return $months;
    }

    public static function thisMonth(): string
    {
        return today()->format('Y-m');
    }

    public static function shift(string $month, int $by): string
    {
        [$year, $number] = array_map(intval(...), explode('-', $month));
        $count = $year * 12 + $number - 1 + $by;

        return sprintf('%04d-%02d', intdiv($count, 12), $count % 12 + 1);
    }
}
