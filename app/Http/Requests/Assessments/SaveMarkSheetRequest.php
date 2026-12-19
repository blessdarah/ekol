<?php

namespace App\Http\Requests\Assessments;

use App\Actions\Assessments\SaveMarkSheet;
use App\Http\Requests\SchoolRequest;
use App\Models\AssessmentSubject;
use Illuminate\Validation\Rule;

/**
 * Marks typed into one sheet: a score between 0 and the sheet's
 * maximum, or an absence, for students still in its class.
 */
class SaveMarkSheetRequest extends SchoolRequest
{
    private ?AssessmentSubject $markSheet = null;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('enterMarks', $this->markSheet());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sheet = $this->markSheet();
        $max = (float) $sheet->max_score;

        return [
            'marks' => ['present', 'array'],
            'marks.*.student_id' => ['required', 'distinct', Rule::in(app(SaveMarkSheet::class)->eligibleStudentIds($sheet))],
            'marks.*.score' => ['nullable', 'numeric', 'min:0', "max:{$max}"],
            'marks.*.absent' => ['required', 'boolean'],
            'marks.*.remark' => ['nullable', 'string', 'max:200'],
            'submit' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'marks.*.score.max' => __('A mark can\'t be above :max.', ['max' => (float) $this->markSheet()->max_score]),
            'marks.*.score.min' => __('A mark can\'t be below 0.'),
            'marks.*.score.numeric' => __('Enter the mark as a number.'),
        ];
    }

    /**
     * @return array{marks: list<array{student_id: string, score: float|null, absent: bool, remark: string|null}>, submit: bool}
     */
    public function markSheetData(): array
    {
        $marks = [];

        foreach (array_keys($this->array('marks')) as $key) {
            $prefix = "marks.{$key}";
            $marks[] = [
                'student_id' => $this->string("{$prefix}.student_id")->toString(),
                'score' => $this->input("{$prefix}.score") === null ? null : $this->float("{$prefix}.score"),
                'absent' => $this->boolean("{$prefix}.absent"),
                'remark' => $this->input("{$prefix}.remark") === null ? null : $this->string("{$prefix}.remark")->toString(),
            ];
        }

        return ['marks' => $marks, 'submit' => $this->boolean('submit')];
    }

    /**
     * The school's sheet named in the route, with its assessment plan.
     */
    public function markSheet(): AssessmentSubject
    {
        return $this->markSheet ??= AssessmentSubject::whereKey($this->route('sheet'))
            ->whereHas('assessment', fn ($query) => $query->where('school_id', $this->school()->id)->whereNotNull('assessment_plan_id'))
            ->with(['assessment.schoolClass:id,name', 'assessment.plan', 'subject:id,name', 'examiner:id,full_name'])
            ->firstOrFail();
    }
}
