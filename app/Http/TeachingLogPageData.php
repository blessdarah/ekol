<?php

namespace App\Http;

use App\Models\Scheme;
use App\Models\SchemeItem;
use App\Models\School;
use App\Models\TeachingLog;
use App\Models\TeachingLogItem;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\TimetableVersion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * What the teaching log pages show: lessons, what each log covered, and
 * how far the teacher and the scheme of work have got.
 */
class TeachingLogPageData
{
    /**
     * @param  list<array{slot: TimetableSlot, date: string, starts: CarbonImmutable, ends: CarbonImmutable}>  $lessons
     * @return array<string, TeachingLog>
     */
    public function logsFor(array $lessons): array
    {
        if ($lessons === []) {
            return [];
        }

        return TeachingLog::whereIn('timetable_slot_id', array_unique(array_map(fn (array $lesson) => $lesson['slot']->id, $lessons)))
            ->whereDate('date', '>=', min(array_map(fn (array $lesson) => $lesson['date'], $lessons)))
            ->with('items.schemeItem')
            ->get()
            ->keyBy(fn (TeachingLog $log) => $log->timetable_slot_id.'|'.$log->date->toDateString())
            ->all();
    }

    /**
     * @return array{slot: string, date: string, period: string, time: string, class: string, subject: string, room: string|null, cover: bool}
     */
    public function lessonSummary(?TimetableSlot $slot, string $date, User $teacher): array
    {
        return [
            'slot' => (string) $slot?->id,
            'date' => $date,
            'period' => (string) $slot?->period?->label,
            'time' => substr((string) $slot?->period?->starts_at, 0, 5).' – '.substr((string) $slot?->period?->ends_at, 0, 5),
            'class' => (string) $slot?->schoolClass?->name,
            'subject' => (string) $slot?->subject?->name,
            'room' => $slot?->room?->code,
            'cover' => $slot !== null && $slot->staff_id !== $teacher->id,
        ];
    }

    /**
     * "6.4 The quotient rule, 6.5 Implicit differentiation (partly)", or
     * the teacher's own words when no sub-topic was ticked.
     */
    public function coveredLine(TeachingLog $log): ?string
    {
        $items = $log->items
            ->filter(fn (TeachingLogItem $item) => $item->schemeItem !== null)
            ->map(fn (TeachingLogItem $item) => $item->schemeItem->label().($item->coverage === TeachingLogItem::PARTLY ? ' ('.__('partly').')' : ''));

        return $items->isNotEmpty() ? $items->implode(', ') : $log->topic;
    }

    /**
     * Sub-topics taught across all the teacher's schemes this term.
     *
     * @return array{taught: int, total: int}
     */
    public function coverage(User $teacher, ?Term $term): array
    {
        if (! $term) {
            return ['taught' => 0, 'total' => 0];
        }

        $items = SchemeItem::whereHas('scheme', fn ($query) => $query
            ->where('term_id', $term->id)
            ->whereHas('classSubject', fn ($inner) => $inner->where('staff_id', $teacher->id)));

        return ['taught' => (clone $items)->whereNotNull('taught_on')->count(), 'total' => $items->count()];
    }

    /**
     * How many of the teacher's own lessons on the timetable have
     * started so far this term, school day by school day.
     */
    public function lessonsTaught(User $teacher, School $school, Term $term, CarbonInterface $now): int
    {
        $published = TimetableVersion::publishedFor($term);

        if ($published->isEmpty()) {
            return 0;
        }

        $slots = TimetableSlot::whereIn('timetable_version_id', $published->modelKeys())
            ->where('staff_id', $teacher->id)
            ->with('period')
            ->get()
            ->groupBy(['timetable_version_id', 'weekday']);
        $day = CarbonImmutable::parse($term->starts_on->toDateString(), $school->timezone);
        $last = min($now->toDateString(), $term->ends_on->toDateString());
        $clock = $now->format('H:i:s');
        $count = 0;

        while ($day->toDateString() <= $last) {
            $weekday = $day->dayOfWeekIso - 1;

            if (($school->school_days & (1 << $weekday)) !== 0) {
                $version = TimetableVersion::inForceOn($term, $day, $published);
                $count += ($slots->get((string) $version?->id)?->get($weekday) ?? collect())
                    ->filter(fn (TimetableSlot $slot) => $day->toDateString() < $now->toDateString() || ($slot->period !== null && $clock >= $slot->period->starts_at))
                    ->count();
            }

            $day = $day->addDay();
        }

        return $count;
    }

    /**
     * Where a scheme stands, for the side of the log pages: sub-topics
     * taught, those planned before this week and not taught yet, and a
     * short list around where the class is.
     *
     * @return array<string, mixed>|null
     */
    public function schemeSummary(?Scheme $scheme, ?Term $term): ?array
    {
        if (! $scheme) {
            return null;
        }

        $week = $term ? Scheme::currentWeek($term) : null;
        $items = $scheme->items->filter(fn (SchemeItem $item) => $item->week !== null)->values();
        $taught = $items->whereNotNull('taught_on')->values();
        $next = $items->whereNull('taught_on')->values();
        $around = $taught->slice(-3)->concat($next->take(3));

        return [
            'id' => $scheme->id,
            'title' => $scheme->classSubject?->subject?->name.' · '.$scheme->classSubject?->schoolClass?->name,
            'status' => $scheme->status->value,
            'taught' => $scheme->items->whereNotNull('taught_on')->count(),
            'total' => $scheme->items->count(),
            'behind' => $week === null ? 0 : $next->filter(fn (SchemeItem $item) => $item->week < $week)->count(),
            'items' => $around->map(fn (SchemeItem $item) => [
                'id' => $item->id,
                'label' => $item->label(),
                'week' => $item->week,
                'taught_on' => $item->taught_on?->toDateString(),
            ])->values(),
        ];
    }
}
