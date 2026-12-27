<?php

use App\Enums\AcademicYearStatus;
use App\Enums\AssessmentState;
use App\Enums\SchoolCycle;
use App\Enums\SchoolSection;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\AssessmentPlan;
use App\Models\AssessmentSubject;
use App\Models\AuditEvent;
use App\Models\ClassSubject;
use App\Models\Level;
use App\Models\PendingRegistration;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

const SECTIONS_URL = 'http://sections.ekol.test';

/**
 * A school on 1 October 2025 with the given sections and one level, with
 * one class, for each given cycle.
 *
 * @param  list<string>  $sections
 * @param  list<string>  $cycles
 * @return array{school: School, admin: User, year: AcademicYear, term: Term, levels: array<string, Level>, classes: array<string, SchoolClass>}
 */
function sectionsWorld(array $sections, array $cycles = []): array
{
    test()->travelTo('2025-10-01 09:00:00');

    $school = School::create([
        'name' => 'Sections School', 'code' => 'SEC', 'slug' => 'sections',
        'sections' => $sections, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $admin = User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Admin]);
    $year = AcademicYear::create([
        'school_id' => $school->id, 'label' => '2025/26', 'starts_on' => '2025-09-01',
        'ends_on' => '2026-07-31', 'status' => AcademicYearStatus::Current,
    ]);
    $term = Term::create([
        'school_id' => $school->id, 'academic_year_id' => $year->id, 'label' => 'Term 1', 'sequence' => 1,
        'starts_on' => '2025-09-01', 'ends_on' => '2025-12-19', 'week_count' => 16, 'is_current' => true,
    ]);
    $levels = [];
    $classes = [];

    foreach ($cycles as $index => $cycle) {
        $levels[$cycle] = Level::create([
            'school_id' => $school->id, 'name' => "Level {$cycle}", 'code' => 'L'.$index,
            'ordinal' => $index + 1, 'cycle' => $cycle, 'subsystem' => 'anglophone', 'uses_series' => false,
        ]);
        $classes[$cycle] = SchoolClass::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'level_id' => $levels[$cycle]->id, 'name' => "Class {$cycle}", 'capacity' => 40,
        ]);
    }

    return compact('school', 'admin', 'year', 'term', 'levels', 'classes');
}

function sectionsTeacher(School $school): User
{
    return User::factory()->create(['school_id' => $school->id, 'role' => UserRole::Teacher]);
}

function sectionsLesson(SchoolClass $class, string $name, ?User $teacher = null): ClassSubject
{
    $subject = Subject::create([
        'school_id' => $class->school_id, 'code' => mb_strtoupper($name), 'name' => $name,
        'department' => 'General', 'weekly_periods' => 4, 'coefficient' => 1,
    ]);

    return ClassSubject::create([
        'school_id' => $class->school_id, 'school_class_id' => $class->id,
        'subject_id' => $subject->id, 'staff_id' => $teacher?->id, 'weekly_periods' => 4,
    ]);
}

function giveClassTo(array $world, SchoolClass $class, ?User $teacher): void
{
    test()->actingAs($world['admin'])
        ->patch(SECTIONS_URL."/classes/classes/{$class->id}", [
            'name' => $class->name, 'capacity' => $class->capacity,
            'form_master_id' => $teacher?->id, 'home_room_id' => null,
        ])
        ->assertSessionHasNoErrors();
}

/**
 * @param  list<string>  $levelIds
 * @return array<string, mixed>
 */
function sectionsPlan(array $world, array $levelIds): array
{
    return [
        'name' => 'Sequence 1', 'kind' => 'sequence', 'term_id' => $world['term']->id,
        'held_from' => '2025-09-15', 'held_until' => '2025-09-26',
        'window_starts_on' => '2025-09-15', 'window_ends_on' => '2025-10-08',
        'level_ids' => $levelIds, 'schedule' => true,
    ];
}

/**
 * @param  mixed  $sections
 * @return array<string, mixed>
 */
function sectionsSchoolStep($sections): array
{
    return [
        'name' => 'Bright Kids', 'code' => 'BKS', 'slug' => 'brightkids', 'ownership' => 'government',
        'region' => 'North West', 'town' => 'Bamenda', 'subsystem' => 'anglophone', 'sections' => $sections,
    ];
}

test('every cycle belongs to a section and only nursery is not assessed', function () {
    expect(array_map(fn (SchoolCycle $cycle) => $cycle->section(), SchoolCycle::cases()))
        ->toBe([SchoolSection::Nursery, SchoolSection::Primary, SchoolSection::Secondary, SchoolSection::Secondary])
        ->and(SchoolCycle::assessed())->toBe(['primary', 'secondary', 'high_school']);
});

