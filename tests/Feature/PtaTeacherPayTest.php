<?php

use App\Enums\AcademicYearStatus;
use App\Enums\EmploymentType;
use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Level;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StaffPayment;
use App\Models\StaffSalary;
use App\Models\Subject;
use App\Models\TeachingLog;
use App\Models\Term;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-15 10:00:00');
});

function paySchool(string $slug = 'payera'): School
{
    return School::create([
        'name' => "Academy {$slug}", 'code' => Str::upper($slug), 'slug' => $slug,
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
}

function payUser(School $school, UserRole $role): User
{
    return User::factory()->create(['school_id' => $school->id, 'role' => $role]);
}

function ptaTeacher(School $school, array $overrides = []): User
{
    return User::factory()->create([
        'school_id' => $school->id, 'role' => UserRole::Teacher,
        'employment_type' => EmploymentType::SchoolPaid,
        ...$overrides,
    ]);
}

function agreeSalary(User $teacher, string $month, string $amount, string $basis = 'monthly'): StaffSalary
{
    return StaffSalary::create([
        'school_id' => $teacher->school_id, 'staff_id' => $teacher->id,
        'basis' => $basis, 'amount' => $amount, 'starts_month' => $month,
    ]);
}

function pastPayment(User $teacher, string $month, string $amount): StaffPayment
{
    return StaffPayment::create([
        'school_id' => $teacher->school_id, 'staff_id' => $teacher->id, 'month' => $month,
        'amount' => $amount, 'method' => 'cash', 'paid_on' => "{$month}-10",
    ]);
}

/** What the payment form sends. */
function salaryPayment(array $overrides = []): array
{
    return ['month' => '2026-12', 'amount' => '60000', 'method' => 'cash', 'date' => '2026-12-14', ...$overrides];
}

test('the list holds the school’s own PTA teachers, with the month’s totals', function () {
    $school = paySchool();
    $fixed = ptaTeacher($school, ['full_name' => 'Amina Bello', 'family_name' => 'Bello']);
    $hourly = ptaTeacher($school, ['full_name' => 'Paul Che', 'family_name' => 'Che']);
    ptaTeacher($school, ['full_name' => 'Rita Dione', 'family_name' => 'Dione']);
    ptaTeacher($school, ['employment_type' => EmploymentType::Government]);
    ptaTeacher($school, ['role' => UserRole::Registrar]);
    agreeSalary(ptaTeacher(paySchool('payerb')), '2026-09', '90000');
    agreeSalary($fixed, '2026-11', '60000');
    agreeSalary($hourly, '2026-12', '1500', 'per_period');
    pastPayment($fixed, '2026-12', '20000');

    $this->actingAs(payUser($school, UserRole::Bursar))
        ->get('http://payera.ekol.test/pta-teachers')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/pta-teachers')
            ->where('month', '2026-12')
            ->where('months', ['2026-12', '2026-11'])
            ->has('teachers', 3)
            ->where('teachers.0.name', 'Amina Bello')
            ->where('teachers.0.pay.state', 'partial')
            ->where('teachers.0.pay.owed', 40000)
            ->where('teachers.1.pay.state', 'uncounted')
            ->where('teachers.2.pay.state', 'no_salary')
            ->missing('teachers.0.email')
            ->missing('teachers.0.phone')
            ->where('totals.fixed', 60000)
            ->where('totals.paid', 20000)
            ->where('totals.owed', 40000)
            ->where('totals.uncounted', 1)
            ->where('totals.no_salary', 1));
});

test('pay is closed to everyone whose role does not pay staff', function (UserRole $role) {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '60000');
    $this->actingAs(payUser($school, $role));

    $this->get('http://payera.ekol.test/pta-teachers')->assertForbidden();
    $this->get("http://payera.ekol.test/pta-teachers/{$teacher->id}")->assertForbidden();
    $this->post("http://payera.ekol.test/pta-teachers/{$teacher->id}/payments", salaryPayment())->assertForbidden();

    expect(StaffPayment::count())->toBe(0);
})->with([UserRole::Teacher, UserRole::HeadOfDepartment, UserRole::Registrar, UserRole::AcademicLead]);

