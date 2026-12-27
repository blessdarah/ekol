<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Http\Requests\TeachingLogs\AddLogCorrectionRequest;
use App\Http\Requests\TeachingLogs\SaveTeachingLogRequest;
use App\Http\SchoolContext;
use App\Http\TeachingLogPageData;
use App\Models\Attendance;
use App\Models\Scheme;
use App\Models\SchemeItem;
use App\Models\School;
use App\Models\TeachingLog;
use App\Models\TeachingLogCorrection;
use App\Models\TeachingLogItem;
use App\Models\TimetableSlot;
use App\Models\TimetableVersion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A teacher's teaching log: one entry per lesson taught, saying what
 * was actually covered. It is separate from the register: attendance
 * says who was there, the log says what was taught.
 */
class TeachingLogController extends Controller
{
    public function __construct(SchoolContext $schoolContext, protected TeachingLogPageData $page)
    {
        parent::__construct($schoolContext);
    }

    /**
     * Today's lessons and whether each is logged, earlier lessons still
     * to log, recent entries, and the scheme of work of the lesson due.
     */
    public function index(Request $request): Response
    {
        $school = $this->schoolContext->school();
        $teacher = $this->user($request);
        $term = $this->schoolContext->term();
        $now = now($school->timezone);
        $lessons = $term ? TeachingLog::recentLessons($teacher, $school, $term, $now) : [];
        $logs = $this->page->logsFor($lessons);
        $registers = Attendance::whereIn('timetable_slot_id', array_map(fn (array $lesson) => $lesson['slot']->id, $lessons))
            ->whereDate('date', '>=', $now->copy()->subDays(2)->toDateString())
            ->get(['timetable_slot_id', 'date'])
            ->map(fn (Attendance $row) => $row->timetable_slot_id.'|'.$row->date->toDateString())
            ->unique()
            ->all();
        $today = $now->toDateString();

        $cards = array_map(function (array $lesson) use ($logs, $registers, $now, $teacher) {
            $key = $lesson['slot']->id.'|'.$lesson['date'];
            $log = $logs[$key] ?? null;

            return [
                ...$this->page->lessonSummary($lesson['slot'], $lesson['date'], $teacher),
                'state' => match (true) {
                    $log?->isSubmitted() === true => 'logged',
                    $now->lt($lesson['starts']) => 'later',
                    ! TeachingLog::isOpen($lesson['starts'], $lesson['ends'], $now) => 'closed',
                    $log !== null => 'draft',
                    default => 'due',
                },
                'now' => $now->between($lesson['starts'], $lesson['ends']),
                'logged_at' => $log?->submitted_at?->setTimezone($now->getTimezone())->format('H:i'),
                'covered' => $log ? $this->page->coveredLine($log) : null,
                'attendance' => in_array($key, $registers, true),
                'closes_at' => $lesson['ends']->addHours(TeachingLog::WINDOW_HOURS)->toIso8601String(),
            ];
        }, $lessons);

        $todayCards = array_values(array_filter($cards, fn (array $card) => $card['date'] === $today));
        $waiting = array_values(array_filter($cards, fn (array $card) => $card['date'] !== $today && in_array($card['state'], ['due', 'draft'], true)));
        $due = collect($todayCards)->first(fn (array $card) => $card['now'] && in_array($card['state'], ['due', 'draft'], true))
            ?? collect($todayCards)->first(fn (array $card) => in_array($card['state'], ['due', 'draft'], true))
            ?? $waiting[0] ?? null;
        $focus = $due ?? collect($todayCards)->first(fn (array $card) => $card['state'] === 'later') ?? $todayCards[0] ?? null;
        $focusSlot = $focus ? collect($lessons)->first(fn (array $lesson) => $lesson['slot']->id === $focus['slot'])['slot'] ?? null : null;

        $entries = $term
            ? TeachingLog::where('staff_id', $teacher->id)
                ->whereHas('timetableSlot', fn ($query) => $query->where('term_id', $term->id))
                ->with(['timetableSlot.schoolClass:id,name', 'timetableSlot.subject:id,name', 'timetableSlot.room:id,code', 'timetableSlot.period', 'items.schemeItem'])
                ->withCount('corrections')
                ->orderByDesc('date')
                ->orderByDesc('created_at')
                ->limit(30)
                ->get()
            : collect();

        return Inertia::render('teacher/teaching-log', [
            'term' => $term ? ['label' => $term->label, 'week' => Scheme::currentWeek($term), 'weeks' => $term->week_count] : null,
            'hasTimetable' => $term !== null && TimetableVersion::inForceOn($term, $now) !== null,
            'coverage' => $this->page->coverage($teacher, $term),
            'today' => $todayCards,
            'waiting' => $waiting,
            'due' => $due,
            'entries' => $entries->map(fn (TeachingLog $log) => [
                ...$this->page->lessonSummary($log->timetableSlot, $log->date->toDateString(), $teacher),
                'covered' => $this->page->coveredLine($log),
                'submitted' => $log->isSubmitted(),
                'corrections' => (int) $log->corrections_count,
            ])->values(),
            'counts' => [
                'logged' => $term ? TeachingLog::where('staff_id', $teacher->id)->whereNotNull('submitted_at')->whereHas('timetableSlot', fn ($query) => $query->where('term_id', $term->id))->count() : 0,
                'taught' => $term ? $this->page->lessonsTaught($teacher, $school, $term, $now) : 0,
            ],
            'scheme' => $focusSlot ? $this->page->schemeSummary(TeachingLog::schemeFor($focusSlot), $term) : null,
        ]);
    }

