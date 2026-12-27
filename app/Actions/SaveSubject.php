<?php

namespace App\Actions;

use App\Enums\CoefficientStatus;
use App\Enums\SubjectDomain;
use App\Models\AssessmentPlan;
use App\Models\AssessmentSubject;
use App\Models\AuditEvent;
use App\Models\ClassSubject;
use App\Models\Coefficient;
use App\Models\Scheme;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveSubject
{
    /**
     * Write the subject, its per-class teaching rows, and the per-level
     * coefficient rows that marks are weighted with.
     *
     * @param  array{name: string, code: string, department: string, domain?: SubjectDomain|string|null, coefficient: int|float|string, note?: string|null, classes: list<array{class_id: string, staff_id: string|null, weekly_periods: int}>}  $data
     */
    public function handle(School $school, ?User $actor, Subject $subject, array $data, ?int $defaultPeriods = null, bool $template = false): Subject
    {
        if (! $template && ! isset($data['domain'])) {
            throw ValidationException::withMessages(['domain' => __('The domain field is required.')]);
        }

        if (isset($data['domain']) && is_string($data['domain'])) {
            $data['domain'] = SubjectDomain::tryFrom($data['domain'])
                ?? throw ValidationException::withMessages(['domain' => __('The selected domain is invalid.')]);
        }

        return DB::transaction(function () use ($school, $actor, $subject, $data, $defaultPeriods, $template) {
            $registered = ! $subject->exists;
            $before = $subject->only(['name', 'code', 'department', 'domain', 'coefficient']);
            $this->save($school, $subject, $data, $defaultPeriods);
            AuditEvent::record($school, $actor, 'subject', $subject->id, $registered ? 'registered' : 'updated', $registered
                ? ['code' => $subject->code, ...($template ? ['template' => true] : [])]
                : ['before' => $before, 'after' => $subject->only(['name', 'code', 'department', 'domain', 'coefficient']), 'classes' => count($data['classes'])]);

            return $subject;
        });
    }

    /**
     * @param  array{name: string, code: string, department: string, domain?: SubjectDomain|string|null, coefficient: int|float|string, note?: string|null, classes: list<array{class_id: string, staff_id: string|null, weekly_periods: int}>}  $data
     */
    protected function save(School $school, Subject $subject, array $data, ?int $defaultPeriods = null): Subject
    {
        $periods = collect($data['classes'])->pluck('weekly_periods');

        $subject->fill([
            'name' => trim((string) $data['name']),
            'code' => mb_strtoupper(trim((string) $data['code'])),
            'department' => trim((string) $data['department']),
            'domain' => $data['domain'] ?? $subject->domain,
            'coefficient' => $data['coefficient'],
            'note' => $data['note'] ?? null,
            'weekly_periods' => (int) ($periods->max() ?? $defaultPeriods ?? $subject->weekly_periods ?? 0),
        ])->save();

        $keep = [];
        $classes = SchoolClass::with('level')->findMany(array_column($data['classes'], 'class_id'))->keyBy('id');
        $taken = ClassSubject::where('subject_id', $subject->id)->pluck('school_class_id')->all();

        foreach ($data['classes'] as $row) {
            $class = $classes->get($row['class_id']);
            $isNew = ! in_array($row['class_id'], $taken, true);
            // A subject new to a nursery or primary class goes to its class teacher.
            $default = $isNew && $class?->hasClassTeacher() ? $class->form_master_id : null;

            $keep[] = ClassSubject::updateOrCreate(
                ['school_class_id' => $row['class_id'], 'subject_id' => $subject->id],
                [
                    'school_id' => $school->id,
                    'staff_id' => $row['staff_id'] ?: $default,
                    'weekly_periods' => $row['weekly_periods'],
                ],
            )->id;
        }

        $this->removeUntickedClasses($school, $subject, $keep);

        $levelIds = SchoolClass::whereIn('id', collect($data['classes'])->pluck('class_id'))
            ->distinct()
            ->pluck('level_id');

        // One coefficient weights sequences and exams alike.
        $coefficientIds = [];

        foreach ($levelIds as $levelId) {
            $coefficientIds[] = Coefficient::updateOrCreate(
                ['subject_id' => $subject->id, 'level_id' => $levelId],
                [
                    'sequence_coeff' => $data['coefficient'],
                    'exam_coeff' => $data['coefficient'],
                    'status' => CoefficientStatus::Complete,
                ],
            )->id;
        }

        $this->reweighOpenSheets($coefficientIds, $data['coefficient']);

        return $subject;
    }

    /**
     * Carry the new coefficient onto mark sheets of assessments still
     * open. Sheets of closed or published assessments keep the value
     * they were weighted with, so their results never move.
     *
     * @param  list<string>  $coefficientIds
     */
    protected function reweighOpenSheets(array $coefficientIds, int|float|string $coefficient): void
    {
        if ($coefficientIds === []) {
            return;
        }

        AssessmentSubject::whereIn('coefficient_id', $coefficientIds)
            ->whereHas('assessment', fn (Builder $query) => $query->whereNotIn('state', AssessmentPlan::frozenStates()))
            ->update(['sequence_coeff' => $coefficient, 'exam_coeff' => $coefficient]);
    }

    /**
     * Drop the subject from this year's classes that were unticked.
     *
     * Only classes of the current year are offered on the form, so rows
     * from earlier years are never touched. A class that already has a
     * scheme of work for the subject keeps it: removing the row would
     * take the scheme with it.
     *
     * @param  list<string>  $keep
     *
     * @throws ValidationException
     */
    protected function removeUntickedClasses(School $school, Subject $subject, array $keep): void
    {
        $yearId = $school->academicYears()->current()->value('id');

        $removed = ClassSubject::query()
            ->where('subject_id', $subject->id)
            ->whereNotIn('id', $keep)
            ->whereHas('schoolClass', fn (Builder $query) => $query->where('academic_year_id', $yearId))
            ->get();

        $planned = Scheme::whereIn('class_subject_id', $removed->modelKeys())->pluck('class_subject_id')->unique();

        if ($planned->isNotEmpty()) {
            $names = SchoolClass::whereIn('id', $removed->whereIn('id', $planned)->pluck('school_class_id'))->orderBy('name')->pluck('name');

            throw ValidationException::withMessages([
                'classes' => __('This subject already has a scheme of work in :classes, so it cannot be removed there.', ['classes' => $names->implode(', ')]),
            ]);
        }

        ClassSubject::whereIn('id', $removed->modelKeys())->delete();
    }
}
