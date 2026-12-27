<?php

namespace App\Http\Requests\Series;

use App\Actions\ChangeStudentSeries;
use App\Http\Requests\SchoolRequest;
use App\Models\Student;
use App\Models\StudentSeries;
use App\Models\Term;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChangeSeriesRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-students');
    }

    /**
     * Series are registered per term, so one must be active.
     */
    public function term(): Term
    {
        return $this->schoolContext()->term() ?? throw ValidationException::withMessages([
            'series_id' => __('Series are registered for a term. Make a term active in School Setup first.'),
        ]);
    }

    /**
     * The registration being changed, that of the student in the URL.
     */
    public function registration(): StudentSeries
    {
        $student = Student::where('school_id', $this->school()->id)->where('id', $this->route('student'))->firstOrFail();

        return StudentSeries::where('student_id', $student->id)
            ->where('term_id', $this->term()->id)
            ->with(['series.subjects:id', 'electives:id'])
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $registration = $this->registration();

        return [
            'series_id' => [
                'required',
                Rule::exists('series', 'id')
                    ->where('school_id', $this->school()->id)
                    ->where('level_id', $registration->series?->level_id),
                Rule::notIn([$registration->series_id]),
            ],
            'reason' => ['required', Rule::in(ChangeStudentSeries::REASONS)],
            'note' => ['nullable', 'string', 'max:255'],
            'parent_agreed' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_agreed.accepted' => __('A parent or guardian must agree before the series changes.'),
            'series_id.not_in' => __('The student is already in that series.'),
        ];
    }
}