    /**
     * One lesson's log: written while it is open, read once submitted,
     * with corrections after that.
     */
    public function show(Request $request, string $slot, string $date): Response
    {
        $school = $this->schoolContext->school();
        $teacher = $this->user($request);
        $now = now($school->timezone);
        [$target, $lesson, $log] = $this->find($teacher, $school, $slot, $date, $now);
        $target->loadMissing('schoolClass.level');
        $scheme = TeachingLog::schemeFor($target);
        $editable = $lesson !== null
            && TeachingLog::isOpen($lesson['starts'], $lesson['ends'], $now)
            && ! $log?->isSubmitted();
        $chosen = $log ? $log->items->pluck('coverage', 'scheme_item_id') : collect();
        $earlier = $scheme
            ? TeachingLogItem::whereIn('scheme_item_id', $scheme->items->modelKeys())
                ->when($log, fn ($query) => $query->where('teaching_log_id', '!=', $log->id))
                ->whereHas('teachingLog', fn ($query) => $query->whereNotNull('submitted_at'))
                ->pluck('scheme_item_id')
                ->unique()
                ->all()
            : [];
        $register = Attendance::where('timetable_slot_id', $target->id)->whereDate('date', $date)->get();

        return Inertia::render('teacher/log-lesson', [
            'lesson' => [
                ...$this->page->lessonSummary($target, $date, $teacher),
                'date_label' => CarbonImmutable::parse($date)->translatedFormat('D j M'),
                'teacher' => $target->staff?->full_name,
                'class_teacher' => (bool) $target->schoolClass?->hasClassTeacher(),
                'today' => $date === $now->toDateString(),
            ],
            'attendance' => $register->isEmpty() ? null : [
                'present' => $register->where('status', AttendanceStatus::Present)->count(),
                'absent' => $register->whereIn('status', [AttendanceStatus::Absent, AttendanceStatus::Excused])->count(),
                'late' => $register->where('status', AttendanceStatus::Late)->count(),
                'marked_at' => $register->max('marked_at')?->setTimezone($school->timezone)->format('H:i'),
            ],
            'log' => $log ? [
                'topic' => $log->topic,
                'notes' => $log->notes,
                'items' => $log->items->map(fn (TeachingLogItem $item) => ['id' => $item->scheme_item_id, 'coverage' => $item->coverage])->values(),
                'submitted_at' => $log->submitted_at?->setTimezone($school->timezone)->format('Y-m-d H:i'),
                'saved_at' => $log->updated_at->setTimezone($school->timezone)->format('H:i'),
                'corrections' => $log->corrections()->with('user:id,full_name')->get()->map(fn (TeachingLogCorrection $correction) => [
                    'note' => $correction->note,
                    'by' => $correction->user?->full_name,
                    'at' => $correction->created_at->setTimezone($school->timezone)->format('Y-m-d H:i'),
                ])->values(),
            ] : null,
            'scheme' => $this->page->schemeSummary($scheme, $target->term),
            'options' => $scheme
                ? $scheme->items
                    ->filter(fn (SchemeItem $item) => $item->taught_on === null || $chosen->has($item->id))
                    ->map(fn (SchemeItem $item) => [
                        'id' => $item->id,
                        'topic' => $item->topic,
                        'label' => $item->label(),
                        'week' => $item->week,
                        'periods' => $item->periods,
                        'taught_on' => $item->taught_on?->toDateString(),
                        'started' => in_array($item->id, $earlier, true),
                    ])
                    ->values()
                : [],
            'editable' => $editable,
            'closesAt' => $lesson ? $lesson['ends']->addHours(TeachingLog::WINDOW_HOURS)->toIso8601String() : null,
        ]);
    }

