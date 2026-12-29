<?php

use App\Enums\AcademicYearStatus;
use App\Enums\InvoiceStatus;
use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Level;
use App\Models\School;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function shellSchool(array $overrides = []): School
{
    return School::create(array_merge([
        'name' => 'Shell Academy',
        'code' => 'SHA',
        'slug' => 'shella',
        'cycle' => SchoolCycle::Secondary,
        'currency' => 'XAF',
        'timezone' => 'Africa/Douala',
    ], $overrides));
}

function shellAdmin(School $school): User
{
    return User::factory()->create([
        'school_id' => $school->id,
        'staff_code' => 'STF-0001',
        'full_name' => 'Shell Admin',
        'initials' => 'SA',
        'email' => 'shell-admin@example.com',
        'role' => UserRole::Admin,
        'phone' => '+237600000001',
        'password' => 'password123',
    ]);
}

function shellYear(School $school): AcademicYear
{
    return AcademicYear::create([
        'school_id' => $school->id,
        'label' => '2025/26',
        'starts_on' => today()->subMonths(2)->toDateString(),
        'ends_on' => today()->addMonths(8)->toDateString(),
        'status' => AcademicYearStatus::Current,
    ]);
}

test('guests are redirected to sign-in from shell routes', function () {
    $this->get('http://shella.ekol.test/students')
        ->assertRedirect(route('login'));
});

test('every stub destination renders inside the shell', function () {
    $school = shellSchool();
    $user = shellAdmin($school);

    $pages = [
        '/dashboard' => 'dashboard',
        '/students' => 'students/roster',
        '/enrolment' => 'enrolment/overview',
        '/classes' => 'structure/levels',
        '/series' => 'series/overview',
        '/assessments' => 'assessments/calendar',
        '/timetable' => 'timetable/overview',
        '/fees' => 'fees/index',
        '/staff' => 'staff/roster',
        '/setup' => 'setup',
    ];

    foreach ($pages as $uri => $component) {
        $this->actingAs($user)
            ->get("http://shella.ekol.test{$uri}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component($component)
                ->where('school.slug', 'shella'));
    }
});

test('shell props carry live school, term week, user and badge data', function () {
    $school = shellSchool();
    $user = shellAdmin($school);
    $year = shellYear($school);
    Term::create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'label' => 'Term 1',
        'sequence' => 1,
        'starts_on' => today()->subDays(28)->toDateString(),
        'ends_on' => today()->addDays(60)->toDateString(),
        'week_count' => 15,
        'is_current' => true,
    ]);

    $level = Level::create([
        'school_id' => $school->id, 'name' => 'Form 4', 'ordinal' => 4,
        'cycle' => SchoolCycle::Secondary,
    ]);
    $student = Student::create([
        'school_id' => $school->id, 'admission_no' => 'ADM-1',
        'full_name' => 'Fee Debtor', 'gender' => 'male',
        'date_of_birth' => '2012-01-01', 'guardian_name' => 'G',
        'guardian_phone' => '+237600000002', 'admitted_on' => '2025-09-01',
    ]);
    $term = Term::where('school_id', $school->id)->first();
    Invoice::create([
        'student_id' => $student->id, 'term_id' => $term->id,
        'fee_plan_id' => FeePlan::create([
            'school_id' => $school->id, 'level_id' => $level->id,
            'academic_year_id' => $year->id, 'annual_amount' => '100000.00',
            'currency' => 'XAF',
        ])->id,
        'amount_due' => '50000.00', 'issued_on' => '2025-09-05',
        'status' => InvoiceStatus::Overdue,
    ]);

    $this->actingAs($user)
        ->get('http://shella.ekol.test/fees')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('school.name', 'Shell Academy')
            ->where('term.label', 'Term 1')
            ->where('term.weekLabel', 'Week 5 of 15')
            ->where('shellUser.full_name', 'Shell Admin')
            ->where('shellUser.roleLabel', 'Administrator')
            ->where('feeBadge', 1)
            ->component('fees/index'));

    // Only those who handle fees are told about overdue invoices.
    $teacher = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Teacher]);

    $this->flushSession()->actingAs($teacher)
        ->get('http://shella.ekol.test/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('feeBadge', null));
});

test('the shell names the week and the role in French', function () {
    $school = shellSchool();
    $user = shellAdmin($school);
    $user->update(['locale' => 'fr']);
    Term::create([
        'school_id' => $school->id, 'academic_year_id' => shellYear($school)->id, 'label' => 'Term 1', 'sequence' => 1,
        'starts_on' => today()->subDays(28)->toDateString(), 'ends_on' => today()->addDays(60)->toDateString(),
        'week_count' => 15, 'is_current' => true,
    ]);

    $this->actingAs($user)
        ->get('http://shella.ekol.test/fees')
        ->assertInertia(fn (Assert $page) => $page
            ->where('term.weekLabel', 'Semaine 5 sur 15')
            ->where('shellUser.roleLabel', 'Administrateur'));
});

test('term chip hides without a current term and badge hides at zero', function () {
    $school = shellSchool();
    $user = shellAdmin($school);

    $this->actingAs($user)
        ->get('http://shella.ekol.test/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('term', null)
            ->where('feeBadge', null));
});

test('an action tells the user what happened with a one-time message', function () {
    $school = School::create([
        'name' => 'Toast Academy', 'code' => 'TA', 'slug' => 'toasta',
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->from('http://toasta.ekol.test/setup')
        ->post('http://toasta.ekol.test/setup/years', [
            'label' => '2025/26', 'starts_on' => '2025-09-01', 'ends_on' => '2026-07-31',
        ])
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.message', 'Academic year added.');

    $this->actingAs($admin)
        ->get('http://toasta.ekol.test/setup')
        ->assertInertia(fn (Assert $page) => $page->hasFlash('toast.message', 'Academic year added.'));

    $this->actingAs($admin)
        ->get('http://toasta.ekol.test/setup')
        ->assertInertia(fn (Assert $page) => $page->missingFlash('toast'));

    $this->actingAs($admin)
        ->post('http://toasta.ekol.test/setup/years', ['label' => ''])
        ->assertSessionHasErrors('label')
        ->assertInertiaFlashMissing('toast');
});

test('every page carries the school logo for the menu, or none when there is no upload', function (?string $path, ?string $url) {
    $user = shellAdmin(shellSchool(['logo_path' => $path]));

    $this->actingAs($user)
        ->get('http://shella.ekol.test/students')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('school.code', 'SHA')
            ->where('school.logo_url', $url));
})->with([
    'uploaded logo' => ['logos/1/crest.png', '/storage/logos/1/crest.png'],
    'no logo' => [null, null],
]);
