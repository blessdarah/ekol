<?php

use App\Enums\AcademicYearStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Enrolment;
use App\Models\FeeInstallmentTemplate;
use App\Models\FeeItem;
use App\Models\Invoice;
use App\Models\Level;
use App\Models\MinistryReceipt;
use App\Models\Payment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A school billing 60 000 of its own fees and 10 000 paid to the
 * ministry, in halves due in September and January, to two students.
 *
 * @return array{slug: string, school: School, admin: User, year: AcademicYear, level: Level, students: list<Student>, invoices: list<Invoice>}
 */
function ministryWorld(string $slug = 'minis', bool $ministry = true): array
{
    test()->travelTo('2025-10-01 09:00:00');

    $school = School::create([
        'name' => "Academy {$slug}", 'code' => strtoupper($slug), 'slug' => $slug,
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Admin]);
    $year = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2025/26',
        'starts_on' => '2025-09-01', 'ends_on' => '2026-07-31',
        'status' => AcademicYearStatus::Current,
    ]);
    Term::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id,
        'label' => 'Term 1', 'sequence' => 1,
        'starts_on' => '2025-09-01', 'ends_on' => '2025-12-19',
        'week_count' => 16, 'is_current' => true,
    ]);

    foreach ([[1, 50, '2025-09-15'], [2, 50, '2026-01-15']] as [$seq, $percent, $due]) {
        FeeInstallmentTemplate::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'seq' => $seq, 'percent' => $percent, 'due_on' => $due,
        ]);
    }

    $level = Level::create([
        'school_id' => $school->id, 'name' => 'Form 1', 'code' => 'F1', 'ordinal' => 1,
        'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false,
    ]);
    $class = SchoolClass::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id,
        'level_id' => $level->id, 'name' => 'Form 1 A', 'capacity' => 40,
    ]);
    $students = [];

    foreach (['Achu Brandon', 'Bih Glory'] as $index => $name) {
        $students[] = $student = Student::create([
            'school_id' => $school->id, 'admission_no' => strtoupper($slug).'-25-000'.($index + 1),
            'full_name' => $name, 'gender' => 'male', 'date_of_birth' => '2013-01-01',
            'guardian_name' => 'Mr. Guardian', 'guardian_phone' => '+23767000000'.$index, 'admitted_on' => '2025-09-01',
        ]);
        Enrolment::create([
            'student_id' => $student->id, 'academic_year_id' => $year->id,
            'school_class_id' => $class->id, 'status' => EnrolmentStatus::Enrolled,
        ]);
    }

    $world = compact('slug', 'school', 'admin', 'year', 'level', 'students');
    saveMinistryFees($world, $ministry)->assertSessionHasNoErrors();
    test()->post("http://{$slug}.ekol.test/fees/structure/bill", ['year_id' => $year->id])->assertSessionHasNoErrors();

    return [...$world, 'invoices' => array_map(fn (Student $student) => Invoice::where('student_id', $student->id)->firstOrFail(), $students)];
}

/**
 * Save the year's two fees, saying where the second one is paid.
 *
 * @param  array<string, mixed>  $world
 */
function saveMinistryFees(array $world, bool $ministry): TestResponse
{
    $ids = FeeItem::where('academic_year_id', $world['year']->id)->pluck('id', 'name');

    return test()->actingAs($world['admin'])->patch("http://{$world['slug']}.ekol.test/fees/structure", [
        'year_id' => $world['year']->id,
        'items' => [
            ['id' => $ids['School fees'] ?? null, 'name' => 'School fees', 'spread' => true, 'new_only' => false, 'ministry' => false, 'amounts' => [$world['level']->id => 60000]],
            ['id' => $ids['Registration'] ?? null, 'name' => 'Registration', 'spread' => false, 'new_only' => false, 'ministry' => $ministry, 'amounts' => [$world['level']->id => 10000]],
        ],
    ]);
}

/**
 * Record a ministry receipt for one of the school's students.
 *
 * @param  array<string, mixed>  $world
 * @param  array<string, mixed>  $data
 */
