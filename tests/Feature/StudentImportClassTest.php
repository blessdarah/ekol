<?php

use App\Enums\AcademicYearStatus;
use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Enrolment;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Level;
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
 * A school with two classes this year and one from last year.
 *
 * @return array{school: School, admin: User, a: SchoolClass, b: SchoolClass, past: SchoolClass}
 */
function classImportWorld(string $slug = 'perclass', int $seats = 30): array
{
    Storage::fake('local');
    test()->travelTo('2025-10-01 09:00:00');

    $school = School::create([
        'name' => "Academy {$slug}", 'code' => 'PCLS', 'slug' => $slug,
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Admin]);
    $past = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2024/25', 'starts_on' => '2024-09-01', 'ends_on' => '2025-07-31',
        'status' => AcademicYearStatus::Closed,
    ]);
    $year = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2025/26', 'starts_on' => '2025-09-01', 'ends_on' => '2026-07-31',
        'status' => AcademicYearStatus::Current,
    ]);
    Term::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'label' => 'Term 1', 'sequence' => 1,
        'starts_on' => '2025-09-01', 'ends_on' => '2025-12-19', 'week_count' => 16, 'is_current' => true,
    ]);
    $level = Level::create([
        'school_id' => $school->id, 'name' => 'Form 1', 'code' => 'F1', 'ordinal' => 1,
        'cycle' => SchoolCycle::Secondary, 'subsystem' => 'anglophone', 'uses_series' => false,
    ]);
    FeePlan::create([
        'school_id' => $school->id, 'level_id' => $level->id, 'academic_year_id' => $year->id,
        'annual_amount' => '50000.00', 'currency' => 'XAF', 'is_active' => true,
    ]);
    $class = fn (AcademicYear $in, string $name) => SchoolClass::create([
        'school_id' => $school->id, 'academic_year_id' => $in->id, 'level_id' => $level->id, 'name' => $name, 'capacity' => $seats,
    ]);

    return ['school' => $school, 'admin' => $admin, 'a' => $class($year, 'Form 1 A'), 'b' => $class($year, 'Form 1 B'), 'past' => $class($past, 'Form 1 A')];
}

function importUrl(string $path = ''): string
{
    return 'http://perclass.ekol.test/students/import'.$path;
}

/**
 * Upload a CSV into a class.
 *
 * @param  list<string>  $lines
 */
function uploadInto(?string $classId, array $lines): TestResponse
{
    return test()->post(importUrl(), [
        'class_id' => $classId,
        'file' => UploadedFile::fake()->createWithContent('form-1.csv', implode("\n", $lines)),
    ]);
}

const PLAIN_HEADER = 'Full name,Date of birth,Gender,Guardian name,Guardian phone';
const PLAIN_MAPPING = ['full_name' => 0, 'date_of_birth' => 1, 'gender' => 2, 'guardian_name' => 3, 'guardian_phone' => 4];

test('a file without a class column puts every student in the chosen class and bills them', function () {
    $world = classImportWorld();
    $this->actingAs($world['admin']);

    uploadInto($world['b']->id, [
        PLAIN_HEADER,
        'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208',
        'Bih Paul,2013-02-03,Boy,Mr Bih,670145209',
    ])->assertSessionHasNoErrors()->assertRedirect(route('students.import'));
    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page
        ->where('step', 'match')->where('className', 'Form 1 B')->where('guess.class', null));
    $this->post(importUrl('/mapping'), ['mapping' => PLAIN_MAPPING])->assertSessionHasNoErrors();
    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page
        ->where('step', 'check')->where('className', 'Form 1 B')->where('report.ready', 2));
    $this->post(importUrl('/run'))->assertRedirect(route('students'));

    expect(Enrolment::where('school_class_id', $world['b']->id)->count())->toBe(2)
        ->and(Enrolment::count())->toBe(2)
        ->and(Invoice::pluck('amount_due')->map(fn ($amount) => (float) $amount)->all())->toBe([50000.0, 50000.0]);
});

