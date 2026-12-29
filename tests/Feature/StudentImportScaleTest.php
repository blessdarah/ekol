<?php

use App\Actions\Students\AdmitStudent;
use App\Actions\Students\ImportStudents;
use App\Enums\AcademicYearStatus;
use App\Enums\InvoiceStatus;
use App\Enums\SchoolCycle;
use App\Http\StudentImportDocument;
use App\Models\AcademicYear;
use App\Models\FeeInstallmentTemplate;
use App\Models\FeeItem;
use App\Models\FeeItemAmount;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Level;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * A school with one class whose level is billed four fees, one of them
 * up front, one paid to the ministry and one for new students only, in
 * three installments of which the first is already late.
 *
 * @return array{school: School, year: AcademicYear, term: Term, class: SchoolClass}
 */
function intakeWorld(int $seats = 100): array
{
    test()->travelTo('2025-10-01 09:00:00');

    $school = School::create([
        'name' => 'Intake Academy', 'code' => 'INTK', 'slug' => 'intake',
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $year = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2025/26', 'starts_on' => '2025-09-01', 'ends_on' => '2026-07-31',
        'status' => AcademicYearStatus::Current,
    ]);
    $term = Term::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'label' => 'Term 1', 'sequence' => 1,
        'starts_on' => '2025-09-01', 'ends_on' => '2025-12-19', 'week_count' => 16, 'is_current' => true,
    ]);
    $level = Level::create([
        'school_id' => $school->id, 'name' => 'Form 1', 'code' => 'F1', 'ordinal' => 1,
        'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false,
    ]);
    $class = SchoolClass::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'level_id' => $level->id,
        'name' => 'Form 1 A', 'capacity' => $seats,
    ]);

    foreach ([[1, '33.33', '2025-09-15'], [2, '33.33', '2026-01-15'], [3, '33.34', null]] as [$seq, $percent, $due]) {
        FeeInstallmentTemplate::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'seq' => $seq, 'percent' => $percent, 'due_on' => $due,
        ]);
    }

    foreach ([
        ['School fees', '50001.00', true, false, false],
        ['PTA', '10000.00', false, false, false],
        ['Exam registration', '7500.00', false, true, false],
        ['Uniform', '12000.00', false, false, true],
    ] as $index => [$name, $amount, $isSpread, $isPaidToMinistry, $isForNewStudents]) {
        $item = FeeItem::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => $name, 'position' => $index + 1,
            'is_spread' => $isSpread, 'paid_to_ministry' => $isPaidToMinistry, 'new_students_only' => $isForNewStudents,
        ]);
        FeeItemAmount::create(['fee_item_id' => $item->id, 'level_id' => $level->id, 'amount' => $amount]);
    }

    FeePlan::syncFor($school, $year);

    return compact('school', 'year', 'term', 'class');
}

/**
 * @param  array{school: School, year: AcademicYear, term: Term, class: SchoolClass}  $world
 * @param  list<string>  $names
 */
function importNames(array $world, array $names): int
{
    return app(ImportStudents::class)->handle($world['school'], $world['year'], $world['term'], null, array_map(fn (string $name) => [
        'name' => $name, 'class_id' => $world['class']->id, 'date_of_birth' => '2013-04-05', 'gender' => 'female',
        'guardian_name' => 'Mrs Ngum', 'guardian_phone' => '+237 670 14 52 08', 'place_of_birth' => 'Bamenda',
    ], $names), 'intake.csv');
}

/**
 * Everything written for a student, without ids, matricule and times.
 *
 * @return array<string, mixed>
 */
function writtenFor(Student $student): array
{
    $plain = fn (iterable $rows) => collect($rows)
        ->map(fn (object $row) => collect((array) $row)->except(['id', 'student_id', 'invoice_id', 'admission_no'])->all())
        ->all();
    $invoices = DB::table('invoices')->where('student_id', $student->id)->get();
    $invoiceIds = $invoices->pluck('id');

    return [
        'student' => $plain(DB::table('students')->where('id', $student->id)->get()),
        'guardians' => $plain(DB::table('student_guardians')->where('student_id', $student->id)->get()),
        'enrolments' => $plain(DB::table('enrolments')->where('student_id', $student->id)->get()),
        'invoices' => $plain($invoices),
        'lines' => $plain(DB::table('invoice_lines')->whereIn('invoice_id', $invoiceIds)->orderBy('position')->get()),
        'installments' => $plain(DB::table('installments')->whereIn('invoice_id', $invoiceIds)->orderBy('seq')->get()),
    ];
}