    /**
     * Save the log as a draft, or submit it.
     */
    public function save(SaveTeachingLogRequest $request, string $slot, string $date): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $teacher = $this->user($request);
        $now = now($school->timezone);
        [$target, $lesson, $log] = $this->find($teacher, $school, $slot, $date, $now);

        if ($lesson === null || ! TeachingLog::isOpen($lesson['starts'], $lesson['ends'], $now)) {
            throw ValidationException::withMessages(['log' => __('This lesson can no longer be logged. A log can be written up to 48 hours after the lesson.')]);
        }

        if ($log?->isSubmitted()) {
            throw ValidationException::withMessages(['log' => __('This log is submitted. Add a correction instead.')]);
        }

        $data = $request->validated();
        $scheme = TeachingLog::schemeFor($target);
        $allowed = $scheme ? $scheme->items->modelKeys() : [];
        $items = collect($request->coveredItems())->filter(fn (array $item) => in_array($item['id'], $allowed, true))->values();
        $topic = trim((string) ($data['topic'] ?? ''));
        $submit = (bool) ($data['submit'] ?? false);

        if ($submit) {
            $missing = [];

            if ($topic === '') {
                $missing['topic'] = __('Say what you actually covered.');
            }

            if ($items->isEmpty() && $scheme !== null && $scheme->items->isNotEmpty()) {
                $missing['items'] = __('Tick the sub-topics you covered, fully or in part.');
            }

            if ($missing !== []) {
                throw ValidationException::withMessages($missing);
            }
        }

        DB::transaction(function () use ($log, $target, $date, $teacher, $topic, $data, $items, $submit) {
            $log ??= new TeachingLog(['timetable_slot_id' => $target->id, 'date' => $date]);
            $log->fill([
                'staff_id' => $teacher->id,
                'topic' => $topic === '' ? null : $topic,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            ]);
            $log->save();
            $log->touch();

            $log->items()->whereNotIn('scheme_item_id', $items->pluck('id'))->delete();

            foreach ($items as $item) {
                $log->items()->updateOrCreate(['scheme_item_id' => $item['id']], ['coverage' => $item['coverage']]);
            }

            if ($submit) {
                $log->submit();
            }
        });

        if ($submit) {
            $this->notify('Lesson logged.');

            return to_route('teaching-log');
        }

        return back();
    }

    /**
     * Add a dated correction to a submitted log.
     */
    public function correct(AddLogCorrectionRequest $request, string $slot, string $date): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $teacher = $this->user($request);
        [, , $log] = $this->find($teacher, $school, $slot, $date, now($school->timezone));

        if (! $log?->isSubmitted()) {
            throw ValidationException::withMessages(['note' => __('Only a submitted log takes corrections.')]);
        }

        $log->corrections()->create(['user_id' => $teacher->id, 'note' => trim((string) $request->validated('note'))]);
        $this->notify('Correction added.');

        return back();
    }

    protected function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * The lesson on the teacher's timetable for that date, and its log.
     * A lesson outside the window can still be read when the teacher
     * logged it.
     *
     * @return array{0: TimetableSlot, 1: array{slot: TimetableSlot, date: string, starts: CarbonImmutable, ends: CarbonImmutable}|null, 2: TeachingLog|null}
     */
    protected function find(User $teacher, School $school, string $slot, string $date, CarbonInterface $now): array
    {
        $term = $this->schoolContext->term();
        $lesson = $term
            ? collect(TeachingLog::recentLessons($teacher, $school, $term, $now))
                ->first(fn (array $candidate) => $candidate['slot']->id === $slot && $candidate['date'] === $date && $now->gte($candidate['starts']))
            : null;
        $log = TeachingLog::where('timetable_slot_id', $slot)
            ->whereDate('date', $date)
            ->with('items')
            ->first();

        if ($lesson === null && $log?->staff_id !== $teacher->id) {
            abort(404);
        }

        if ($log && $log->staff_id !== null && $log->staff_id !== $teacher->id) {
            abort(403);
        }

        $target = $lesson['slot'] ?? TimetableSlot::where('school_id', $school->id)
            ->whereKey($slot)
            ->with(['schoolClass:id,name,level_id', 'subject:id,name', 'room:id,code', 'period'])
            ->firstOrFail();
        $target->loadMissing(['staff:id,full_name', 'term']);

        return [$target, $lesson, $log];
    }
}
