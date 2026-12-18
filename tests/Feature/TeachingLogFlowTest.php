<?php

use App\Enums\AcademicYearStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\SchemeStatus;
use App\Enums\SchoolCycle;
use App\Enums\TimetableStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Enrolment;
use App\Models\Level;
use App\Models\Period;
use App\Models\Room;
use App\Models\Scheme;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingLog;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\TimetableVersion;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Tuesday 7 October 2025, 10:50 in Douala, in the middle of P3: a
 * Mathematics teacher who teaches Form 5 A at P1 and P3 on Tuesdays and
 * P1 on Mondays, with an approved scheme of work of three sub-topics.
 *
 * @return array<string, mixed>
 */
function logWorld(): array
{
    test()->travelTo('2025-10-07 09:50:00');

    $school = School::create([
        'name' => 'Log Academy', 'code' => 'LOG', 'slug' => 'logs',
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala', 'school_days' => 31,
    ]);
    $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Teacher, 'full_name' => 'Peter Tanjong']);
    $other = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Teacher, 'full_name' => 'Ada Ndi']);
    $year = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2025/26',
        'starts_on' => '2025-09-01', 'ends_on' => '2026-07-31', 'status' => AcademicYearStatus::Current,
    ]);
    $term = Term::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'label' => 'Term 1', 'sequence' => 1,
        'starts_on' => '2025-09-01', 'ends_on' => '2025-12-19', 'week_count' => 16, 'is_current' => true,
    ]);
    $level = Level::create([
        'school_id' => $school->id, 'name' => 'Form 5', 'code' => 'F5', 'ordinal' => 5,
        'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false,
    ]);
    $room = Room::create(['school_id' => $school->id, 'code' => 'A4', 'name' => 'A4', 'capacity' => 45, 'kind' => 'classroom']);
    $class = SchoolClass::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'level_id' => $level->id,
        'name' => 'Form 5 A', 'capacity' => 45, 'home_room_id' => $room->id,
    ]);
    $subject = Subject::create([
        'school_id' => $school->id, 'code' => 'MAT', 'name' => 'Mathematics',
        'department' => 'Sciences', 'weekly_periods' => 5, 'coefficient' => 4,
    ]);
    $classSubject = ClassSubject::create([
        'school_id' => $school->id, 'school_class_id' => $class->id,
        'subject_id' => $subject->id, 'staff_id' => $teacher->id, 'weekly_periods' => 5,
    ]);
    $student = Student::create([
        'school_id' => $school->id, 'admission_no' => 'LOG-25-0001', 'full_name' => 'Achu Brandon', 'gender' => 'male',
        'date_of_birth' => '2010-01-01', 'guardian_name' => 'G', 'guardian_phone' => '+237670000001', 'admitted_on' => '2025-09-01',
    ]);
    Enrolment::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'school_class_id' => $class->id, 'status' => EnrolmentStatus::Enrolled]);

    $version = TimetableVersion::create(['school_id' => $school->id, 'term_id' => $term->id, 'number' => 1, 'status' => TimetableStatus::Live]);
    $slots = [];

    foreach ([['P1', '08:00', '08:45', 1], ['P3', '10:40', '11:25', 1], ['P1', '08:00', '08:45', 0]] as $index => [$label, $from, $to, $weekday]) {
        $period = Period::firstOrCreate(
            ['school_id' => $school->id, 'label' => $label],
            ['ordinal' => $index + 1, 'starts_at' => $from, 'ends_at' => $to, 'is_break' => false],
        );
        $slots[] = TimetableSlot::create([
            'school_id' => $school->id, 'term_id' => $term->id, 'timetable_version_id' => $version->id,
            'school_class_id' => $class->id, 'period_id' => $period->id, 'subject_id' => $subject->id,
            'staff_id' => $teacher->id, 'room_id' => $room->id, 'weekday' => $weekday,
        ]);
    }

    $scheme = Scheme::create(['school_id' => $school->id, 'term_id' => $term->id, 'class_subject_id' => $classSubject->id, 'status' => SchemeStatus::Approved]);

    foreach (['6.4 The quotient rule', '6.5 Implicit differentiation', '6.6 Rates of change'] as $position => $name) {
        $scheme->items()->create(['topic' => '6 · Differentiation', 'name' => $name, 'week' => 5 + $position, 'periods' => 2, 'position' => $position + 1]);
    }

    [$tuesdayFirst, $tuesdayThird, $monday] = $slots;

    return compact('school', 'teacher', 'other', 'term', 'scheme', 'tuesdayFirst', 'tuesdayThird', 'monday');
}