test('a bursar pays a teacher but may not set the salary', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '60000');
    $bursar = payUser($school, UserRole::Bursar);
    $this->actingAs($bursar);

    $this->put("http://payera.ekol.test/pta-teachers/{$teacher->id}/salary", [
        'basis' => 'monthly', 'amount' => '90000', 'starts_month' => '2027-01',
    ])->assertForbidden();
    $this->post("http://payera.ekol.test/pta-teachers/{$teacher->id}/payments", salaryPayment())->assertSessionHasNoErrors();

    $payment = StaffPayment::sole();
    expect(StaffSalary::count())->toBe(1)
        ->and($payment->amount)->toBe('60000.00')
        ->and($payment->recorded_by)->toBe($bursar->id)
        ->and(AuditEvent::where('entity', 'staff_payment')->where('action', 'recorded')->where('actor_id', $bursar->id)->count())->toBe(1);
});

test('an administrator sets a salary and raises it from a later month', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    $admin = payUser($school, UserRole::Admin);
    $url = "http://payera.ekol.test/pta-teachers/{$teacher->id}/salary";
    $this->actingAs($admin);

    $this->put($url, ['basis' => 'monthly', 'amount' => '60000', 'starts_month' => '2026-11'])->assertSessionHasNoErrors();
    $this->put($url, ['basis' => 'monthly', 'amount' => '75000', 'starts_month' => '2027-01'])->assertSessionHasNoErrors();

    $this->get("http://payera.ekol.test/pta-teachers/{$teacher->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/pta-teacher')
            ->where('teacher.terms.current.amount', 60000)
            ->where('teacher.terms.next.amount', 75000)
            ->has('salaries', 2)
            ->has('months', 2)
            ->where('months.0.month', '2026-12')
            ->where('months.0.owed', 60000));

    $audit = AuditEvent::where('entity', 'staff_salary')->get()->firstWhere('diff.after.starts_month', '2027-01');
    expect($audit?->diff['before']['amount'])->toBe('60000.00')
        ->and($audit?->actor_id)->toBe($admin->id);
});

test('setting a salary again for the same month corrects it', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '6000');

    $this->actingAs(payUser($school, UserRole::Principal))
        ->put("http://payera.ekol.test/pta-teachers/{$teacher->id}/salary", ['basis' => 'monthly', 'amount' => '60000', 'starts_month' => '2026-12'])
        ->assertSessionHasNoErrors();

    expect(StaffSalary::sole()->amount)->toBe('60000.00');
});

test('a salary cannot change a month that is already paid', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-11', '60000');
    $this->actingAs(payUser($school, UserRole::Admin));
    $this->post("http://payera.ekol.test/pta-teachers/{$teacher->id}/payments", salaryPayment())->assertSessionHasNoErrors();

    $this->put("http://payera.ekol.test/pta-teachers/{$teacher->id}/salary", ['basis' => 'monthly', 'amount' => '50000', 'starts_month' => '2026-11'])
        ->assertSessionHasErrors('starts_month');

    expect(StaffSalary::sole()->amount)->toBe('60000.00');
});

test('a salary needs a basis, an amount above zero and a month on offer', function (array $change, string $field) {
    $school = paySchool();
    $teacher = ptaTeacher($school);

    $this->actingAs(payUser($school, UserRole::Admin))
        ->put("http://payera.ekol.test/pta-teachers/{$teacher->id}/salary", [
            'basis' => 'monthly', 'amount' => '60000', 'starts_month' => '2026-12', ...$change,
        ])
        ->assertSessionHasErrors($field);

    expect(StaffSalary::count())->toBe(0);
})->with([
    'no amount' => [['amount' => ''], 'amount'],
    'zero' => [['amount' => '0'], 'amount'],
    'unknown basis' => [['basis' => 'weekly'], 'basis'],
    'too far ahead' => [['starts_month' => '2027-06'], 'starts_month'],
]);

