<?php

namespace App\Http\Controllers;

use App\Enums\SchemeStatus;
use App\Http\Requests\Schemes\AddSchemeItemRequest;
use App\Http\Requests\Schemes\FillSchemeWeekRequest;
use App\Http\Requests\Schemes\PlaceSchemeItemRequest;
use App\Http\Requests\Schemes\ShiftSchemeItemRequest;
use App\Http\Requests\Schemes\StartSchemeRequest;
use App\Http\Requests\Schemes\SubmitSchemeRequest;
use App\Http\Requests\Schemes\TickSchemeItemRequest;
use App\Http\SchemeImportDocument;
use App\Http\SchemeImportTemplate;
use App\Models\Scheme;
use App\Models\SchemeEvent;
use App\Models\SchemeItem;
use App\Models\SchemeOpening;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A teacher's own schemes of work for the term: the list of them, then
 * for each one how to start it, the sub-topics added, moved and removed
 * week by week, submitting for approval, and ticking what is taught.
 */
class TeacherSchemeController extends Controller
{
    /**
     * The teacher's schemes for the term, one row per subject and class,
     * each opening its own page.
     */
    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $term = $this->schoolContext->term();
        $opening = $term ? SchemeOpening::where('term_id', $term->id)->first() : null;
        $week = $term ? Scheme::currentWeek($term) : null;

