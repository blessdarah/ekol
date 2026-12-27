<?php

namespace App\Http\Controllers;

use App\Http\Requests\Timetable\StoreTimetableChangeRequest;
use App\Models\AuditEvent;
use App\Models\ClassSubject;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\TimetableChange;
use App\Models\TimetableDay;
use App\Models\TimetableSlot;
use App\Models\TimetableVersion;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Small changes to the live timetable that do not need a new version:
 * covering an absent teacher, swapping two lessons, changing a room.
 */
class TimetableChangeController extends Controller
{
    protected const array MODES = ['cover', 'swap', 'room'];

    public function index(Request $request): Response|RedirectResponse
    {
        $school = $this->schoolContext->school();
        $term = $this->schoolContext->term();

        if (! $term) {
            return redirect()->route('timetable');
        }

        $mode = in_array($request->query('mode'), static::MODES, true) ? (string) $request->query('mode') : 'cover';
        $date = $this->date((string) $request->query('date', ''), $term);
        $live = TimetableVersion::inForceOn($term, $date);

        // The first timetable may only start later: open on its first day.
        if (! $live && ($live = TimetableVersion::liveFor($term)) && $live->effective_on) {
            $date = $live->effective_on;
        }

        $props = [
            'phase' => TimetableVersion::phase($school, $term),
            'live' => $live?->number,
            'mode' => $mode,
            'date' => $date->toDateString(),
            'termStarts' => $term->starts_on->toDateString(),
            'termEnds' => $term->ends_on->toDateString(),
            'recent' => $live
                ? TimetableChange::where('school_id', $school->id)
                    ->whereIn('timetable_version_id', TimetableVersion::where('term_id', $term->id)->pluck('id'))
                    ->with('author:id,full_name')
                    ->latest()
                    ->limit(8)
                    ->get()
                    ->map(fn (TimetableChange $change) => [
                        'id' => $change->id,
                        'summary' => $change->summary,
                        'on' => $change->starts_on->toDateString(),
                        'by' => $change->author?->full_name,
                    ])
                : [],
        ];

        if (! $live) {
            return Inertia::render('timetable/changes', $props);
        }

        $world = $live->world();
        $weekday = $date->dayOfWeekIso - 1;
        $periods = $world['periods']->keyBy('id');
        $describe = fn (TimetableSlot $slot) => [
            'id' => $slot->id,
            'weekday' => $slot->weekday,
            'period' => $periods->get($slot->period_id)?->label,
            'label' => substr(TimetableVersion::WEEKDAYS[$slot->weekday], 0, 3).' '.$periods->get($slot->period_id)?->label.' · '.$slot->subject?->name,
            'room_id' => $slot->room_id,
            'room' => $slot->room?->code,
        ];

        if ($mode === 'cover') {
            $teacherId = (string) $request->query('teacher', '');
            $today = new TimetableDay($live, $school, $date, $this->logged($live));
            $lessons = $live->slots
                ->where('staff_id', $teacherId)
                ->where('weekday', $weekday)
                ->sortBy(fn (TimetableSlot $slot) => $periods->get($slot->period_id)?->ordinal)
                ->values();

            return Inertia::render('timetable/changes', [
                ...$props,
                'teachers' => $world['teachers']->map(fn (User $teacher) => ['id' => $teacher->id, 'name' => $teacher->full_name])->values(),
                'teacher' => $teacherId,
                'isSchoolDay' => in_array($weekday, $world['days'], true),
                'lessons' => $lessons->map(fn (TimetableSlot $slot) => [
                    'id' => $slot->id,
                    'period' => $periods->get($slot->period_id)?->label,
                    'title' => "{$slot->schoolClass?->name} · {$slot->subject?->name}",
                    'room' => $slot->room?->code,
                    'covers' => $this->covers($live, $today, $slot),
                ]),
            ]);
        }

        $classId = (string) $request->query('class', '');

        return Inertia::render('timetable/changes', [
            ...$props,
            'classes' => $world['classes']->map(fn (SchoolClass $class) => ['id' => $class->id, 'name' => $class->name])->values(),
            'class' => $classId,
            'slots' => $live->slots
                ->where('school_class_id', $classId)
                ->sortBy(fn (TimetableSlot $slot) => $slot->weekday * 100 + (int) $periods->get($slot->period_id)?->ordinal)
                ->map($describe)
                ->values(),
            'rooms' => $world['rooms']->map(fn (Room $room) => ['id' => $room->id, 'code' => $room->code])->values(),
        ]);
    }

    public function store(StoreTimetableChangeRequest $request): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $term = $this->schoolContext->term();
        $data = $request->validated();
        $date = Carbon::parse($data['date']);
        $live = $term ? TimetableVersion::inForceOn($term, $date) : null;

        if (! $term || ! $live) {
            throw ValidationException::withMessages(['change' => __('Changes apply to a published timetable, and none is live yet.')]);
        }

        $week = (bool) ($data['whole_week'] ?? false);
        $from = $week ? $date->copy()->startOfWeek() : $date;
        $until = $week ? $date->copy()->endOfWeek() : $date;
        $periods = $live->world()['periods']->keyBy('id');
        $slot = function (string $id) use ($live, $week, $date): TimetableSlot {
            $lesson = $live->slots->firstWhere('id', $id)
                ?? throw ValidationException::withMessages(['change' => __('That lesson is not on the live timetable.')]);

            if (! $week && $lesson->weekday !== $date->dayOfWeekIso - 1) {
                throw ValidationException::withMessages(['change' => __('That lesson is not taught on the day you chose. Pick its day, or change the whole week.')]);
            }

            return $lesson;
        };
        $at = fn (TimetableSlot $lesson) => substr(TimetableVersion::WEEKDAYS[$lesson->weekday], 0, 3).' '.$periods->get($lesson->period_id)?->label;
        $span = $week ? ' for the week' : '';
        $rows = [];

