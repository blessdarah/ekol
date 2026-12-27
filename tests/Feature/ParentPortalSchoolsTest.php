<?php

use App\Enums\SchoolCycle;
use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A school with one student whose guardian answers on 677 12 34 56.
 *
 * @return array{School, Student}
 */
function portalSchool(): array
{
    Notification::fake();
    $school = School::create([
        'name' => 'Portal Academy', 'code' => 'PORT', 'slug' => 'portal', 'town' => 'Bamenda',
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
    $student = Student::create([
        'school_id' => $school->id, 'admission_no' => 'PORT-25-0001', 'full_name' => 'Achu Brandon', 'gender' => 'male',
        'date_of_birth' => '2013-01-01', 'guardian_name' => 'Mr. Achu', 'guardian_phone' => '677123456', 'admitted_on' => '2025-09-01',
    ]);

    return [$school, $student];
}

dataset('closed schools', [
    'demo' => [['is_demo' => true, 'demo_expires_at' => '2099-01-01']],
    'suspended' => [['suspended_at' => '2025-01-01']],
]);

test('parents cannot find a demo or suspended school, and no code is sent for it', function (array $state) {
    [$school] = portalSchool();
    $child = ['school' => 'portal', 'matricule' => 'PORT-25-0001', 'phone' => '677123456'];

    $this->getJson('http://ekol.test/parents/schools?q=portal')->assertJsonCount(1, 'schools');
    $school->forceFill($state)->save();

    $this->getJson('http://ekol.test/parents/schools?q=portal')->assertJsonCount(0, 'schools');
    $this->get('http://ekol.test/parents?school=portal')->assertInertia(fn (Assert $page) => $page->where('school', null));
    $this->post('http://ekol.test/parents', $child)->assertSessionHasErrors('school');
    Notification::assertNothingSent();
})->with('closed schools');

test('a parent already inside is let out once the school is closed to parents', function (array $state) {
    [$school, $student] = portalSchool();
    $inside = ['parent' => ['school_id' => $school->id, 'student_id' => $student->id, 'phone' => '677123456']];

    $this->withSession($inside)->get('http://ekol.test/parents/home')->assertOk();
    $school->forceFill($state)->save();

    foreach (['home', 'attendance', 'fees'] as $page) {
        $this->withSession($inside)->get("http://ekol.test/parents/{$page}")->assertRedirect(route('parents'));
    }
})->with('closed schools');

test('a code asked for before the school closed opens nothing', function (array $state) {
    [$school, $student] = portalSchool();
    $waiting = ['parent_pending' => [
        'school_id' => $school->id, 'student_id' => $student->id, 'phone' => '677123456',
        'code_hash' => hash('sha256', '123456'), 'expires_at' => now()->addMinutes(5)->getTimestamp(),
        'attempts' => 0, 'sent_at' => now()->subMinutes(2)->getTimestamp(),
    ]];
    $school->forceFill($state)->save();

    $this->withSession($waiting)->get('http://ekol.test/parents/verify')->assertRedirect(route('parents'));
    $this->withSession($waiting)->post('http://ekol.test/parents/verify/resend')->assertRedirect(route('parents'));
    $this->withSession($waiting)->post('http://ekol.test/parents/verify', ['code' => '123456'])
        ->assertRedirect(route('parents'))
        ->assertSessionMissing('parent');
    Notification::assertNothingSent();
})->with('closed schools');

test('the main address does not show the school visited before', function (string $path) {
    [$school] = portalSchool();

    $this->withSession(['school_id' => $school->id])->get("http://ekol.test{$path}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('school', null)
            ->where('term', null)
            ->where('feeBadge', null)
            ->where('demoSchool', null));
})->with(['/parents', '/register']);
