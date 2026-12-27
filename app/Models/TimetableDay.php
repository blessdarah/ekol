<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * What the live timetable comes to on one date, once the covers, swaps
 * and room changes logged for that date are applied: which lessons take
 * place, in which period, with whom and where.
 */
class TimetableDay
{
    /**
     * @var array<string, array{slot: TimetableSlot, weekday: int, period_id: string, staff_id: string|null, room_id: string|null}>
     */
    protected array $lessons = [];

    protected int $weekday;

    /**
     * @param  Collection<int, TimetableChange>  $changes  in the order they were logged
     */
    public function __construct(protected TimetableVersion $version, protected School $school, CarbonInterface $day, Collection $changes)
    {
        $this->weekday = $day->dayOfWeekIso - 1;

        foreach ($version->slots as $slot) {
            $this->lessons[$slot->id] = [
                'slot' => $slot,
                'weekday' => $slot->weekday,
                'period_id' => $slot->period_id,
                'staff_id' => $slot->staff_id,
                'room_id' => $slot->room_id,
            ];
        }

        $date = $day->toDateString();

        foreach ($changes as $change) {
            if ($change->starts_on->toDateString() <= $date && $change->ends_on->toDateString() >= $date) {
                $this->apply($change);
            }
        }
    }

    protected function apply(TimetableChange $change): void
    {
        $id = $change->timetable_slot_id;

        if (! isset($this->lessons[$id])) {
            return;
        }

        if ($change->kind === 'cover') {
            $this->lessons[$id]['staff_id'] = $change->staff_id;
        } elseif ($change->kind === 'room') {
            $this->lessons[$id]['room_id'] = $change->room_id;
        } elseif (isset($this->lessons[(string) $change->other_slot_id])) {
            $other = (string) $change->other_slot_id;
            $first = $this->lessons[$id];
            $second = $this->lessons[$other];

            $this->lessons[$id] = [...$first, 'weekday' => $second['weekday'], 'period_id' => $second['period_id']];
            $this->lessons[$other] = [...$second, 'weekday' => $first['weekday'], 'period_id' => $first['period_id']];
        }
    }

    /**
     * Why the given lessons cannot take place as this day has them, or
     * null when they can: someone or somewhere is used twice in the
     * period, the teacher does not work then, or the room is closed.
     *
     * @param  list<string>  $slotIds
     */
    public function problem(array $slotIds): ?string
    {
        foreach ($slotIds as $slotId) {
            $lesson = $this->lessons[$slotId] ?? null;

            if (! $lesson || $lesson['weekday'] !== $this->weekday) {
                continue;
            }

            $period = $this->version->world()['periods']->firstWhere('id', $lesson['period_id']);
            $when = TimetableVersion::WEEKDAYS[$this->weekday].' '.$period?->label;
            $others = $this->others($slotId, $lesson['period_id']);

            if ($others->contains(fn (array $other) => $other['slot']->school_class_id === $lesson['slot']->school_class_id)) {
                return __('The class already has a lesson on :when.', ['when' => $when]);
            }

            if ($lesson['staff_id'] !== null) {
                $teacher = User::where('school_id', $this->school->id)->whereKey($lesson['staff_id'])->first();

                if ($others->contains('staff_id', $lesson['staff_id'])) {
                    return __(':full_name already teaches on :when.', ['full_name' => $teacher?->full_name, 'when' => $when]);
                }

                if ($teacher && $period && ! TimetableVersion::teacherWorks($teacher, $this->school, $this->weekday, $period, $this->version->world()['periods'])) {
                    return __(':full_name does not work on :when, by the staff record.', ['full_name' => $teacher->full_name, 'when' => $when]);
                }
            }

            if ($lesson['room_id'] !== null) {
                $room = $this->version->world()['rooms']->get($lesson['room_id']);

                if ($others->contains('room_id', $lesson['room_id'])) {
                    return __(':code is already booked on :when.', ['code' => $room?->code, 'when' => $when]);
                }

                if ($room && ! TimetableVersion::roomOpen($room, $this->weekday, $lesson['period_id'])) {
                    return __(':code is closed on :when.', ['code' => $room->code, 'when' => $when]);
                }
            }
        }

        return null;
    }

    /**
     * Whether a teacher is free, and at work, in the period a lesson is
     * taught this day.
     */
    public function isFree(User $teacher, TimetableSlot $slot): bool
    {
        $lesson = $this->lessons[$slot->id] ?? null;
        $period = $lesson ? $this->version->world()['periods']->firstWhere('id', $lesson['period_id']) : null;

        return $lesson !== null && $period !== null
            && ! $this->others($slot->id, $lesson['period_id'])->contains('staff_id', $teacher->id)
            && TimetableVersion::teacherWorks($teacher, $this->school, $this->weekday, $period, $this->version->world()['periods']);
    }

    /**
     * The other lessons of this day in the same period.
     *
     * @return Collection<string, array{slot: TimetableSlot, weekday: int, period_id: string, staff_id: string|null, room_id: string|null}>
     */
    protected function others(string $slotId, string $periodId): Collection
    {
        return collect($this->lessons)->filter(fn (array $other, string $id) => $id !== $slotId
            && $other['weekday'] === $this->weekday
            && $other['period_id'] === $periodId);
    }
}
