<?php

use App\Actions\Enrolment\ConfirmEnrolment;
use App\Actions\Enrolment\DecideReEnrolment;
use App\Actions\Enrolment\PlaceStudents;
use App\Actions\Fees\BillYearlyFees;
use App\Actions\Fees\GrantInvoiceExemption;
use App\Actions\Fees\RecordFeePayment;
use App\Enums\AcademicYearStatus;
use App\Enums\EnrolmentDecision;
use App\Enums\EnrolmentStatus;
use App\Enums\SchoolCycle;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Enrolment;
use App\Models\FeePlan;
use App\Models\Level;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Validation\ValidationException;

/** @return array<string, mixed> */
function feeActionWorld(): array
{
    test()->travelTo('2025-10-01 09:00:00');
    $school = School::create([
        'name' => 'Action Academy', 'code' => 'ACT', 'slug' => 'actions',
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $year = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2025/26', 'status' => AcademicYearStatus::Current,
        'starts_on' => '2025-09-01', 'ends_on' => '2026-07-31',
    ]);
    $terms = [];
    foreach ([1, 2] as $sequence) {
        $terms[$sequence] = Term::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'label' => "Term {$sequence}", 'sequence' => $sequence,
            'starts_on' => $sequence === 1 ? '2025-09-01' : '2026-01-01',
            'ends_on' => $sequence === 1 ? '2025-12-19' : '2026-04-01',
            'week_count' => 16, 'is_current' => $sequence === 2,
        ]);
    }
    $level = Level::create([
        'school_id' => $school->id, 'name' => 'Form 1', 'code' => 'F1', 'ordinal' => 1,
        'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false,
    ]);
    $class = SchoolClass::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id,
        'level_id' => $level->id, 'name' => 'Form 1A', 'capacity' => 40,
    ]);
    $student = Student::create([
        'school_id' => $school->id, 'admission_no' => 'ACT-25-0001', 'full_name' => 'Achu Brandon',
        'gender' => 'male', 'date_of_birth' => '2013-01-01', 'guardian_name' => 'Guardian',
        'guardian_phone' => '+237670000001', 'admitted_on' => '2025-09-01',
    ]);
    $enrolment = Enrolment::create([
        'student_id' => $student->id, 'academic_year_id' => $year->id,
        'school_class_id' => $class->id, 'level_id' => $level->id, 'status' => EnrolmentStatus::Enrolled,
    ]);
    $plan = FeePlan::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'level_id' => $level->id,
        'annual_amount' => '10000.00', 'currency' => 'XAF', 'is_active' => true,
    ]);

    return compact('school', 'year', 'terms', 'level', 'class', 'student', 'enrolment', 'plan');
}

it('bills the selected term once per year when billing enrolled students without a request', function () {
    $world = feeActionWorld();
    $billing = app(BillYearlyFees::class);

    $billed = $billing->billEnrolled($world['school'], $world['year'], $world['terms'][2], null);
    $repeated = $billing->billEnrolled($world['school'], $world['year'], $world['terms'][1], null);

    expect($billed)->toBe(1);
    expect($repeated)->toBe(0);
    $this->assertDatabaseCount('invoices', 1);
    $this->assertDatabaseHas('invoices', ['student_id' => $world['student']->id, 'term_id' => $world['terms'][2]->id, 'amount_due' => '10000.00']);
    $this->assertDatabaseCount('audit_events', 2);
    expect(AuditEvent::where('action', 'students_billed')->pluck('diff')->all())->toContain(
        ['students' => 1, 'level_id' => null], ['students' => 0, 'level_id' => null],
    );
});

it('does not bill enrolled students a placement billed after the bulk run started', function () {
    $world = feeActionWorld();
    $placed = false;
    FeePlan::retrieved(function () use ($world, &$placed): void {
        if (! $placed) {
            $placed = true;
            $world['plan']->billTo($world['student'], $world['terms'][1]);
        }
    });

    $billed = app(BillYearlyFees::class)->billEnrolled($world['school'], $world['year'], $world['terms'][2], null);

    expect($billed)->toBe(0);
    $this->assertDatabaseCount('invoices', 1);
    $this->assertDatabaseMissing('invoices', ['student_id' => $world['student']->id, 'term_id' => $world['terms'][2]->id]);
});

it('does not bill a placement when another term of the year already has an invoice', function () {
    $world = feeActionWorld();
    $world['plan']->billTo($world['student'], $world['terms'][2]);
    $billing = app(BillYearlyFees::class);

    $billing->billPlacement($world['school'], $world['year'], $world['enrolment']);

    $this->assertDatabaseCount('invoices', 1);
    $this->assertDatabaseMissing('invoices', ['student_id' => $world['student']->id, 'term_id' => $world['terms'][1]->id]);
});

