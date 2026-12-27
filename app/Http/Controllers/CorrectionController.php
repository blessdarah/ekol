<?php

namespace App\Http\Controllers;

use App\Actions\Assessments\DecideMarkCorrection;
use App\Actions\Assessments\RequestMarkCorrection;
use App\Http\Requests\Assessments\DecideCorrectionRequest;
use App\Http\Requests\Assessments\RequestCorrectionRequest;
use App\Models\AssessmentPlan;
use App\Models\Mark;
use App\Models\MarkCorrection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Corrections to published marks: a teacher asks, the principal
 * approves or declines, and every step is kept.
 */
class CorrectionController extends Controller
{
    public function index(Request $request): Response
    {
        $school = $this->schoolContext->school();
        $year = $this->schoolContext->year();
        $show = $request->query('show') === 'decided' ? 'decided' : 'pending';
        $all = MarkCorrection::where('school_id', $school->id)
            ->with(['mark.student:id,full_name', 'mark.assessmentSubject.subject:id,name', 'mark.assessmentSubject.assessment.plan', 'mark.assessmentSubject.assessment.schoolClass:id,name', 'requester:id,full_name', 'decider:id,full_name'])
            ->latest()
            ->get();
        $listed = $all->filter(fn (MarkCorrection $correction) => ($correction->status === 'pending') === ($show === 'pending'))->values();
        $current = $listed->firstWhere('id', (string) $request->query('id', '')) ?? $listed->first();

        return Inertia::render('assessments/corrections', [
            'tabs' => AssessmentPlan::tabs($school, $year),
            'show' => $show,
            'counts' => ['pending' => $all->where('status', 'pending')->count(), 'decided' => $all->where('status', '!=', 'pending')->count()],
            'canDecide' => (bool) $request->user()?->can('manage-staff'),
            'list' => $listed->map(fn (MarkCorrection $correction) => [
                'id' => $correction->id,
                'reference' => $correction->reference,
                'student' => $correction->mark?->student?->full_name,
                'subject' => $correction->mark?->assessmentSubject?->subject?->name,
                'plan' => $correction->mark?->assessmentSubject?->assessment?->plan?->name,
                'old' => $correction->old_score !== null ? (float) $correction->old_score : null,
                'new' => (float) $correction->new_score,
                'status' => $correction->status,
            ]),
            'current' => $current ? [...$this->detail($current), 'mine' => $current->requested_by === $request->user()?->id] : null,
        ]);
    }

    /**
     * Ask for a published mark to be changed.
     */
    public function store(RequestCorrectionRequest $request, RequestMarkCorrection $requestMarkCorrection): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $data = $request->validated();

        $mark = Mark::whereKey($data['mark_id'])
            ->whereHas('assessmentSubject.assessment', fn ($query) => $query->where('school_id', $school->id))
            ->with('assessmentSubject')
            ->firstOrFail();

        abort_unless($mark->assessmentSubject !== null, 404);
        Gate::authorize('enterMarks', $mark->assessmentSubject);

        $requestMarkCorrection->handle($school, $mark, $request->user(), $data);

        $this->notify('Correction requested.');

        return back();
    }

    public function decide(DecideCorrectionRequest $request, string $correction, DecideMarkCorrection $decideMarkCorrection): RedirectResponse
    {
        $school = $this->schoolContext->school();
        Gate::authorize('manage-staff');

        $target = MarkCorrection::where('school_id', $school->id)->where('id', $correction)->firstOrFail();

        $decideMarkCorrection->handle($school, $target, $request->user(), $request->validated());

        $this->notify('Decision recorded.');

        return redirect()->route('assessments.corrections');
    }

    /**
     * One correction in full, with what approving it would change.
     *
     * @return array<string, mixed>
     */
    protected function detail(MarkCorrection $correction): array
    {
        $mark = $correction->mark;
        $sheet = $mark?->assessmentSubject;
        $assessment = $sheet?->assessment;
        $plan = $assessment?->plan;
        $class = $assessment?->schoolClass;
        $impact = null;

        if ($mark && $plan && $class && $correction->status === 'pending') {
            $standings = $plan->standings($class);
            $average = fn (array $row) => (float) $row['average'];
            $complete = fn (array $rows) => array_map($average, array_filter($rows, fn (array $row) => $row['complete']));
            $before = AssessmentPlan::rank($complete($standings));
            $mine = $standings[$mark->student_id] ?? null;

            if ($mine) {
                $weights = 0.0;
                $weighted = 0.0;

                foreach ($mine['subjects'] as $subject) {
                    $score = $subject['mark_id'] === $mark->id ? (float) $correction->new_score : $subject['score'];

                    if ($score !== null && ! ($subject['absent'] && $subject['mark_id'] !== $mark->id)) {
                        $weighted += $score * $subject['coefficient'];
                        $weights += $subject['coefficient'];
                    }
                }

                $after = $standings;
                $after[$mark->student_id]['average'] = $weights > 0 ? round($weighted / $weights, 2) : null;
                $ranks = AssessmentPlan::rank($complete($after));

                $impact = [
                    'average_from' => $mine['average'],
                    'average_to' => $after[$mark->student_id]['average'],
                    'position_from' => $before[$mark->student_id] ?? null,
                    'position_to' => $ranks[$mark->student_id] ?? null,
                ];
            }
        }

        return [
            'id' => $correction->id,
            'reference' => $correction->reference,
            'status' => $correction->status,
            'student' => $mark?->student?->full_name,
            'subject' => $sheet?->subject?->name,
            'class' => $class?->name,
            'plan' => $plan?->name,
            'coefficient' => $sheet && $plan ? $sheet->weightFor($plan->kind) : 0.0,
            'old' => $correction->old_score !== null ? (float) $correction->old_score : null,
            'new' => (float) $correction->new_score,
            'reason' => $correction->reason,
            'asked_by' => $correction->requester?->full_name,
            'asked_on' => $correction->created_at->toDateString(),
            'decided_by' => $correction->decider?->full_name,
            'decided_on' => $correction->decided_at?->toDateString(),
            'note' => $correction->note,
            'published_on' => $plan?->published_at?->toDateString(),
            'impact' => $impact,
        ];
    }
}
