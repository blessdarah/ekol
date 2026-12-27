<?php

namespace App\Http\Requests\Timetable;

use App\Enums\UserRole;
use App\Http\Requests\SchoolRequest;
use App\Models\ClassSubject;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;

/**
 * A timetable request that carries a date, which has to fall inside
 * the term the timetable is built for.
 */
abstract class TermRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-structure');
    }

    /**
     * Date rules that keep a day inside the current term. Empty when
     * no term is active; the controller refuses the request then.
     *
     * @return list<string>
     */
    protected function insideTerm(): array
    {
        $term = $this->schoolContext()->term();

        return $term
            ? ['after_or_equal:'.$term->starts_on->toDateString(), 'before_or_equal:'.$term->ends_on->toDateString()]
            : [];
    }

    /**
     * Someone of this school who can stand in front of a class: a
     * teaching role, or anyone already given a subject to teach.
     */
    protected function teacher(): Exists
    {
        return Rule::exists('users', 'id')
            ->where('school_id', $this->school()->id)
            ->whereNull('deleted_at')
            ->where(fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereIn('role', array_column(UserRole::teaching(), 'value'))
                ->orWhereIn('id', ClassSubject::where('school_id', $this->school()->id)->whereNotNull('staff_id')->select('staff_id')->toBase())));
    }

    protected function schoolDay(): In
    {
        return Rule::in(array_values(array_filter(range(0, 6), fn (int $day) => ($this->school()->school_days & (1 << $day)) !== 0)));
    }

    protected function teachingPeriod(): Exists
    {
        return Rule::exists('periods', 'id')->where('school_id', $this->school()->id)->where('is_break', false);
    }
}