test('the teaching log shows today’s lessons, earlier ones still to log, and the lesson due now', function () {
    $world = logWorld();

    $this->actingAs($world['teacher'])
        ->get('http://logs.ekol.test/teaching-log')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/teaching-log')
            ->has('today', 2)
            ->where('today.0.period', 'P1')
            ->where('today.0.state', 'due')
            ->where('today.1.now', true)
            ->has('waiting', 1)
            ->where('waiting.0.date', '2025-10-06')
            ->where('due.period', 'P3')
            ->where('due.date', '2025-10-07')
            ->where('counts.taught', 18)
            ->where('counts.logged', 0)
            ->where('scheme.total', 3)
            ->where('logBadge', 3));

    $this->get('http://logs.ekol.test/dashboard')
        ->assertInertia(fn (Assert $page) => $page->component('teacher/today')->has('toLog', 3));
});

test('a teacher drafts a log, submits it, and the scheme ticks what was fully covered', function () {
    $world = logWorld();
    $slot = $world['tuesdayThird'];
    $url = "http://logs.ekol.test/teaching-log/{$slot->id}/2025-10-07";
    [$quotient, $implicit] = $world['scheme']->items->sortBy('position')->values()->all();

    $this->actingAs($world['teacher'])
        ->put($url, ['topic' => '', 'items' => [['id' => $quotient->id, 'coverage' => 'full'], ['id' => $implicit->id, 'coverage' => 'partly']]])
        ->assertSessionHasNoErrors();

    $log = TeachingLog::where('timetable_slot_id', $slot->id)->firstOrFail();
    expect($log->submitted_at)->toBeNull()
        ->and($log->items)->toHaveCount(2)
        ->and($quotient->fresh()->taught_on)->toBeNull();

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/log-lesson')
            ->where('editable', true)
            ->where('lesson.class', 'Form 5 A')
            ->has('log.items', 2)
            ->has('options', 3));

    $this->put($url, ['topic' => '', 'items' => [['id' => $quotient->id, 'coverage' => 'full']], 'submit' => true])
        ->assertSessionHasErrors('topic');
    $this->put($url, ['topic' => 'Finished 6.4, started 6.5.', 'items' => [], 'submit' => true])
        ->assertSessionHasErrors('items');

    $this->put($url, [
        'topic' => 'Finished 6.4, started 6.5.',
        'notes' => 'Q4–Q7 of the past paper.',
        'items' => [['id' => $quotient->id, 'coverage' => 'full'], ['id' => $implicit->id, 'coverage' => 'partly']],
        'submit' => true,
    ])->assertSessionHasNoErrors()->assertRedirect('http://logs.ekol.test/teaching-log');

    expect($log->fresh()->submitted_at)->not->toBeNull()
        ->and($quotient->fresh()->taught_on->toDateString())->toBe('2025-10-07')
        ->and($implicit->fresh()->taught_on)->toBeNull();

    $this->put($url, ['topic' => 'Rewritten', 'submit' => false])->assertSessionHasErrors('log');
    expect($log->fresh()->topic)->toBe('Finished 6.4, started 6.5.');

    $this->post("{$url}/corrections", ['note' => ''])->assertSessionHasErrors('note');
    $this->post("{$url}/corrections", ['note' => 'Homework was Q4–Q6, not Q7.'])->assertSessionHasNoErrors();
    expect($log->corrections()->pluck('note')->all())->toBe(['Homework was Q4–Q6, not Q7.']);

    $this->get('http://logs.ekol.test/teaching-log')
        ->assertInertia(fn (Assert $page) => $page
            ->where('today.1.state', 'logged')
            ->where('counts.logged', 1)
            ->where('entries.0.submitted', true)
            ->where('entries.0.corrections', 1)
            ->where('logBadge', 2));
});

test('a lesson can be logged only by its teacher, from when it starts until 48 hours after it ends', function () {
    $world = logWorld();
    $first = "http://logs.ekol.test/teaching-log/{$world['tuesdayFirst']->id}/2025-10-07";

    $this->actingAs($world['other'])->get($first)->assertNotFound();
    $this->actingAs($world['teacher'])->put($first, ['topic' => 'Draft'])->assertSessionHasNoErrors();

    $monday = "http://logs.ekol.test/teaching-log/{$world['monday']->id}/2025-10-06";
    $item = $world['scheme']->items->first();

    $this->travelTo('2025-10-09 07:40:00');
    $this->put($first, ['topic' => 'Still in time', 'items' => [['id' => $item->id, 'coverage' => 'partly']], 'submit' => true])
        ->assertSessionHasNoErrors();
    $this->put($monday, ['topic' => 'Too late'])->assertNotFound();

    $this->travelTo('2025-10-13 09:00:00');
    $this->get($first)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('editable', false)->where('log.topic', 'Still in time'));
    $this->get($monday)->assertNotFound();
});