test('a school saved without sections runs the secondary section', function () {
    $school = School::create(['name' => 'Old School', 'code' => 'OLD', 'slug' => 'old', 'currency' => 'XAF', 'timezone' => 'Africa/Douala']);

    expect($school->fresh()->sections->all())->toBe([SchoolSection::Secondary])
        ->and($school->fresh()->cycles())->toBe(['secondary', 'high_school']);
});

test('registration needs at least one known section, each once', function (array $sections, string $error) {
    Mail::fake();

    $this->post('/register/school', sectionsSchoolStep($sections))->assertSessionHasErrors($error);
})->with([
    'none' => [[], 'sections'],
    'unknown' => [['university'], 'sections.0'],
    'repeated' => [['primary', 'primary'], 'sections.0'],
]);

test('the sections chosen at registration reach the school in school order', function (array $chosen, array $saved) {
    Mail::fake();
    $this->post('/register/school', sectionsSchoolStep($chosen))->assertSessionHasNoErrors();

    [$pending, $code] = PendingRegistration::stage(session('registration.school'), [
        'full_name' => 'Ada Founder', 'role' => UserRole::Admin->value, 'email' => 'ada@example.com',
        'phone' => '+237600000001', 'password' => 'password123',
    ]);
    expect($pending->attempt($code))->toBeTrue();
    $pending->bootstrap();

    expect(School::where('slug', 'brightkids')->firstOrFail()->sections->map->value->all())->toBe($saved);
})->with([
    'one' => [['primary'], ['primary']],
    'several' => [['secondary', 'nursery', 'primary'], ['nursery', 'primary', 'secondary']],
]);

test('a registration started before sections existed becomes a secondary school', function () {
    Mail::fake();
    $school = sectionsSchoolStep([]);
    unset($school['sections']);

    [$pending, $code] = PendingRegistration::stage($school, [
        'full_name' => 'Ada Founder', 'role' => UserRole::Admin->value, 'email' => 'ada@example.com',
        'phone' => '+237600000001', 'password' => 'password123',
    ]);
    expect($pending->attempt($code))->toBeTrue();
    $pending->bootstrap();

    expect(School::where('slug', 'brightkids')->firstOrFail()->sections->all())->toBe([SchoolSection::Secondary]);
});

test('School Setup adds a section and records it', function () {
    $world = sectionsWorld(['secondary']);

    $this->actingAs($world['admin'])
        ->patch(SECTIONS_URL.'/setup/profile', ['sections' => ['secondary', 'primary']])
        ->assertSessionHasNoErrors();

    expect($world['school']->fresh()->sections->map->value->all())->toBe(['primary', 'secondary'])
        ->and(AuditEvent::where('action', 'profile_updated')->count())->toBe(1);
});

test('School Setup keeps the last section and any section that has levels', function (array $sections) {
    $world = sectionsWorld(['primary', 'secondary'], ['high_school']);

    $this->actingAs($world['admin'])
        ->patch(SECTIONS_URL.'/setup/profile', ['sections' => $sections])
        ->assertSessionHasErrors('sections');

    expect($world['school']->fresh()->sections->map->value->all())->toBe(['primary', 'secondary']);
})->with(['none left' => [[]], 'secondary in use' => [['primary']]]);

test('a section without levels can be removed', function () {
    $world = sectionsWorld(['primary', 'secondary'], ['high_school']);

    $this->actingAs($world['admin'])
        ->patch(SECTIONS_URL.'/setup/profile', ['sections' => ['secondary']])
        ->assertSessionHasNoErrors();

    expect($world['school']->fresh()->sections->all())->toBe([SchoolSection::Secondary]);
});

test('a teacher cannot change the sections', function () {
    $world = sectionsWorld(['secondary']);

    $this->actingAs(sectionsTeacher($world['school']))
        ->patch(SECTIONS_URL.'/setup/profile', ['sections' => ['primary']])
        ->assertForbidden();

    expect($world['school']->fresh()->sections->all())->toBe([SchoolSection::Secondary]);
});

test('primary levels added after secondary ones come first in the school and in promotion', function () {
    $world = sectionsWorld(['nursery', 'primary', 'secondary']);

    foreach (['anglophone_full', 'anglophone_primary', 'anglophone_nursery'] as $key) {
        $levels = array_map(fn (array $level) => $level[1], config("level_templates.{$key}.levels"));

        $this->actingAs($world['admin'])
            ->post(SECTIONS_URL.'/classes/levels/templates', ['set' => $key, 'levels' => array_map(fn (string $code) => ['code' => $code, 'class_count' => 1], $levels)])
            ->assertSessionHasNoErrors();
    }

    $levels = Level::where('school_id', $world['school']->id)->orderBy('ordinal')->get();
    $next = $world['school']->successorLevels();
    $after = fn (string $name) => $levels->firstWhere('id', $next[$levels->firstWhere('name', $name)->id] ?? null)?->name;

    expect($levels->first()->name)->toBe('Nursery 1')
        ->and($levels->pluck('ordinal')->all())->toBe(range(1, $levels->count()))
        ->and($after('Nursery 2'))->toBe('Class 1')
        ->and($after('Class 6'))->toBe('Form 1')
        ->and($after('Upper Sixth'))->toBeNull();
});

