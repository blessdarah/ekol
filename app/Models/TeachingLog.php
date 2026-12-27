<?php

namespace App\Models;

use App\Enums\SchemeStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * What was actually taught in one lesson: one log per lesson on the
 * timetable and date, written by the teacher who took it. It stays a
 * draft until submitted; then it is locked, the scheme of work
 * sub-topics it fully covered are ticked, and any later change is a
 * dated correction.
 *
 * @property string $id
 * @property string $timetable_slot_id
 * @property string|null $staff_id
 * @property Carbon $date
 * @property string|null $topic what the teacher says they covered
 * @property string|null $notes notes and homework
 * @property Carbon|null $submitted_at
 * @property Carbon $updated_at
 */
class TeachingLog extends Model
{
    use HasUuids;

    /** A lesson can be logged until this long after it ends. */
    public const int WINDOW_HOURS = 48;

    protected $fillable = [
        'timetable_slot_id',
        'staff_id',
        'date',
        'topic',
        'started_at',
        'ended_at',
        'notes',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * A teacher's lessons today and on the two school days' worth of
     * dates before it, with when each starts and ends in the school's
     * time: every lesson a log can still be written for, and today's
     * lessons still to come.
     *
     * @return list<array{slot: TimetableSlot, date: string, starts: CarbonImmutable, ends: CarbonImmutable}>
     */
    public static function recentLessons(User $teacher, School $school, Term $term, CarbonInterface $now): array
    {
        $published = TimetableVersion::publishedFor($term);

        if ($published->isEmpty()) {
            return [];
        }

        $today = CarbonImmutable::parse($now->toDateString(), $school->timezone);
        $lessons = [];

        for ($back = 2; $back >= 0; $back--) {
            $day = $today->subDays($back);
            $date = $day->toDateString();

            if ($date < $term->starts_on->toDateString() || $date > $term->ends_on->toDateString()) {
                continue;
            }

            if (($school->school_days & (1 << ($day->dayOfWeekIso - 1))) === 0) {
                continue;
            }

            $version = TimetableVersion::inForceOn($term, $day, $published);

            if (! $version) {
                continue;
            }

            foreach (TimetableSlot::lessonsOn($teacher, $school, $version, $day) as $slot) {
                if (! $slot->period) {
                    continue;
                }

                $lessons[] = [
                    'slot' => $slot,
                    'date' => $date,
                    'starts' => CarbonImmutable::parse("{$date} {$slot->period->starts_at}", $school->timezone),
                    'ends' => CarbonImmutable::parse("{$date} {$slot->period->ends_at}", $school->timezone),
                ];
            }
        }

        return $lessons;
    }

    /**
     * Whether a log can be written now for a lesson: once it has
     * started, until the window after it ends closes.
     */
    public static function isOpen(CarbonInterface $starts, CarbonInterface $ends, CarbonInterface $now): bool
    {
        return $now->gte($starts) && $now->lte($ends->copy()->addHours(self::WINDOW_HOURS));
    }

    /**
     * Lessons a teacher has taught and can still log but has not
     * submitted, for the sidebar and the day page.
     *
     * @return list<array{slot: TimetableSlot, date: string, starts: CarbonImmutable, ends: CarbonImmutable}>
     */
    public static function waitingFor(User $teacher, School $school, ?Term $term, CarbonInterface $now): array
    {
        if (! $term) {
            return [];
        }

        $lessons = array_values(array_filter(
            static::recentLessons($teacher, $school, $term, $now),
            fn (array $lesson) => static::isOpen($lesson['starts'], $lesson['ends'], $now),
        ));
        $submitted = static::submittedKeys(array_map(fn (array $lesson) => $lesson['slot']->id, $lessons));

        return array_values(array_filter(
            $lessons,
            fn (array $lesson) => ! in_array($lesson['slot']->id.'|'.$lesson['date'], $submitted, true),
        ));
    }

    /**
     * "slot|date" for the submitted logs of some lessons.
     *
     * @param  list<string>  $slotIds
     * @return list<string>
     */
    public static function submittedKeys(array $slotIds): array
    {
        return array_values(static::whereIn('timetable_slot_id', $slotIds)
            ->whereNotNull('submitted_at')
            ->get(['timetable_slot_id', 'date'])
            ->map(fn (self $log) => $log->timetable_slot_id.'|'.$log->date->toDateString())
            ->all());
    }

    /**
     * The scheme of work for the class and subject a lesson teaches,
     * this term.
     */
    public static function schemeFor(TimetableSlot $slot): ?Scheme
    {
        if (! $slot->subject_id) {
            return null;
        }

        return Scheme::where('term_id', $slot->term_id)
            ->whereHas('classSubject', fn ($query) => $query
                ->where('school_class_id', $slot->school_class_id)
                ->where('subject_id', $slot->subject_id))
            ->with(['items', 'classSubject.subject:id,name', 'classSubject.schoolClass:id,name'])
            ->first();
    }

    /**
     * Lock the log and tick in the scheme the sub-topics it fully
     * covered, dated the day of the lesson. One covered in part stays
     * to teach.
     */
    public function submit(): void
    {
        DB::transaction(function () {
            $this->update(['submitted_at' => now()]);

            $covered = $this->items()->where('coverage', TeachingLogItem::FULL)->pluck('scheme_item_id');

            SchemeItem::whereIn('id', $covered)
                ->whereNull('taught_on')
                ->whereHas('scheme', fn ($query) => $query->where('status', '!=', SchemeStatus::Closed))
                ->update(['taught_on' => $this->date->toDateString()]);
        });
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * @return BelongsTo<TimetableSlot, $this>
     */
    public function timetableSlot(): BelongsTo
    {
        return $this->belongsTo(TimetableSlot::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    /**
     * @return HasMany<TeachingLogItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TeachingLogItem::class);
    }

    /**
     * @return HasMany<TeachingLogCorrection, $this>
     */
    public function corrections(): HasMany
    {
        return $this->hasMany(TeachingLogCorrection::class)->orderBy('created_at');
    }
}