it('bills the first term once for a placement with no invoice this year', function () {
    $world = feeActionWorld();
    $billing = app(BillYearlyFees::class);

    $billing->billPlacement($world['school'], $world['year'], $world['enrolment']);
    $billing->billPlacement($world['school'], $world['year'], $world['enrolment']);

    $this->assertDatabaseCount('invoices', 1);
    $this->assertDatabaseHas('invoices', ['student_id' => $world['student']->id, 'term_id' => $world['terms'][1]->id, 'amount_due' => '10000.00']);
});

it('does not bill again when a student billed in a later term is re-placed after confirmation', function () {
    $world = feeActionWorld();
    app(BillYearlyFees::class)->billEnrolled($world['school'], $world['year'], $world['terms'][2], null);
    $world['year']->update(['enrolment_confirmed_at' => now()]);
    $other = SchoolClass::create([
        'school_id' => $world['school']->id, 'academic_year_id' => $world['year']->id,
        'level_id' => $world['level']->id, 'name' => 'Form 1B', 'capacity' => 40,
    ]);
    $world['enrolment']->update(['school_class_id' => null]);

    app(PlaceStudents::class)->inClass($world['school'], $world['year'], $other->id, [$world['enrolment']->id], null);

    expect($world['enrolment']->fresh()->school_class_id)->toBe($other->id);
    $this->assertDatabaseCount('invoices', 1);
    $this->assertDatabaseHas('invoices', ['student_id' => $world['student']->id, 'term_id' => $world['terms'][2]->id]);
});

it('bills a placement whose level comes only from its class', function () {
    $world = feeActionWorld();
    $world['enrolment']->update(['level_id' => null]);

    app(BillYearlyFees::class)->billPlacement($world['school'], $world['year'], $world['enrolment']->fresh());

    $this->assertDatabaseHas('invoices', ['student_id' => $world['student']->id, 'term_id' => $world['terms'][1]->id, 'amount_due' => '10000.00']);
});

