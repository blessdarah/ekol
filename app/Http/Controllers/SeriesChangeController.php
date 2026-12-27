<?php

namespace App\Http\Controllers;

use App\Actions\ChangeStudentSeries;
use App\Http\Requests\Series\ChangeSeriesRequest;
use App\Http\SchoolContext;
use App\Http\SeriesRegistrationPageData;
use App\Models\Level;
use App\Models\Series;
use App\Models\Student;
use App\Models\StudentSeries;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SeriesChangeController extends Controller
{
    public function __construct(SchoolContext $schoolContext, protected SeriesRegistrationPageData $page)
    {
        parent::__construct($schoolContext);
    }

    public function change(Request $request, string $student): Response|RedirectResponse
    {
        $school = $this->schoolContext->school();
        $year = $this->schoolContext->year();
        $term = $this->schoolContext->term();
        $target = Student::where('school_id', $school->id)->where('id', $student)->firstOrFail();
        $registration = $term
            ? StudentSeries::where('student_id', $target->id)
                ->where('term_id', $term->id)
                ->with(['series.subjects:id,name', 'electives:id'])
                ->first()
            : null;
        $current = $registration?->series;
        $level = $current ? Level::whereKey($current->level_id)->first() : null;

        // Nothing to change yet: a first registration happens one by one.
        if (! $registration || ! $current || ! $level) {
            return redirect()->route('series.one', ['student' => $target->id]);
        }

        $chosen = $registration->electives->modelKeys();

        return Inertia::render('series/change', [
            'yearLabel' => $year?->label,
            'student' => [
                'id' => $target->id,
                'name' => $target->full_name,
                'matricule' => $target->admission_no,
                'class' => $this->page->students($school, $year, $level)->where('students.id', $target->id)->first()?->getAttribute('class_name'),
            ],
            'current' => [
                'id' => $current->id,
                'code' => $current->code,
                'stream' => $current->stream ?? 'science',
                'taken' => $current->subjects
                    ->filter(fn (Subject $subject) => $this->page->kind($subject) === 'core' || in_array($subject->id, $chosen, true))
                    ->map(fn (Subject $subject) => [
                        'id' => $subject->id,
                        'name' => $subject->name,
                        'kind' => $this->page->kind($subject),
                    ])
                    ->values(),
            ],
            'series' => $this->page->seriesOptions($level),
            'reasons' => ChangeStudentSeries::REASONS,
        ]);
    }

    public function changeStore(ChangeSeriesRequest $request, string $student, ChangeStudentSeries $changeSeries): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $data = $request->validated();

        $changeSeries->handle(
            $school,
            $request->user(),
            $request->term(),
            $request->registration(),
            Series::forSchool($school->id)->whereKey($data['series_id'])->firstOrFail(),
            [
                'reason' => $data['reason'],
                'note' => $data['note'] ?? null,
                'parent_agreed' => $request->boolean('parent_agreed'),
            ],
        );

        $this->notify('Series changed.');

        return redirect()->route('students.show', $student);
    }
}
