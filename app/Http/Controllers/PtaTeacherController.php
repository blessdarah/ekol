<?php

namespace App\Http\Controllers;

use App\Actions\Staff\SetStaffSalary;
use App\Enums\PayBasis;
use App\Http\Requests\Staff\SetSalaryRequest;
use App\Http\StaffPayPresentation;
use App\Models\Money;
use App\Models\StaffPay;
use App\Models\StaffPayment;
use App\Models\StaffSalary;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Teachers the school pays itself: what each earns, and what was paid
 * month by month.
 */
class PtaTeacherController extends Controller
{
    public function index(Request $request): Response
    {
        $school = $this->schoolContext->school();
        $months = $this->months();
        $asked = (string) $request->query('month', '');
        $month = in_array($asked, $months, true) ? $asked : StaffPay::thisMonth();

        // Someone the government pays now still counts in a month the
        // school paid them, or that month's total would change.
        $members = User::where('school_id', $school->id)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $pta) => $pta->ptaTeachers())
                ->orWhereHas('salaryPayments', fn (Builder $payments) => $payments->standing()->where('month', $month)))
            ->with(['subjects:id,name', 'salaries', 'payMonths', 'salaryPayments.recorder:id,full_name'])
            ->orderByRaw('COALESCE(family_name, full_name)')
            ->orderBy('full_name')
            ->get();
        $logged = StaffPayPresentation::logged(array_values($members->modelKeys()), $month, $month);

        $sums = $members->map(fn (User $member) => StaffPay::of($member)->month($month));
        $fixed = $members
            ->map(fn (User $member) => StaffPay::of($member)->salaryIn($month))
            ->filter(fn (?StaffSalary $salary) => $salary?->basis === PayBasis::Monthly);

        return Inertia::render('staff/pta-teachers', [
            'currency' => $school->currency,
            'month' => $month,
            'months' => $months,
            'forms' => StaffPayPresentation::forms(),
            'totals' => [
                'fixed' => Money::number(Money::sum($fixed->map(fn (?StaffSalary $salary) => $salary?->amount))),
                'fixed_count' => $fixed->count(),
                'due' => Money::number((int) $sums->sum('due')),
                'paid' => Money::number((int) $sums->sum('paid')),
                'owed' => Money::number((int) $sums->sum('owed')),
                'uncounted' => $sums->where('state', 'uncounted')->count(),
                'no_salary' => $sums->where('state', 'no_salary')->count(),
            ],
            'teachers' => $members->map(fn (User $member) => [
                ...StaffPayPresentation::teacher($member),
                'terms' => StaffPayPresentation::terms(StaffPay::of($member)),
                'pay' => StaffPayPresentation::month(StaffPay::of($member), $month, $logged[$member->id][$month] ?? 0),
            ])->values(),
        ]);
    }

    /**
     * One teacher's salary, its history, and every month since it began.
     */
    public function show(string $staff): Response
    {
        $school = $this->schoolContext->school();
        $member = User::where('school_id', $school->id)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $pta) => $pta->ptaTeachers())
                ->orWhereHas('salaryPayments', fn (Builder $payments) => $payments->standing()))
            ->with(['subjects:id,name', 'salaries.setter:id,full_name', 'payMonths', 'salaryPayments.recorder:id,full_name'])
            ->whereKey($staff)
            ->firstOrFail();
        $pay = StaffPay::of($member);
        $months = $pay->monthsUntil(StaffPay::thisMonth());

        // Once the school stops paying, only the months it paid remain.
        if (! $member->isPtaTeacher()) {
            $months = array_values(array_filter($months, fn (string $month) => $pay->paymentsIn($month)->isNotEmpty()));
        }

        $logged = $months === [] ? [] : StaffPayPresentation::logged([$member->id], $months[count($months) - 1], $months[0]);

        return Inertia::render('staff/pta-teacher', [
            'currency' => $school->currency,
            'forms' => StaffPayPresentation::forms(),
            'teacher' => [
                ...StaffPayPresentation::teacher($member),
                'terms' => StaffPayPresentation::terms($pay),
            ],
            'salaries' => $member->salaries->sortByDesc('starts_month')->values()->map(fn (StaffSalary $salary) => [
                ...(StaffPayPresentation::salary($salary) ?? []),
                'by' => $salary->setter?->full_name,
                'on' => $salary->updated_at?->toDateString(),
            ]),
            'months' => array_map(
                fn (string $month) => StaffPayPresentation::month($pay, $month, $logged[$member->id][$month] ?? 0),
                $months,
            ),
        ]);
    }

    public function setSalary(SetSalaryRequest $request, SetStaffSalary $setSalary, string $staff): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $member = User::where('school_id', $school->id)->ptaTeachers()->whereKey($staff)->firstOrFail();

        /** @var array{basis: string, amount: string, starts_month: string} $data */
        $data = $request->validated();
        $setSalary->handle($school, $member, $request->user(), $data);

        $this->notify('Salary saved.');

        return back();
    }

    /**
     * Months the page can show: from the first salary set or payment
     * made in the school, up to this one.
     *
     * @return list<string>
     */
    protected function months(): array
    {
        $now = StaffPay::thisMonth();
        $first = min(array_filter([
            $now,
            StaffSalary::min('starts_month'),
            StaffPayment::min('month'),
        ], is_string(...)));

        return StaffPay::span($first, $now);
    }
}