        return Inertia::render('schemes/mine', [
            'term' => $term ? ['label' => $term->label, 'week' => $week, 'weeks' => $term->week_count] : null,
            'opening' => $opening ? $this->openingSummary($opening) : null,
            'schemes' => $this->schemesOf($user, $term)->map(fn (Scheme $scheme) => [
                'id' => $scheme->id,
                'subject' => $scheme->classSubject?->subject?->name,
                'class' => $scheme->classSubject?->schoolClass?->name,
                'status' => $scheme->status->value,
                'weekly_periods' => (int) $scheme->classSubject?->weekly_periods,
                'total' => $scheme->items->count(),
                'placed' => $scheme->items->whereNotNull('week')->count(),
                'taught' => $scheme->items->whereNotNull('taught_on')->count(),
                'behind' => $scheme->status === SchemeStatus::Approved && $scheme->isBehind($week),
                'submitted_at' => $scheme->submitted_at?->toDateString(),
                'approved_at' => $scheme->approved_at?->toDateString(),
            ])->values(),
            'toApprove' => $this->toApprove($user, $term, $opening),
        ]);
    }

    /**
     * One scheme: how to start it when it is not started, then the plan
     * week by week, the checks before submitting, and its history.
     */
    public function show(Request $request, string $scheme): Response
    {
        $target = $this->owned($request, $scheme);
        $target->load(['items', 'events.user:id,full_name', 'classSubject.subject:id,name,department', 'classSubject.schoolClass:id,name,level_id', 'term']);
        $term = $target->term;
        $opening = SchemeOpening::where('term_id', $target->term_id)->first();
        $levelId = $target->classSubject?->schoolClass?->level_id;
        $weeks = $term ? Scheme::weeks($term, $levelId) : [];

        return Inertia::render('schemes/plan', [
            'term' => $term ? ['label' => $term->label, 'week' => Scheme::currentWeek($term), 'weeks' => $term->week_count] : null,
            'opening' => $opening ? $this->openingSummary($opening) : null,
            'scheme' => [
                'id' => $target->id,
                'subject' => $target->classSubject?->subject?->name,
                'class' => $target->classSubject?->schoolClass?->name,
                'status' => $target->status->value,
                'weekly_periods' => (int) $target->classSubject?->weekly_periods,
                'submitted_at' => $target->submitted_at?->toDateString(),
                'approved_at' => $target->approved_at?->toDateString(),
            ],
            'weeks' => $weeks,
            'items' => $target->items->map(fn (SchemeItem $item) => $item->summary())->values(),
            'syllabus' => $term && $target->classSubject
                ? count(Scheme::fromSyllabus($term, $target->classSubject))
                : 0,
            'copyFrom' => $target->status === SchemeStatus::NotStarted
                ? $target->copyCandidates()->map(fn (Scheme $candidate) => [
                    'id' => $candidate->id,
                    'class' => $candidate->classSubject?->schoolClass?->name,
                    'term' => $candidate->term_id === $target->term_id ? null : $candidate->term?->academicYear?->label,
                    'status' => $candidate->status->value,
                    'placed' => $candidate->items->whereNotNull('week')->count(),
                ])->values()
                : [],
            'history' => $target->events->map(fn (SchemeEvent $event) => [
                'on' => $event->created_at->toDateString(),
                'action' => $event->action,
                'by' => $event->user?->full_name,
                'note' => $event->note,
            ])->values(),
        ]);
    }

    /**
     * Download the blank template workbook for starting a scheme from
     * a teacher's own topic breakdown.
     */
    public function template(Request $request, SchemeImportTemplate $schemeImportTemplate): StreamedResponse
    {
        $spreadsheet = $schemeImportTemplate->build();

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'scheme-template.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Begin a scheme that is not started yet.
     */
    public function start(StartSchemeRequest $request, string $scheme): RedirectResponse
    {
        [$target] = $this->editable($request, $scheme);

        if ($target->status !== SchemeStatus::NotStarted) {
            throw ValidationException::withMessages(['from' => __('This scheme is already started.')]);
        }

        $from = $request->validated('from');
        $source = null;

        if ($from === Scheme::START_COPY) {
            $source = $target->copyCandidates()->firstWhere('id', $request->validated('copy_from'));

            if (! $source) {
                throw ValidationException::withMessages(['copy_from' => __('Choose one of your schemes to copy.')]);
            }
        }

        if ($from === Scheme::START_TEMPLATE) {
            $path = $request->file('file')->store('imports', 'local');

            try {
                $document = new SchemeImportDocument;
                $parsed = $document->parse($path);
                $valid = array_filter($parsed, fn (array $row) => $row['problem'] === null);

                if ($valid === []) {
                    throw ValidationException::withMessages(['file' => __('The file has no valid rows. Each row needs at least a topic.')]);
                }

                $target->startFrom($from, $this->user($request));

                $carried = $target->items()->where('carried_over', true)->count();

                foreach (array_values($valid) as $position => $item) {
                    $target->items()->create([
                        'topic' => $item['topic'],
                        'name' => $item['name'],
                        'periods' => $item['periods'],
                        'week' => null,
                        'added_by_teacher' => true,
                        'position' => $carried + $position + 1,
                    ]);
                }
            } finally {
                Storage::disk('local')->delete($path);
            }

            return to_route('my-scheme.show', $target->id);
        }

        $target->startFrom($from, $this->user($request), $source);

        return to_route('my-scheme.show', $target->id);
    }

    /**
     * Put several sub-topics waiting to be placed into one week.
     */
    public function fill(FillSchemeWeekRequest $request, string $scheme, int $week): RedirectResponse
    {
        [$target, $opening] = $this->editable($request, $scheme);
        $this->guardWeek($target, $week);
        $ids = $request->validated('items');
        $rows = $target->items()->whereIn('id', $ids)->whereNull('week')->get();

        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['items' => __('Choose at least one sub-topic that is not placed yet.')]);
        }

        $position = (int) $target->items()->where('week', $week)->max('position');

        foreach ($rows as $row) {
            $row->update(['week' => $week, 'position' => ++$position]);
        }

        $target->touchPlan($this->user($request), $opening);
        $this->notify(trans_choice(':count sub-topic added to week :week.|:count sub-topics added to week :week.', $rows->count(), ['count' => $rows->count(), 'week' => $week]));

        return back();
    }

    /**
     * Move a sub-topic one place up or down in its week.
     */
    public function shift(ShiftSchemeItemRequest $request, string $scheme, string $item): RedirectResponse
    {
        [$target, $opening] = $this->editable($request, $scheme);
        $row = $target->items()->whereKey($item)->firstOrFail();

        $target->shift($row, $request->validated('direction'));
        $target->touchPlan($this->user($request), $opening);

        return back();
    }

    /**
     * Take a scheme waiting for approval back to edit it.
     */
    public function withdraw(Request $request, string $scheme): RedirectResponse
    {
        [$target] = $this->editable($request, $scheme);

        if ($target->status !== SchemeStatus::Submitted) {
            throw ValidationException::withMessages(['scheme' => __('Only a scheme waiting for approval can be taken back.')]);
        }

        $target->withdraw($this->user($request));
        $this->notify('Taken back. It is a draft again.');

        return back();
    }

    /**
     * Put a sub-topic in a week, or take it back out of the plan, and
     * change the periods it takes.
     */
    public function place(PlaceSchemeItemRequest $request, string $scheme, string $item): RedirectResponse
    {
        [$target, $opening] = $this->editable($request, $scheme);
        $row = $target->items()->whereKey($item)->firstOrFail();
        $data = $request->validated();

        if (array_key_exists('week', $data)) {
            $week = $data['week'] === null ? null : (int) $data['week'];
            $this->guardWeek($target, $week);

            if ($week !== $row->week) {
                $row->week = $week;
                $row->position = (int) $target->items()->where('week', $week)->max('position') + 1;
            }
        }

        if (isset($data['periods'])) {
            $row->periods = (int) $data['periods'];
        }

        $row->save();
        $target->touchPlan($this->user($request), $opening);

        return back();
    }

    /**
     * A sub-topic of the teacher's own, not in the syllabus.
     */
    public function add(AddSchemeItemRequest $request, string $scheme): RedirectResponse
    {
        [$target, $opening] = $this->editable($request, $scheme);
        $data = $request->validated();
        $week = isset($data['week']) ? (int) $data['week'] : null;
        $this->guardWeek($target, $week);

        $target->items()->create([
            'position' => (int) $target->items()->where('week', $week)->max('position') + 1,
            'topic' => trim($data['topic']),
            'name' => isset($data['name']) && trim($data['name']) !== '' ? trim($data['name']) : null,
            'periods' => (int) $data['periods'],
            'week' => $week,
            'added_by_teacher' => true,
        ]);
        $target->touchPlan($this->user($request), $opening);

        $this->notify('Sub-topic added.');

        return back();
    }

    /**
     * Remove a sub-topic from its week. One from the syllabus goes back
     * to the sub-topics not placed, so the reviewer still sees it
     * missing; one the teacher added is deleted.
     */
    public function remove(Request $request, string $scheme, string $item): RedirectResponse
    {
        [$target, $opening] = $this->editable($request, $scheme);
        $row = $target->items()->whereKey($item)->firstOrFail();

        if ($row->added_by_teacher) {
            $row->delete();
        } else {
            $row->update(['week' => null]);
        }

        $target->touchPlan($this->user($request), $opening);

        return back();
    }

    /**
     * Hand the scheme in for approval.
     */
    public function submit(SubmitSchemeRequest $request, string $scheme): RedirectResponse
    {
        [$target, $opening] = $this->editable($request, $scheme);

        if ($target->items()->whereNotNull('week')->doesntExist()) {
            throw ValidationException::withMessages(['scheme' => __('Place at least one sub-topic in a week before you submit.')]);
        }

        $note = trim((string) $request->validated('note'));
        $target->submit($this->user($request), $opening, $note === '' ? null : $note);
        $this->notify($target->status === SchemeStatus::Approved ? 'Scheme submitted. No approval is needed this term.' : 'Scheme submitted for approval.');

        return back();
    }

    /**
     * Tick a sub-topic as taught, or untick it.
     */
    public function tick(TickSchemeItemRequest $request, string $scheme, string $item): RedirectResponse
    {
        $target = $this->owned($request, $scheme);

        if ($target->status !== SchemeStatus::Approved) {
            throw ValidationException::withMessages(['item' => __('Topics can be ticked once the scheme is approved.')]);
        }

        $target->items()->whereKey($item)->firstOrFail()->update(['taught_on' => $request->boolean('taught') ? today() : null]);

        return back();
    }

    /**
     * The teacher's schemes for a term, by subject then class.
     *
     * @return Collection<int, Scheme>
     */
    protected function schemesOf(User $user, ?Term $term): Collection
    {
        return $term
            ? Scheme::where('term_id', $term->id)
                ->whereHas('classSubject', fn ($query) => $query->where('staff_id', $user->id))
                ->with(['items', 'classSubject.subject:id,name,department', 'classSubject.schoolClass:id,name,level_id'])
                ->get()
                ->sortBy(fn (Scheme $scheme) => $scheme->classSubject?->subject?->name.' '.$scheme->classSubject?->schoolClass?->name)
                ->values()
            : collect();
    }

    /**
     * Schemes in the teacher's department waiting for them to approve.
     */
    protected function toApprove(User $user, ?Term $term, ?SchemeOpening $opening): int
    {
        return $term && $user->can('follow-schemes')
            ? Scheme::where('term_id', $term->id)->where('status', SchemeStatus::Submitted)
                ->with(['classSubject.subject:id,name,department'])
                ->get()
                ->filter(fn (Scheme $scheme) => $user->can('approve', [$scheme, $opening]))
                ->count()
            : 0;
    }

    /**
     * @return array{due_on: string, approval: string, closed: bool, free_changes: bool}
     */
    protected function openingSummary(SchemeOpening $opening): array
    {
        return [
            'due_on' => $opening->due_on->toDateString(),
            'approval' => $opening->approval,
            'closed' => $opening->closed_at !== null,
            'free_changes' => $opening->free_changes,
        ];
    }

    protected function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * One of the teacher's own schemes.
     */
    protected function owned(Request $request, string $scheme): Scheme
    {
        $user = $this->user($request);

        return Scheme::where('school_id', $this->schoolContext->school()->id)
            ->whereKey($scheme)
            ->whereHas('classSubject', fn ($query) => $query->where('staff_id', $user->id))
            ->firstOrFail();
    }

    /**
     * One of the teacher's own schemes that can still be changed.
     *
     * @return array{0: Scheme, 1: SchemeOpening|null}
     */
    protected function editable(Request $request, string $scheme): array
    {
        $target = $this->owned($request, $scheme);
        $opening = SchemeOpening::where('term_id', $target->term_id)->first();

        if ($target->status === SchemeStatus::Closed || $opening?->closed_at !== null) {
            throw ValidationException::withMessages(['scheme' => __('This term’s schemes are closed.')]);
        }

        return [$target, $opening];
    }

    protected function guardWeek(Scheme $scheme, ?int $week): void
    {
        $weeks = (int) $scheme->term()->value('week_count');

        if ($week !== null && $week > max(1, $weeks)) {
            throw ValidationException::withMessages(['week' => __('The term has :count weeks.', ['count' => $weeks])]);
        }
    }
}