test('part payments add up to the month and never go over it', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '60000');
    $url = "http://payera.ekol.test/pta-teachers/{$teacher->id}/payments";
    $this->actingAs(payUser($school, UserRole::Bursar));

    $this->post($url, salaryPayment(['amount' => '40000']))->assertSessionHasNoErrors();
    $this->post($url, salaryPayment(['amount' => '20000.01']))->assertSessionHasErrors('amount');
    $this->post($url, salaryPayment(['amount' => '20000']))->assertSessionHasNoErrors();
    $this->post($url, salaryPayment(['amount' => '1']))->assertSessionHasErrors('amount');

    $this->get("http://payera.ekol.test/pta-teachers/{$teacher->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('months.0.state', 'paid')
            ->where('months.0.paid', 60000)
            ->has('months.0.payments', 2));
});

test('a teacher paid by the period is owed the rate for the periods entered', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '1500', 'per_period');
    $url = "http://payera.ekol.test/pta-teachers/{$teacher->id}/payments";
    $this->actingAs(payUser($school, UserRole::Bursar));

    $this->post($url, salaryPayment(['amount' => '30000']))->assertSessionHasErrors('periods');
    $this->post($url, salaryPayment(['periods' => 40, 'amount' => '30000']))->assertSessionHasNoErrors();
    // Fewer periods than were already paid for is refused, and the count kept.
    $this->post($url, salaryPayment(['periods' => 10, 'amount' => '1']))->assertSessionHasErrors('periods');

    $this->get("http://payera.ekol.test/pta-teachers/{$teacher->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('months.0.periods', 40)
            ->where('months.0.due', 60000)
            ->where('months.0.owed', 30000)
            ->where('months.0.state', 'partial'));
});

test('a payment needs a salary, a month that has started, a past date and a reference', function (array $change, string $field) {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '60000');

    $this->actingAs(payUser($school, UserRole::Bursar))
        ->post("http://payera.ekol.test/pta-teachers/{$teacher->id}/payments", salaryPayment($change))
        ->assertSessionHasErrors($field);

    expect(StaffPayment::count())->toBe(0);
})->with([
    'before the salary starts' => [['month' => '2026-11'], 'month'],
    'a month to come' => [['month' => '2027-01'], 'month'],
    'dated tomorrow' => [['date' => '2026-12-16'], 'date'],
    'mobile money without a reference' => [['method' => 'mobile_money'], 'reference'],
]);

test('a cancelled payment is owed again and stays on file', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '60000');
    $bursar = payUser($school, UserRole::Bursar);
    $this->actingAs($bursar);
    $this->post("http://payera.ekol.test/pta-teachers/{$teacher->id}/payments", salaryPayment());
    $payment = StaffPayment::sole();
    $url = "http://payera.ekol.test/pta-teachers/{$teacher->id}/payments/{$payment->id}";

    $this->delete($url)->assertRedirect();
    $this->delete($url)->assertNotFound();

    expect($payment->refresh()->cancelled_by)->toBe($bursar->id)
        ->and(AuditEvent::where('entity', 'staff_payment')->where('action', 'cancelled')->count())->toBe(1);
    $this->get("http://payera.ekol.test/pta-teachers/{$teacher->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('months.0.owed', 60000)
            ->where('months.0.payments', []));
});

test('a government teacher has no pay here, and one who changed over keeps only what was paid', function () {
    $school = paySchool();
    $government = ptaTeacher($school, ['employment_type' => EmploymentType::Government]);
    $changed = ptaTeacher($school);
    agreeSalary($changed, '2026-10', '60000');
    pastPayment($changed, '2026-11', '60000');
    $changed->update(['employment_type' => EmploymentType::Government]);
    $this->actingAs(payUser($school, UserRole::Admin));

    $this->get("http://payera.ekol.test/pta-teachers/{$government->id}")->assertNotFound();
    $this->put("http://payera.ekol.test/pta-teachers/{$government->id}/salary", ['basis' => 'monthly', 'amount' => '1000', 'starts_month' => '2026-12'])->assertNotFound();
    $this->post("http://payera.ekol.test/pta-teachers/{$changed->id}/payments", salaryPayment())->assertNotFound();
    $this->get('http://payera.ekol.test/pta-teachers')->assertInertia(fn (Assert $page) => $page->has('teachers', 0));
    $this->get('http://payera.ekol.test/pta-teachers?month=2026-11')
        ->assertInertia(fn (Assert $page) => $page->has('teachers', 1)->where('totals.paid', 60000));
    $this->get("http://payera.ekol.test/pta-teachers/{$changed->id}")
        ->assertInertia(fn (Assert $page) => $page->has('months', 1)->where('months.0.month', '2026-11'));
});