test('importing more students does not run more queries', function () {
    $world = intakeWorld();
    $queriesFor = function (array $names) use ($world): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        importNames($world, $names);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $few = $queriesFor(['Abang Rose', 'Bih Glory']);
    $many = $queriesFor(array_map(fn (int $number) => "Student Number {$number}", range(1, 40)));

    expect($many)->toBe($few)
        ->and(Student::count())->toBe(42)
        ->and(Invoice::count())->toBe(42);
});

test('an imported student is recorded and billed like one admitted by hand', function () {
    $world = intakeWorld();

    $admitted = app(AdmitStudent::class)->handle($world['school'], $world['year'], $world['term'], $world['class'], [
        'surname' => 'Tabi', 'given_names' => 'Grace', 'full_name' => 'Tabi Grace', 'date_of_birth' => '2013-04-05',
        'gender' => 'female', 'place_of_birth' => 'Bamenda',
    ], [[
        'relation' => 'guardian', 'name' => 'Mrs Ngum', 'phone' => '+237 670 14 52 08', 'occupation' => null, 'is_main' => true,
    ]], null);
    $byHand = writtenFor($admitted);
    $admitted->update(['full_name' => 'Someone Else']);

    importNames($world, ['Tabi Grace']);
    $imported = Student::where('full_name', 'Tabi Grace')->sole();
    $invoice = $imported->invoices()->sole();

    expect(writtenFor($imported))->toEqual($byHand)
        ->and($invoice->amount_due)->toEqual('79501.00')
        ->and($invoice->status)->toBe(InvoiceStatus::Overdue)
        ->and($invoice->lines()->count())->toBe(4)
        ->and((int) $invoice->installments()->sum('net_due_minor'))->toBe(7950100);
});

test('imported students take the next matricules in file order, after withdrawn students', function () {
    $world = intakeWorld();
    importNames($world, ['Abang Rose', 'Bih Glory']);
    Student::where('full_name', 'Bih Glory')->sole()->delete();

    importNames($world, ['Zeh Paul', 'Achu Brandon']);

    expect(Student::orderBy('admission_no')->pluck('admission_no', 'full_name')->all())->toBe([
        'Abang Rose' => 'INTK-25-0001',
        'Zeh Paul' => 'INTK-25-0003',
        'Achu Brandon' => 'INTK-25-0004',
    ]);
});

test('an import that overfills a class admits nobody', function () {
    $world = intakeWorld(seats: 2);

    expect(fn () => importNames($world, ['Abang Rose', 'Bih Glory', 'Che Emmanuel']))->toThrow(ValidationException::class)
        ->and(Student::count())->toBe(0)
        ->and(Invoice::count())->toBe(0);
});

test('bill lines and payments are indexed by their invoice', function () {
    expect(Schema::hasIndex('invoice_lines', ['invoice_id']))->toBeTrue()
        ->and(Schema::hasIndex('payments', ['invoice_id']))->toBeTrue();
});

test('a workbook with a formatted cell at the edge of the sheet reads only its data', function (string $cell) {
    Storage::fake('local');
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([['Full name', 'Place', 'Phone'], ['Tabi Grace', null, '670145208']]);
    $sheet->getCell($cell)->getStyle()->getFont()->setBold(true);
    (new Xlsx($spreadsheet))->save(Storage::disk('local')->path('intake.xlsx'));

    expect(app(StudentImportDocument::class)->read('intake.xlsx'))->toBe([
        ['Full name', 'Place', 'Phone'],
        [['Tabi Grace', '', '670145208']],
    ]);
})->with(['last row' => 'A1048576', 'last column' => 'XFD2']);