it('rejects a foreign school before an action writes outside request tenancy', function (string $workflow) {
    $world = feeActionWorld();
    $foreign = School::create([
        'name' => 'Foreign Academy', 'code' => 'FOR', 'slug' => 'foreign-actions',
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $invoice = $world['plan']->billTo($world['student'], $world['terms'][1]);

    $run = fn () => match ($workflow) {
        'billing' => app(BillYearlyFees::class)->billEnrolled($foreign, $world['year'], $world['terms'][1], null),
        'payment' => app(RecordFeePayment::class)->handle($foreign, $world['student'], $invoice, null, ['amount' => '100.00', 'method' => 'cash', 'date' => '2025-10-01']),
        'exemption' => app(GrantInvoiceExemption::class)->handle($foreign, $invoice, null, ['kind' => 'amount', 'value' => '100.00', 'reason' => 'Support']),
        'decision' => app(DecideReEnrolment::class)->decide($foreign, null, $world['year'], $world['enrolment']->id, EnrolmentDecision::Repeat, null),
        'placement' => app(PlaceStudents::class)->inClass($foreign, $world['year'], $world['class']->id, [$world['enrolment']->id], null),
        'confirmation' => app(ConfirmEnrolment::class)->handle($foreign, null, $world['year'], null),
    };

    expect($run)->toThrow(InvalidArgumentException::class);
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseCount('fee_exemptions', 0);
    $this->assertDatabaseCount('audit_events', 0);
    $this->assertDatabaseCount('invoices', 1);
    expect($world['enrolment']->fresh()->status)->toBe(EnrolmentStatus::Enrolled);
})->with(['billing', 'payment', 'exemption', 'decision', 'placement', 'confirmation']);

/**
 * Promote the world's student into a following year, then confirm that year.
 *
 * @param  array<string, mixed>  $world
 * @return array{next: AcademicYear, upper: Level, coming: Enrolment}
 */
function confirmedReEnrolmentWorld(array $world): array
{
    $next = AcademicYear::create([
        'school_id' => $world['school']->id, 'label' => '2026/27', 'status' => AcademicYearStatus::Planned,
        'starts_on' => '2026-09-01', 'ends_on' => '2027-07-31',
    ]);
    $upper = Level::create([
        'school_id' => $world['school']->id, 'name' => 'Form 2', 'code' => 'F2', 'ordinal' => 2,
        'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false,
    ]);
    app(DecideReEnrolment::class)->decide($world['school'], $world['year'], $next, $world['enrolment']->id, EnrolmentDecision::Promote, null);
    $next->update(['enrolment_confirmed_at' => now()]);
    $coming = Enrolment::where('academic_year_id', $next->id)->where('student_id', $world['student']->id)->firstOrFail();

    return compact('next', 'upper', 'coming');
}

it('refuses a re-enrolment decision once enrolment is confirmed and changes nothing', function (string $workflow) {
    $world = feeActionWorld();
    $reEnrolment = confirmedReEnrolmentWorld($world);
    $before = $workflow === 'class' ? null : EnrolmentDecision::Promote;
    $world['enrolment']->update(['decision' => $before]);
    $audits = AuditEvent::count();

    $run = fn () => match ($workflow) {
        'student' => app(DecideReEnrolment::class)->decide($world['school'], $world['year'], $reEnrolment['next'], $world['enrolment']->id, EnrolmentDecision::Leaving, null),
        'class' => app(DecideReEnrolment::class)->promoteClass($world['school'], $world['year'], $reEnrolment['next'], $world['class']->id, null),
    };

    expect($run)->toThrow(ValidationException::class, 'Enrolment is confirmed, so re-enrolment decisions can no longer change.');
    expect($world['enrolment']->fresh()->decision)->toBe($before);
    expect($reEnrolment['coming']->fresh()?->level_id)->toBe($reEnrolment['upper']->id);
    expect(AuditEvent::count())->toBe($audits);
})->with(['student', 'class']);

/**
 * Seat a rival student in the world's class the moment the year row is
 * read, as a registrar whose placement committed while this one waited.
 *
 * @param  array<string, mixed>  $world
 */
function takeLastSeatWhenYearIsRead(array $world): void
{
    $taken = false;
    AcademicYear::retrieved(function () use ($world, &$taken): void {
        if ($taken) {
            return;
        }
        $taken = true;
        $rival = Student::create([
            'school_id' => $world['school']->id, 'admission_no' => 'ACT-25-0002', 'full_name' => 'Bih Clarisse',
            'gender' => 'female', 'date_of_birth' => '2013-02-01', 'guardian_name' => 'Guardian',
            'guardian_phone' => '+237670000002', 'admitted_on' => '2025-09-01',
        ]);
        Enrolment::create([
            'student_id' => $rival->id, 'academic_year_id' => $world['year']->id,
            'school_class_id' => $world['class']->id, 'level_id' => $world['level']->id, 'status' => EnrolmentStatus::Placed,
        ]);
    });
}

it('refuses to empty a class when enrolment was confirmed after the year was loaded', function () {
    $world = feeActionWorld();
    AcademicYear::whereKey($world['year']->id)->update(['enrolment_confirmed_at' => now()]);

    $clear = fn () => app(PlaceStudents::class)->clearClass($world['school'], $world['year'], $world['class']->id, null);

    expect($clear)->toThrow(ValidationException::class, 'Enrolment is confirmed, so a class can no longer be emptied.');
    expect($world['enrolment']->fresh())
        ->school_class_id->toBe($world['class']->id)
        ->status->toBe(EnrolmentStatus::Enrolled);
    $this->assertDatabaseMissing('audit_events', ['action' => 'students_unplaced']);
});

it('counts free seats under the lock so placing in a class cannot exceed its capacity', function () {
    $world = feeActionWorld();
    $world['class']->update(['capacity' => 1]);
    $world['enrolment']->update(['school_class_id' => null, 'status' => EnrolmentStatus::Admitted]);
    takeLastSeatWhenYearIsRead($world);

    $place = fn () => app(PlaceStudents::class)->inClass($world['school'], $world['year'], $world['class']->id, [$world['enrolment']->id], null);

    expect($place)->toThrow(ValidationException::class, 'Form 1A is full. Choose another class or add one.');
    expect($world['enrolment']->fresh()->school_class_id)->toBeNull();
});

it('counts free seats under the lock so placing across a level cannot exceed capacity', function () {
    $world = feeActionWorld();
    $world['class']->update(['capacity' => 1]);
    $world['enrolment']->update(['school_class_id' => null, 'status' => EnrolmentStatus::Admitted]);
    takeLastSeatWhenYearIsRead($world);

    app(PlaceStudents::class)->acrossLevel($world['school'], $world['year'], $world['level']->id, null);

    expect($world['enrolment']->fresh()->school_class_id)->toBeNull();
    expect(Enrolment::where('school_class_id', $world['class']->id)->count())->toBe(1);
    $this->assertDatabaseHas('audit_events', ['action' => 'students_placed', 'entity_id' => $world['level']->id, 'diff->students' => 0]);
});
