<?php

namespace App\Http;

use App\Enums\SchemeStatus;
use App\Models\Scheme;
use App\Models\SchemeEvent;
use App\Models\SchemeOpening;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What a teacher's own scheme of work pages show: the list for the term
 * and the details around one plan.
 */
class TeacherSchemePageData
{
    /**
     * One row per scheme on the teacher's list: where it stands and how
     * much is placed and taught.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rows(User $user, ?Term $term, ?int $week): array
    {
        return $this->schemesOf($user, $term)->map(fn (Scheme $scheme) => [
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
        ])->values()->all();
    }

    /**
     * The schemes a new one can copy; none once it is started.
     *
     * @return array<int, array<string, mixed>>
     */
    public function copySources(Scheme $target): array
    {
        if ($target->status !== SchemeStatus::NotStarted) {
            return [];
        }

        return $target->copyCandidates()->map(fn (Scheme $candidate) => [
            'id' => $candidate->id,
            'class' => $candidate->classSubject?->schoolClass?->name,
            'term' => $candidate->term_id === $target->term_id ? null : $candidate->term?->academicYear?->label,
            'status' => $candidate->status->value,
            'placed' => $candidate->items->whereNotNull('week')->count(),
        ])->values()->all();
    }

    /**
     * @return Collection<int, array{on: string, action: string, by: string|null, note: string|null}>
     */
    public function history(Scheme $target): Collection
    {
        return $target->events->map(fn (SchemeEvent $event) => [
            'on' => $event->created_at->toDateString(),
            'action' => $event->action,
            'by' => $event->user?->full_name,
            'note' => $event->note,
        ])->values();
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
    public function toApprove(User $user, ?Term $term, ?SchemeOpening $opening): int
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
    public function openingSummary(SchemeOpening $opening): array
    {
        return [
            'due_on' => $opening->due_on->toDateString(),
            'approval' => $opening->approval,
            'closed' => $opening->closed_at !== null,
            'free_changes' => $opening->free_changes,
        ];
    }
}