function addReceipt(array $world, array $data = [], int $student = 0): TestResponse
{
    return test()->actingAs($world['admin'])
        ->post("http://{$world['slug']}.ekol.test/fees/students/{$world['students'][$student]->id}/ministry-receipts", [
            'invoice_id' => $world['invoices'][$student]->id,
            'reference' => 'PAY-2510-001',
            'national_matricule' => 'NAT0001',
            'amount' => 10000,
            'paid_on' => '2025-09-28',
            ...$data,
        ]);
}

/**
 * @param  array<string, mixed>  $world
 * @param  array<string, mixed>  $data
 */
function decideReceipt(array $world, string $decision, array $data = []): TestResponse
{
    $receipt = MinistryReceipt::withoutGlobalScope('school')->latest()->firstOrFail();

    return test()->actingAs($world['admin'])->post("http://{$world['slug']}.ekol.test/fees/ministry-receipts/{$receipt->id}/{$decision}", $data);
}

test('a receipt changes nothing until it is confirmed, then settles only the ministry fee', function () {
    $world = ministryWorld();

    addReceipt($world)->assertSessionHasNoErrors()->assertRedirect();

    expect(MinistryReceipt::sole()->status)->toBe(MinistryReceipt::TO_CHECK)
        ->and(Payment::count())->toBe(0)
        ->and($world['invoices'][0]->refresh()->ledger()['balance'])->toBe(70000.0);

    decideReceipt($world, 'confirm')->assertSessionHasNoErrors();

    $payment = Payment::sole();
    $ledger = $world['invoices'][0]->refresh()->ledger();
    expect($payment->method)->toBe(PaymentMethod::MinistryPortal)
        ->and($payment->received_at->toDateString())->toBe('2025-09-28')
        ->and($payment->reference)->toBe('PAY-2510-001')
        ->and(MinistryReceipt::sole()->payment_id)->toBe($payment->id)
        ->and($ledger['ministry']['balance'])->toBe(0.0)
        ->and($ledger['school']['balance'])->toBe(60000.0)
        ->and($ledger['school']['overdue'])->toBe(30000.0)
        ->and($ledger['balance'])->toBe(60000.0);

    $this->get("http://minis.ekol.test/fees/payments/{$payment->id}/receipt")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('receipt.kind', 'ministry')->where('receipt.method', 'Ministry portal'));
});

test('a receipt for less leaves the rest owing to the ministry', function () {
    $world = ministryWorld();
    addReceipt($world, ['amount' => 7000]);
    decideReceipt($world, 'confirm');

    expect($world['invoices'][0]->refresh()->ledger()['ministry']['balance'])->toBe(3000.0)
        ->and(MinistryReceipt::sole()->extra_amount)->toBeNull();
});

test('money above what the ministry is owed is flagged and never moved to school fees', function () {
    $world = ministryWorld();
    addReceipt($world, ['amount' => 12500]);
    decideReceipt($world, 'confirm');

    expect((float) Payment::sole()->amount)->toBe(10000.0)
        ->and((float) MinistryReceipt::sole()->extra_amount)->toBe(2500.0)
        ->and($world['invoices'][0]->refresh()->ledger()['school']['balance'])->toBe(60000.0);

    $this->get('http://minis.ekol.test/fees/ministry-receipts?show=extra')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('counts.extra', 1)->where('receipts.rows.0.extra', 2500));
});

test('a receipt for a ministry fee that is already settled records no payment', function () {
    $world = ministryWorld();
    addReceipt($world);
    decideReceipt($world, 'confirm');
    $this->travel(1)->seconds();
    addReceipt($world, ['reference' => 'PAY-2', 'amount' => 4000]);
    decideReceipt($world, 'confirm')->assertSessionHasNoErrors();

    $second = MinistryReceipt::where('reference', 'PAY-2')->sole();
    expect(Payment::count())->toBe(1)
        ->and($second->payment_id)->toBeNull()
        ->and((float) $second->extra_amount)->toBe(4000.0);
});

test('a receipt is decided once', function () {
    $world = ministryWorld();
    addReceipt($world);
    decideReceipt($world, 'confirm');

    decideReceipt($world, 'confirm')->assertSessionHasErrors('receipt');
    decideReceipt($world, 'refuse', ['reason' => 'Changed my mind'])->assertSessionHasErrors('receipt');

    expect(Payment::count())->toBe(1)
        ->and(MinistryReceipt::sole()->status)->toBe(MinistryReceipt::CONFIRMED);
});