test('Class 6 is a final year in a school without a secondary section', function () {
    $world = sectionsWorld(['primary']);

    foreach (['Class 5', 'Class 6'] as $index => $name) {
        $this->actingAs($world['admin'])
            ->post(SECTIONS_URL.'/classes/levels', [
                'name' => $name, 'code' => 'C'.($index + 5), 'cycle' => 'primary',
                'subsystem' => 'anglophone', 'uses_series' => false, 'class_count' => 1,
            ])
            ->assertSessionHasNoErrors();
    }

    $levels = Level::orderBy('ordinal')->get()->keyBy('name');

    expect($world['school']->successorLevels())->toBe([$levels['Class 5']->id => $levels['Class 6']->id]);
});

test('level and subject pages offer and accept only the school’s sections', function () {
    $world = sectionsWorld(['nursery', 'primary']);
    $this->actingAs($world['admin']);

    $this->get(SECTIONS_URL.'/classes/levels/new')
        ->assertInertia(fn (Assert $page) => $page->where('cycles', ['nursery', 'primary']));
    $this->get(SECTIONS_URL.'/classes/levels/templates')
        ->assertInertia(fn (Assert $page) => $page->has('sets', 4));
    $this->get(SECTIONS_URL.'/classes/subjects/templates')
        ->assertInertia(fn (Assert $page) => $page->has('sets', 1)->where('sets.0.key', 'primary'));

    $this->post(SECTIONS_URL.'/classes/levels', [
        'name' => 'Form 1', 'code' => 'F1', 'cycle' => 'secondary',
        'subsystem' => 'anglophone', 'uses_series' => false, 'class_count' => 1, 'capacity' => 40,
    ])->assertSessionHasErrors('cycle');
    $this->post(SECTIONS_URL.'/classes/levels/templates', ['set' => 'anglophone_full', 'levels' => [['code' => 'F1', 'class_count' => 1]]])
        ->assertNotFound();

    expect(Level::count())->toBe(0);
});

test('a class teacher takes the subjects nobody has and leaves specialists alone', function () {
    $world = sectionsWorld(['primary'], ['primary']);
    $class = $world['classes']['primary'];
    [$teacher, $specialist] = [sectionsTeacher($world['school']), sectionsTeacher($world['school'])];
    $english = sectionsLesson($class, 'English');
    $music = sectionsLesson($class, 'Music', $specialist);

    giveClassTo($world, $class, $teacher);

    expect($english->fresh()->staff_id)->toBe($teacher->id)
        ->and($music->fresh()->staff_id)->toBe($specialist->id);
});

test('a new class teacher takes over the subjects of the one before, and clearing leaves them without a teacher', function () {
    $world = sectionsWorld(['nursery'], ['nursery']);
    $class = $world['classes']['nursery'];
    [$first, $second, $specialist] = [sectionsTeacher($world['school']), sectionsTeacher($world['school']), sectionsTeacher($world['school'])];
    $songs = sectionsLesson($class, 'Songs');
    $dance = sectionsLesson($class, 'Dance', $specialist);

    giveClassTo($world, $class, $first);
    giveClassTo($world, $class, $second);
    expect($songs->fresh()->staff_id)->toBe($second->id);

    giveClassTo($world, $class, null);
    expect($songs->fresh()->staff_id)->toBeNull()
        ->and($dance->fresh()->staff_id)->toBe($specialist->id);
});

test('a form master does not take the subjects of a secondary class', function () {
    $world = sectionsWorld(['secondary'], ['secondary']);
    $class = $world['classes']['secondary'];
    $lesson = sectionsLesson($class, 'English');

    giveClassTo($world, $class, sectionsTeacher($world['school']));

    expect($lesson->fresh()->staff_id)->toBeNull();
});