test('a row that names another class is flagged and never imported', function () {
    $world = classImportWorld();
    $this->actingAs($world['admin']);

    uploadInto($world['a']->id, [
        PLAIN_HEADER.',Class',
        'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208, form 1  a',
        'Bih Paul,2013-02-03,Boy,Mr Bih,670145209,Form 1 B',
        'Che Ann,2013-03-04,Girl,Mr Che,670145210,',
    ]);
    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page->where('guess.class', 5));
    $this->post(importUrl('/mapping'), ['mapping' => [...PLAIN_MAPPING, 'class' => 5]]);
    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page
        ->where('report.ready', 2)
        ->has('report.problems', 1)
        ->where('report.problems.0.row', 3)
        ->where('report.problems.0.problem', 'Class is "Form 1 B", not "Form 1 A"'));
    $this->post(importUrl('/run'));

    expect(Student::orderBy('full_name')->pluck('full_name')->all())->toBe(['Abang Rose', 'Che Ann'])
        ->and(Enrolment::where('school_class_id', $world['a']->id)->count())->toBe(2)
        ->and(Enrolment::where('school_class_id', $world['b']->id)->count())->toBe(0);
});

test('rows beyond the seats left in the chosen class are flagged', function () {
    $world = classImportWorld(seats: 1);
    $this->actingAs($world['admin']);

    uploadInto($world['a']->id, [
        PLAIN_HEADER,
        'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208',
        'Bih Paul,2013-02-03,Boy,Mr Bih,670145209',
    ]);
    $this->post(importUrl('/mapping'), ['mapping' => PLAIN_MAPPING]);

    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page
        ->where('report.ready', 1)
        ->where('report.problems.0.problem', 'Class "Form 1 A" is full, 1 of 1'));
});

test('the class must be one of the school’s classes this year', function (string $which) {
    $world = classImportWorld();
    $foreign = classImportWorld('elsewhere');
    $this->actingAs($world['admin']);

    uploadInto(match ($which) {
        'none' => null,
        'last year' => $world['past']->id,
        'another school' => $foreign['a']->id,
    }, [PLAIN_HEADER, 'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208'])->assertSessionHasErrors('class_id');

    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with(['none', 'last year', 'another school']);

test('an import whose class was removed starts again', function () {
    $world = classImportWorld();
    $this->actingAs($world['admin']);
    uploadInto($world['a']->id, [PLAIN_HEADER, 'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208']);
    $this->post(importUrl('/mapping'), ['mapping' => PLAIN_MAPPING]);

    $world['a']->delete();

    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page->where('step', 'upload')->has('classes', 1));
    $this->post(importUrl('/run'))->assertNotFound();
    expect(Student::count())->toBe(0);
});

test('opening the import from a class has that class chosen', function () {
    $world = classImportWorld();
    $foreign = classImportWorld('elsewhere');
    $this->actingAs($world['admin']);

    $this->get(importUrl('?class='.$world['b']->id))->assertInertia(fn (Assert $page) => $page
        ->where('step', 'upload')->has('classes', 2)->where('chosenClass', $world['b']->id));
    $this->get(importUrl('?class='.$foreign['b']->id))->assertInertia(fn (Assert $page) => $page->where('chosenClass', null));

    uploadInto($world['a']->id, [PLAIN_HEADER, 'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208']);

    $this->get(importUrl('?class='.$world['b']->id))->assertInertia(fn (Assert $page) => $page
        ->where('step', 'upload')->where('chosenClass', $world['b']->id));
    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page->where('step', 'match')->where('className', 'Form 1 A'));
});

test('row problems are given in French to someone who reads French', function () {
    $world = classImportWorld();
    $world['admin']->forceFill(['locale' => 'fr'])->save();
    $this->actingAs($world['admin']);
    uploadInto($world['a']->id, [PLAIN_HEADER.',Class', 'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208,Form 1 B']);
    $this->post(importUrl('/mapping'), ['mapping' => [...PLAIN_MAPPING, 'class' => 5]]);

    $this->get(importUrl())->assertInertia(fn (Assert $page) => $page
        ->where('report.problems.0.problem', 'La classe est « Form 1 B », pas « Form 1 A »'));
});

test('staff who do not manage students cannot import into a class', function () {
    $world = classImportWorld();
    $this->actingAs(User::factory()->create(['school_id' => $world['school']->id, 'role' => UserRole::Teacher]));

    uploadInto($world['a']->id, [PLAIN_HEADER, 'Abang Rose,2013-01-02,Girl,Mrs Abang,670145208'])->assertForbidden();
});