        if ($data['kind'] === 'cover') {
            foreach ($data['covers'] as $cover) {
                $lesson = $slot($cover['slot_id']);
                $stand = User::whereKey($cover['staff_id'])->firstOrFail();
                $teaches = ClassSubject::where('staff_id', $stand->id)->where('subject_id', $lesson->subject_id)->exists();

                $rows[] = [
                    'timetable_slot_id' => $lesson->id,
                    'staff_id' => $stand->id,
                    'summary' => "Cover · {$lesson->schoolClass?->name}, {$periods->get($lesson->period_id)?->label}. {$stand->full_name} for {$lesson->staff?->full_name}".($teaches ? '' : ' (supervised study)'),
                ];
            }
        } elseif ($data['kind'] === 'swap') {
            $first = $slot($data['slot_id']);
            $second = $slot($data['other_slot_id']);

            if ($first->school_class_id !== $second->school_class_id) {
                throw ValidationException::withMessages(['other_slot_id' => __('Swap two lessons of the same class.')]);
            }

            $rows[] = [
                'timetable_slot_id' => $first->id,
                'other_slot_id' => $second->id,
                'summary' => "Swap · {$first->schoolClass?->name}, {$at($first)} with {$at($second)} ({$first->subject?->name}, {$second->subject?->name}){$span}",
            ];
        } else {
            $lesson = $slot($data['slot_id']);
            $room = Room::whereKey($data['room_id'])->firstOrFail();

            if ($room->id === $lesson->room_id) {
                throw ValidationException::withMessages(['room_id' => __('The lesson is already in that room.')]);
            }

            $rows[] = [
                'timetable_slot_id' => $lesson->id,
                'room_id' => $room->id,
                'summary' => "Room · {$lesson->schoolClass?->name} {$lesson->subject?->name}, {$at($lesson)}, moved from ".($lesson->room->code ?? 'no room')." to {$room->code}{$span}",
            ];
        }

        DB::transaction(function () use ($request, $school, $term, $live, $data, $rows, $from, $until) {
            TimetableVersion::whereKey($live->id)->lockForUpdate()->firstOrFail();
            $this->guard($school, $term, $live, $data['kind'], $rows, $from, $until);

            foreach ($rows as $row) {
                $change = TimetableChange::create([
                    ...$row,
                    'school_id' => $school->id,
                    'timetable_version_id' => $live->id,
                    'kind' => $data['kind'],
                    'starts_on' => $from->toDateString(),
                    'ends_on' => $until->toDateString(),
                    'created_by' => $request->user()?->id,
                ]);

                AuditEvent::record($school, $request->user(), 'timetable_change', $change->id, $change->kind, ['summary' => $change->summary, 'from' => $change->starts_on->toDateString(), 'until' => $change->ends_on->toDateString()]);
            }
        });

        $this->notify('Change logged.');

        return back();
    }

    /**
     * Refuse a change that would put someone or somewhere in two places
     * at once on any day it covers, with what is already logged for that
     * day taken into account.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    protected function guard(School $school, Term $term, TimetableVersion $live, string $kind, array $rows, CarbonInterface $from, CarbonInterface $until): void
    {
        $asked = array_map(fn (array $row) => new TimetableChange([...$row, 'kind' => $kind, 'starts_on' => $from->toDateString(), 'ends_on' => $until->toDateString()]), $rows);
        $changes = $this->logged($live)->concat($asked);
        $published = TimetableVersion::publishedFor($term);
        $touched = array_values(array_filter(array_merge(...array_map(fn (array $row) => [$row['timetable_slot_id'], $row['other_slot_id'] ?? null], $rows))));

        for ($day = $from->copy(); $day->toDateString() <= $until->toDateString(); $day = $day->addDay()) {
            if (TimetableVersion::inForceOn($term, $day, $published)?->id !== $live->id) {
                continue;
            }

            $problem = (new TimetableDay($live, $school, $day, $changes))->problem($touched);

            if ($problem !== null) {
                throw ValidationException::withMessages(['change' => $problem]);
            }
        }
    }

    /**
     * The changes already made to a version, in the order they were logged.
     *
     * @return Collection<int, TimetableChange>
     */
    protected function logged(TimetableVersion $live): Collection
    {
        return $live->changes()->oldest()->orderBy('id')->get()->toBase();
    }

    /**
     * Who could stand in for a lesson: teachers free in that period,
     * those who teach the subject first.
     *
     * @return list<array{id: string, name: string, teaches: bool}>
     */
    protected function covers(TimetableVersion $live, TimetableDay $day, TimetableSlot $slot): array
    {
        $world = $live->world();
        $subjectTeachers = $world['lessons']->where('subject_id', $slot->subject_id)->pluck('staff_id')->filter()->all();

        return array_values($world['teachers']
            ->filter(fn (User $teacher) => $teacher->id !== $slot->staff_id
                && $day->isFree($teacher, $slot))
            ->map(fn (User $teacher) => [
                'id' => $teacher->id,
                'name' => $teacher->full_name,
                'teaches' => in_array($teacher->id, $subjectTeachers, true),
            ])
            ->sortByDesc('teaches')
            ->values()
            ->all());
    }

    /**
     * The day being changed: the one asked for when it is inside the
     * term, else today or the term's first day.
     */
    protected function date(string $value, Term $term): CarbonInterface
    {
        $date = rescue(fn () => $value !== '' ? Carbon::parse($value) : today(), today(), false);

        return $date->between($term->starts_on, $term->ends_on) ? $date : $term->starts_on->copy();
    }
}