test('a subject added later goes to the class teacher in primary only', function () {
    $world = sectionsWorld(['primary', 'secondary'], ['primary', 'secondary']);
    $teacher = sectionsTeacher($world['school']);
    ['primary' => $primary, 'secondary' => $secondary] = $world['classes'];
    giveClassTo($world, $primary, $teacher);
    giveClassTo($world, $secondary, $teacher);

    $this->actingAs($world['admin'])
        ->post(SECTIONS_URL.'/classes/subjects', [
            'name' => 'Science', 'code' => 'SCI', 'coefficient' => 1, 'department' => 'General',
            'domain' => 'general', 'note' => null, 'mode' => 'draft',
            'classes' => [
                ['class_id' => $primary->id, 'staff_id' => null, 'weekly_periods' => 3],
                ['class_id' => $secondary->id, 'staff_id' => null, 'weekly_periods' => 3],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect(ClassSubject::where('school_class_id', $primary->id)->sole()->staff_id)->toBe($teacher->id)
        ->and(ClassSubject::where('school_class_id', $secondary->id)->sole()->staff_id)->toBeNull();
});

test('the primary subject set gives each subject to the class teacher', function () {
    $world = sectionsWorld(['primary'], ['primary']);
    $class = $world['classes']['primary'];
    $teacher = sectionsTeacher($world['school']);
    giveClassTo($world, $class, $teacher);

    $this->actingAs($world['admin'])
        ->post(SECTIONS_URL.'/classes/subjects/templates', [
            'set' => 'primary',
            'subjects' => [
                ['code' => 'P-ENG', 'classes' => [['class_id' => $class->id, 'staff_id' => null, 'weekly_periods' => 6]]],
                ['code' => 'P-MATH', 'classes' => [['class_id' => $class->id, 'staff_id' => null, 'weekly_periods' => 6]]],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect(Subject::orderBy('code')->pluck('name')->all())->toBe(['English Language', 'Mathematics'])
        ->and(ClassSubject::where('staff_id', $teacher->id)->count())->toBe(2);
});

test('a nursery-only school has no prepared subject set and secondary sets are refused', function () {
    $world = sectionsWorld(['nursery'], ['nursery']);
    $this->actingAs($world['admin']);

    $this->get(SECTIONS_URL.'/classes/subjects/templates')
        ->assertInertia(fn (Assert $page) => $page->has('sets', 0));
    $this->post(SECTIONS_URL.'/classes/subjects/templates', ['set' => 'secondary', 'subjects' => [['code' => 'MATH-101', 'classes' => []]]])
        ->assertNotFound();
});

test('mark sheets not yet submitted follow the new class teacher', function () {
    $world = sectionsWorld(['primary'], ['primary']);
    $class = $world['classes']['primary'];
    [$first, $second] = [sectionsTeacher($world['school']), sectionsTeacher($world['school'])];
    sectionsLesson($class, 'English');
    sectionsLesson($class, 'Science');
    giveClassTo($world, $class, $first);

    $this->actingAs($world['admin'])
        ->post(SECTIONS_URL.'/assessments', sectionsPlan($world, [$world['levels']['primary']->id]))
        ->assertSessionHasNoErrors();
    $submitted = AssessmentSubject::firstOrFail();
    $submitted->update(['submitted_at' => now()]);

    giveClassTo($world, $class, $second);
    $this->get(SECTIONS_URL.'/assessments/progress')
        ->assertInertia(fn (Assert $page) => $page->where('classes.0.class_teacher', true));

    expect($submitted->fresh()->examiner_id)->toBe($first->id)
        ->and(AssessmentSubject::whereKeyNot($submitted->id)->sole()->examiner_id)->toBe($second->id);
});

test('nursery stays out of assessments in a mixed school', function () {
    $world = sectionsWorld(['nursery', 'primary'], ['nursery', 'primary']);
    ['nursery' => $nursery, 'primary' => $primary] = $world['levels'];
    $this->actingAs($world['admin']);

    $this->get(SECTIONS_URL.'/assessments/new')
        ->assertInertia(fn (Assert $page) => $page->has('levels', 1)->where('levels.0.id', $primary->id));
    $this->post(SECTIONS_URL.'/assessments', sectionsPlan($world, [$nursery->id, $primary->id]))
        ->assertSessionHasErrors('level_ids.0');
    $this->post(SECTIONS_URL."/assessments/terms/{$world['term']->id}/usual")->assertSessionHasNoErrors();

    expect(AssessmentPlan::where('state', AssessmentState::Draft)->count())->toBe(3)
        ->and(AssessmentPlan::firstOrFail()->level_ids)->toBe([$primary->id]);
});

test('a nursery-only school gets no usual assessments', function () {
    $world = sectionsWorld(['nursery'], ['nursery']);

    $this->actingAs($world['admin'])
        ->post(SECTIONS_URL."/assessments/terms/{$world['term']->id}/usual")
        ->assertSessionHasErrors('term');

    expect(AssessmentPlan::count())->toBe(0);
});