test('a refused receipt needs a reason, counts for nothing and can be recorded again', function () {
    $world = ministryWorld();
    addReceipt($world);

    decideReceipt($world, 'refuse')->assertSessionHasErrors('reason');
    decideReceipt($world, 'refuse', ['reason' => 'Not on the portal'])->assertSessionHasNoErrors();

    expect(Payment::count())->toBe(0)
        ->and(MinistryReceipt::sole()->refusal_reason)->toBe('Not on the portal');

    addReceipt($world)->assertSessionHasNoErrors();
    expect(MinistryReceipt::count())->toBe(2);
});

test('a payment ID counts once across all schools, however it is typed', function () {
    $first = ministryWorld();
    $second = ministryWorld('other');
    addReceipt($first)->assertSessionHasNoErrors();

    addReceipt($first, ['reference' => 'pay 2510 001'])->assertSessionHasErrors('reference');
    addReceipt($second, ['reference' => 'PAY2510001', 'national_matricule' => 'NAT9'])->assertSessionHasErrors('reference');

    expect(MinistryReceipt::withoutGlobalScope('school')->count())->toBe(1);
});

test('one national matricule cannot serve two students', function () {
    $world = ministryWorld();
    addReceipt($world);

    addReceipt($world, ['reference' => 'PAY-2', 'national_matricule' => 'nat 0001'], student: 1)->assertSessionHasErrors('national_matricule');
    addReceipt($world, ['reference' => 'PAY-2', 'national_matricule' => 'NAT0002'], student: 1)->assertSessionHasNoErrors();
});

test('a receipt that cannot be right is refused at the form', function (array $data, string $field) {
    $world = ministryWorld();

    addReceipt($world, $data)->assertSessionHasErrors($field);

    expect(MinistryReceipt::count())->toBe(0);
})->with([
    'no payment ID' => [['reference' => ''], 'reference'],
    'a payment ID without letters or digits' => [['reference' => '---'], 'reference'],
    'no national matricule' => [['national_matricule' => ''], 'national_matricule'],
    'nothing paid' => [['amount' => 0], 'amount'],
    'paid tomorrow' => [['paid_on' => '2025-10-02'], 'paid_on'],
]);

test('a receipt needs a ministry fee on that student’s own bill', function () {
    $plain = ministryWorld('plain', ministry: false);
    addReceipt($plain)->assertSessionHasErrors('invoice_id');

    $world = ministryWorld();
    addReceipt($world, ['invoice_id' => $world['invoices'][1]->id])->assertSessionHasErrors('invoice_id');

    expect(MinistryReceipt::withoutGlobalScope('school')->count())->toBe(0);
});

test('cash and bank payments stop at the school’s own fees, and mobile money is not taken', function () {
    $world = ministryWorld();
    $pay = fn (int $amount, string $method = 'cash') => $this->actingAs($world['admin'])
        ->post("http://minis.ekol.test/fees/students/{$world['students'][0]->id}/payments", [
            'invoice_id' => $world['invoices'][0]->id, 'amount' => $amount, 'method' => $method, 'date' => '2025-10-01',
        ]);

    $pay(60001)->assertSessionHasErrors('amount');
    $pay(1000, 'mobile_money')->assertSessionHasErrors('method');
    $pay(1000, 'ministry_portal')->assertSessionHasErrors('method');
    $pay(60000)->assertSessionHasNoErrors();
    $pay(1)->assertSessionHasErrors('amount');

    $ledger = $world['invoices'][0]->refresh()->ledger();
    expect($ledger['school']['balance'])->toBe(0.0)
        ->and($ledger['ministry']['balance'])->toBe(10000.0);
});

test('a full exemption lets go of the school’s fees and leaves the ministry’s', function () {
    $world = ministryWorld();

    $this->actingAs($world['admin'])
        ->post("http://minis.ekol.test/fees/invoices/{$world['invoices'][0]->id}/exemption", ['kind' => 'percent', 'value' => '100', 'reason' => 'Staff child'])
        ->assertSessionHasNoErrors();

    $ledger = $world['invoices'][0]->refresh()->ledger();
    expect($ledger['school']['balance'])->toBe(0.0)
        ->and($ledger['ministry']['balance'])->toBe(10000.0);
});