test('another school’s teacher cannot be seen, paid, given a salary or have a payment cancelled', function () {
    $mine = paySchool();
    $theirs = ptaTeacher(paySchool('payerb'));
    agreeSalary($theirs, '2026-12', '60000');
    $payment = pastPayment($theirs, '2026-12', '60000');
    $base = "http://payera.ekol.test/pta-teachers/{$theirs->id}";
    $this->actingAs(payUser($mine, UserRole::Admin));

    $this->get($base)->assertNotFound();
    $this->put("{$base}/salary", ['basis' => 'monthly', 'amount' => '1000', 'starts_month' => '2027-01'])->assertNotFound();
    $this->post("{$base}/payments", salaryPayment())->assertNotFound();
    $this->delete("{$base}/payments/{$payment->id}")->assertNotFound();

    expect($payment->refresh()->cancelled_at)->toBeNull()
        ->and(StaffSalary::count())->toBe(1);
});

test('the staff record shows the salary of a PTA teacher only', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-12', '60000');
    $government = ptaTeacher($school, ['employment_type' => EmploymentType::Government]);
    $this->actingAs(payUser($school, UserRole::Admin));

    $this->get("http://payera.ekol.test/staff/{$teacher->id}")
        ->assertInertia(fn (Assert $page) => $page->where('pay.terms.current.amount', 60000));
    $this->get("http://payera.ekol.test/staff/{$government->id}")
        ->assertInertia(fn (Assert $page) => $page->where('pay', null));
});

test('the periods count is guided by the lessons the teacher logged that month', function () {
    $school = paySchool();
    $teacher = ptaTeacher($school);
    agreeSalary($teacher, '2026-11', '1500', 'per_period');
    $year = AcademicYear::create(['school_id' => $school->id, 'label' => '2026/27', 'starts_on' => '2026-09-01', 'ends_on' => '2027-07-31', 'status' => AcademicYearStatus::Current]);
    $term = Term::create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'label' => 'Term 1', 'sequence' => 1, 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-18', 'week_count' => 16, 'is_current' => true]);
    $level = Level::create(['school_id' => $school->id, 'name' => 'Form 1', 'code' => 'F1', 'ordinal' => 1, 'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false]);
    $slot = TimetableSlot::create([
        'school_id' => $school->id, 'term_id' => $term->id, 'staff_id' => $teacher->id, 'weekday' => 1,
        'school_class_id' => SchoolClass::create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Form 1A', 'capacity' => 40])->id,
        'period_id' => Period::create(['school_id' => $school->id, 'label' => 'P1', 'ordinal' => 1, 'starts_at' => '08:00', 'ends_at' => '08:50', 'is_break' => false])->id,
        'subject_id' => Subject::create(['school_id' => $school->id, 'code' => 'PHY', 'name' => 'Physics', 'department' => 'Sciences', 'weekly_periods' => 4, 'coefficient' => 3])->id,
    ]);

    foreach (['2026-11-30' => now(), '2026-12-07' => now(), '2026-12-14' => null] as $date => $submitted) {
        TeachingLog::create(['timetable_slot_id' => $slot->id, 'staff_id' => $teacher->id, 'date' => $date, 'submitted_at' => $submitted]);
    }

    $this->actingAs(payUser($school, UserRole::Bursar))
        ->get("http://payera.ekol.test/pta-teachers/{$teacher->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('months.0.logged', 1)
            ->where('months.0.state', 'uncounted')
            ->where('months.1.logged', 1));
});
