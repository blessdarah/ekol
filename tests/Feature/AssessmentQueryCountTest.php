<?php

use App\Enums\AcademicYearStatus;
use App\Enums\AssessmentKind;
use App\Enums\AssessmentState;
use App\Enums\EnrolmentStatus;
use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\AssessmentPlan;
use App\Models\AssessmentSubject;
use App\Models\ClassSubject;
use App\Models\Enrolment;
use App\Models\Level;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A school with one assessment and the given number of classes, each
 * with one student and Mathematics taught by the same teacher.
 *
 * @return array<string, mixed>
 */
function busyWorld(int $classes = 1): array
{
    test()->travelTo('2025-10-01 09:00:00');

    $school = School::create([
        'name' => 'Busy Academy', 'code' => 'BUSY', 'slug' => 'busy',
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Admin]);
    $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Teacher]);
    $year = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2025/26', 'starts_on' => '2025-09-01', 'ends_on' => '2026-07-31',
        'status' => AcademicYearStatus::Current,
    ]);
    AcademicYear::create([
        'school_id' => $school->id, 'label' => '2026/27', 'starts_on' => '2026-09-01', 'ends_on' => '2027-07-31',
        'status' => AcademicYearStatus::Planned,
    ]);
    $term = Term::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'label' => 'Term 1', 'sequence' => 1,
        'starts_on' => '2025-09-01', 'ends_on' => '2025-12-19', 'week_count' => 16, 'is_current' => true,
    ]);
    [$level] = array_map(fn (int $ordinal) => Level::create([
        'school_id' => $school->id, 'name' => "Form {$ordinal}", 'code' => "F{$ordinal}", 'ordinal' => $ordinal,
        'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false,
    ]), [1, 2]);
    $subject = Subject::create([
        'school_id' => $school->id, 'code' => 'MAT', 'name' => 'Mathematics', 'department' => 'General',
        'weekly_periods' => 4, 'coefficient' => 4,
    ]);
    $plan = AssessmentPlan::create([
        'school_id' => $school->id, 'term_id' => $term->id, 'name' => 'Sequence 1', 'kind' => AssessmentKind::Sequence,
        'state' => AssessmentState::MarksOpen, 'level_ids' => [$level->id],
        'window_starts_on' => '2025-09-15', 'window_ends_on' => '2025-10-08',
    ]);
    $world = compact('school', 'admin', 'teacher', 'year', 'term', 'level', 'subject', 'plan');

    foreach (range(1, $classes) as $number) {
        busyClass($world, $number);
    }

    $plan->sync();

    return $world;
}

/**
 * @param  array<string, mixed>  $world
 */
function busyClass(array $world, int $number): SchoolClass
{
    $class = SchoolClass::create([
        'school_id' => $world['school']->id, 'academic_year_id' => $world['year']->id,
        'level_id' => $world['level']->id, 'name' => "Form 1 {$number}", 'capacity' => 40,
    ]);
    ClassSubject::create([
        'school_id' => $world['school']->id, 'school_class_id' => $class->id, 'subject_id' => $world['subject']->id,
        'staff_id' => $world['teacher']->id, 'weekly_periods' => 4,
    ]);

    foreach ([EnrolmentStatus::Enrolled, EnrolmentStatus::Left] as $status) {
        $student = Student::create([
            'school_id' => $world['school']->id, 'admission_no' => "BUSY-{$number}-{$status->value}", 'full_name' => "Student {$number}",
            'gender' => 'male', 'date_of_birth' => '2013-01-01', 'guardian_name' => 'G', 'guardian_phone' => '+237670000000', 'admitted_on' => '2025-09-01',
        ]);
        Enrolment::create(['student_id' => $student->id, 'academic_year_id' => $world['year']->id, 'school_class_id' => $class->id, 'status' => $status]);
    }

    return $class;
}

/**
 * The SQL a page runs.
 *
 * @return list<string>
 */
function pageQueries(User $user, string $path): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->actingAs($user)->get("http://busy.ekol.test/{$path}")->assertOk();
    DB::disableQueryLog();

    return array_column(DB::getQueryLog(), 'query');
}

test('lists run the same number of queries however many classes there are', function (string $path, bool $published) {
    $world = busyWorld();
    $user = $path === 'assessments/sheets' ? $world['teacher'] : $world['admin'];

    if ($published) {
        $world['plan']->moveTo(AssessmentState::Published);
        $path .= "?term={$world['term']->id}";
    }

    pageQueries($user, $path);
    $one = count(pageQueries($user, $path));

    foreach ([2, 3, 4] as $number) {
        busyClass($world, $number);
    }

    $world['plan']->moveTo(AssessmentState::MarksOpen);
    $world['plan']->sync();
    $world['plan']->moveTo($published ? AssessmentState::Published : AssessmentState::MarksOpen);

    expect(count(pageQueries($user, $path)))->toBe($one);
})->with([
    'mark sheets' => ['assessments/sheets', false],
    'report cards' => ['assessments/reports', true],
]);

test('lists count the students of each class, not those who left', function () {
    $world = busyWorld(2);

    $this->actingAs($world['teacher'])->get('http://busy.ekol.test/assessments/sheets')
        ->assertInertia(fn (Assert $page) => $page->has('sheets', 2)->where('sheets.0.students', 1)->where('sheets.1.students', 1));

    $world['plan']->moveTo(AssessmentState::Published);

    $this->actingAs($world['admin'])->get("http://busy.ekol.test/assessments/reports?term={$world['term']->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('classes.0.pupils', 1)->where('classes.0.undecided', 1)
            ->where('classes.1.pupils', 1)->where('classes.1.undecided', 1));
});

test('marks progress writes only when a class, a subject or a teacher changed', function () {
    $world = busyWorld();
    $writes = fn () => array_values(array_filter(
        pageQueries($world['admin'], 'assessments/progress'),
        fn (string $sql) => preg_match('/^(insert|update|delete)\b.*\bassessment/i', $sql) === 1,
    ));

    expect($writes())->toBe([]);

    $replacement = User::factory()->create(['school_id' => $world['school']->id, 'role' => UserRole::Teacher]);
    ClassSubject::query()->update(['staff_id' => $replacement->id]);
    busyClass($world, 2);

    expect($writes())->not->toBe([])
        ->and(AssessmentSubject::count())->toBe(2)
        ->and(AssessmentSubject::pluck('examiner_id')->sort()->values()->all())->toBe(collect([$replacement->id, $world['teacher']->id])->sort()->values()->all())
        ->and($writes())->toBe([]);
});

test('pages share only who is signed in, not the whole account', function () {
    $world = busyWorld();

    $this->actingAs($world['admin'])->get('http://busy.ekol.test/assessments/progress')
        ->assertInertia(fn (Assert $page) => $page->where('auth.user', $world['admin']->only(['id', 'full_name', 'email'])));
});
