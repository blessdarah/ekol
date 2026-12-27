<?php

namespace App\Http\Requests\Setup;

use App\Http\Requests\SchoolRequest;
use App\Http\SchoolSetupYear;
use App\Models\AcademicYear;
use App\Models\Term;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTermsRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-setup');
    }

    /**
     * The year whose terms are being saved.
     */
    public function year(): ?AcademicYear
    {
        return SchoolSetupYear::selected($this, $this->school());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'terms' => ['required', 'array', 'min:1'],
            'terms.*.id' => [
                'nullable', 'uuid', 'distinct',
                Rule::exists('terms', 'id')->where('school_id', $this->school()->id)->where('academic_year_id', $this->year()?->id),
            ],
            'terms.*.label' => ['required', 'string', 'max:255'],
            'terms.*.sequence' => ['required', 'integer', 'min:1', 'distinct'],
            'terms.*.starts_on' => ['required', 'date'],
            'terms.*.ends_on' => ['required', 'date', 'after_or_equal:terms.*.starts_on'],
            'terms.*.week_count' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'terms.*.id.exists' => __('That term is not in this academic year.'),
            'terms.*.sequence.distinct' => __('Two terms cannot have the same number.'),
        ];
    }

    /**
     * The terms of a year, saved now or already there, have a number each
     * and follow one another without sharing a day.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $year = $this->year();

            if ($validator->errors()->any() || ! $year) {
                return;
            }

            $saved = Term::where('academic_year_id', $year->id)->get()->keyBy('id');
            $terms = $this->posted($saved);
            $posted = $terms->pluck('id')->filter()->all();

            foreach ($saved->except($posted) as $term) {
                $terms->push([
                    'id' => $term->id,
                    'label' => $term->label,
                    'sequence' => $term->sequence,
                    'starts_on' => $term->starts_on->toDateString(),
                    'ends_on' => $term->ends_on->toDateString(),
                    'moved' => false,
                ]);
            }

            if ($terms->duplicates('sequence')->isNotEmpty()) {
                $validator->errors()->add('terms', __('Two terms cannot have the same number.'));

                return;
            }

            foreach ($terms->sortBy('starts_on')->values()->sliding(2) as $pair) {
                [$first, $second] = $pair->values()->all();

                if (($first['moved'] || $second['moved']) && $second['starts_on'] <= $first['ends_on']) {
                    $validator->errors()->add('terms', __(':label starts before :other ends. Terms cannot overlap.', [
                        'label' => $second['label'],
                        'other' => $first['label'],
                    ]));

                    return;
                }
            }
        }];
    }

    /**
     * The terms as sent. Dates left as they were are marked, so a term
     * locked by its marks never stands in the way of renaming another.
     *
     * @param  Collection<array-key, Term>  $saved
     * @return Collection<int, array{id: string|null, label: string, sequence: int, starts_on: string, ends_on: string, moved: bool}>
     */
    protected function posted(Collection $saved): Collection
    {
        return collect($this->array('terms'))->values()->map(function (array $row) use ($saved) {
            $before = $saved->firstWhere('id', $row['id'] ?? null);
            $starts = Carbon::parse($row['starts_on'])->toDateString();
            $ends = Carbon::parse($row['ends_on'])->toDateString();

            return [
                'id' => $before?->id,
                'label' => (string) $row['label'],
                'sequence' => (int) $row['sequence'],
                'starts_on' => $starts,
                'ends_on' => $ends,
                'moved' => $before?->starts_on->toDateString() !== $starts || $before->ends_on->toDateString() !== $ends,
            ];
        });
    }
}