test('marking a fee moves untouched bills and leaves the ones with money on it', function () {
    $world = ministryWorld(ministry: false);
    $world['invoices'][0]->recordPayment('70000.00', PaymentMethod::Cash, $world['admin']);

    saveMinistryFees($world, true)->assertSessionHasNoErrors();

    expect($world['invoices'][0]->refresh()->ledger()['ministry']['due'])->toBe(0.0)
        ->and($world['invoices'][0]->ledger()['balance'])->toBe(0.0)
        ->and($world['invoices'][1]->refresh()->ledger()['ministry']['due'])->toBe(10000.0);
});

test('a bill with a receipt waiting keeps its fee with the ministry', function () {
    $world = ministryWorld();
    addReceipt($world);

    saveMinistryFees($world, false)->assertSessionHasNoErrors();

    expect($world['invoices'][0]->refresh()->ledger()['ministry']['due'])->toBe(10000.0)
        ->and($world['invoices'][1]->refresh()->ledger()['ministry']['due'])->toBe(0.0);
    decideReceipt($world, 'confirm')->assertSessionHasNoErrors();
    expect((float) Payment::sole()->amount)->toBe(10000.0);
});

test('the scan is kept private to the school’s fee roles', function () {
    Storage::fake('local');
    $world = ministryWorld();
    $other = ministryWorld('other');

    addReceipt($world, ['scan' => UploadedFile::fake()->create('page.html', 5, 'text/html')])->assertSessionHasErrors('scan');
    addReceipt($world, ['scan' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();

    $receipt = MinistryReceipt::withoutGlobalScope('school')->sole();
    Storage::disk('local')->assertExists($receipt->scan_path);
    $path = "ekol.test/fees/ministry-receipts/{$receipt->id}/scan";

    $this->actingAs($world['admin'])->get("http://minis.{$path}")->assertOk();
    $teacher = User::factory()->create(['school_id' => $world['school']->id, 'role' => UserRole::Teacher]);
    $this->actingAs($teacher)->get("http://minis.{$path}")->assertForbidden();
    $this->actingAs($other['admin'])->get("http://other.{$path}")->assertNotFound();
});

test('a rejected receipt leaves no scan behind', function () {
    Storage::fake('local');
    $world = ministryWorld();
    addReceipt($world);

    addReceipt($world, ['scan' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf')])->assertSessionHasErrors('reference');

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('only the school’s fee roles record and decide receipts', function () {
    $world = ministryWorld();
    $other = ministryWorld('other');
    addReceipt($world);
    $receipt = MinistryReceipt::withoutGlobalScope('school')->sole();
    $teacher = User::factory()->create(['school_id' => $world['school']->id, 'role' => UserRole::Teacher]);

    addReceipt([...$world, 'admin' => $teacher], ['reference' => 'PAY-2'])->assertForbidden();
    decideReceipt([...$world, 'admin' => $teacher], 'confirm')->assertForbidden();
    decideReceipt([...$world, 'admin' => $teacher], 'refuse', ['reason' => 'No'])->assertForbidden();
    $this->actingAs($teacher)->get('http://minis.ekol.test/fees/ministry-receipts')->assertForbidden();

    decideReceipt($other, 'confirm')->assertNotFound();
    decideReceipt($other, 'refuse', ['reason' => 'No'])->assertNotFound();
    $this->actingAs($other['admin'])->get('http://other.ekol.test/fees/ministry-receipts')
        ->assertInertia(fn (Assert $page) => $page->has('receipts.rows', 0));

    expect($receipt->refresh()->status)->toBe(MinistryReceipt::TO_CHECK);
});

test('parents see what is paid where, the receipts being checked and their payments', function () {
    $world = ministryWorld();
    addReceipt($world);
    $world['invoices'][0]->recordPayment('20000.00', PaymentMethod::Cash, $world['admin']);
    $parent = ['parent' => ['school_id' => $world['school']->id, 'student_id' => $world['students'][0]->id]];
    auth()->logout();

    $this->withSession($parent)->get('http://ekol.test/parents/fees')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('parents/fees')
            ->where('fees.school.balance', 40000)
            ->where('fees.ministry.balance', 10000)
            ->where('payUrl', MinistryReceipt::PAY_URL)
            ->has('waiting', 1)
            ->where('waiting.0.reference', 'PAY-2510-001')
            ->has('payments', 1)
            ->where('payments.0.amount', 20000));
});
