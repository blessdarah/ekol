<?php

use App\Enums\AnnouncementStatus;
use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\AuditEvent;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-15 10:00:00');
});

function newsSchool(string $slug = 'newsa'): School
{
    return School::create([
        'name' => "Academy {$slug}", 'code' => Str::upper($slug), 'slug' => $slug,
        'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala',
    ]);
}

function newsUser(School $school, UserRole $role, array $overrides = []): User
{
    return User::factory()->create(['school_id' => $school->id, 'role' => $role, ...$overrides]);
}

/** An announcement published an hour ago, unless told otherwise. */
function announcement(School $school, array $overrides = []): Announcement
{
    return Announcement::create([
        'school_id' => $school->id, 'kind' => 'general', 'title' => 'Staff meeting',
        'body' => 'We meet in the hall at 14:30.', 'publish_at' => now()->subHour(), ...$overrides,
    ]);
}

/** What the announcement form sends. */
function announcementForm(array $overrides = []): array
{
    return [
        'intent' => 'now', 'kind' => 'meeting', 'title' => 'Staff meeting', 'body' => 'We meet in the hall at 14:30.',
        'title_fr' => null, 'body_fr' => null, 'publish_on' => null, 'publish_time' => null, ...$overrides,
    ];
}

test('an administrator publishes an announcement and teachers see it at once', function () {
    $school = newsSchool();
    $admin = newsUser($school, UserRole::Admin);
    $teacher = newsUser($school, UserRole::Teacher);

    $this->actingAs($admin)
        ->post('http://newsa.ekol.test/announcements', announcementForm())
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $saved = Announcement::sole();
    expect($saved->status())->toBe(AnnouncementStatus::Published)
        ->and($saved->school_id)->toBe($school->id)
        ->and($saved->author_id)->toBe($admin->id)
        ->and(AuditEvent::where('entity', 'announcement')->sole()->only(['action', 'entity_id', 'actor_id']))
        ->toBe(['action' => 'published', 'entity_id' => $saved->id, 'actor_id' => $admin->id]);

    $this->actingAs($teacher)
        ->get('http://newsa.ekol.test/my-announcements')
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/announcements')
            ->has('announcements', 1)
            ->where('announcements.0.title', 'Staff meeting')
            ->where('announcements.0.unread', true));
});

test('a draft needs only a title, and teachers cannot open it', function () {
    $school = newsSchool();
    $admin = newsUser($school, UserRole::Principal);
    $teacher = newsUser($school, UserRole::Teacher);

    $this->actingAs($admin)
        ->post('http://newsa.ekol.test/announcements', announcementForm(['intent' => 'draft', 'body' => null, 'title_fr' => 'Réunion']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('announcements'));

    $draft = Announcement::sole();
    expect($draft->status())->toBe(AnnouncementStatus::Draft);

    $this->actingAs($teacher)->get("http://newsa.ekol.test/my-announcements/{$draft->id}")->assertNotFound();
    $this->actingAs($teacher)
        ->get('http://newsa.ekol.test/my-announcements')
        ->assertInertia(fn (Assert $page) => $page->has('announcements', 0)->where('announcementBadge', null));
});

test('a scheduled announcement shows by itself at the time on the school’s clock', function () {
    $school = newsSchool();
    $admin = newsUser($school, UserRole::Admin);
    $teacher = newsUser($school, UserRole::Teacher);

    $this->actingAs($admin)
        ->post('http://newsa.ekol.test/announcements', announcementForm(['intent' => 'schedule', 'publish_on' => '2026-12-16', 'publish_time' => '07:00']))
        ->assertSessionHasNoErrors();

    $saved = Announcement::sole();
    // Douala is an hour ahead of UTC.
    expect($saved->publish_at->utc()->format('Y-m-d H:i'))->toBe('2026-12-16 06:00');

    $this->travelTo('2026-12-16 05:59:00');
    $this->actingAs($teacher)->get("http://newsa.ekol.test/my-announcements/{$saved->id}")->assertNotFound();

    $this->travelTo('2026-12-16 06:00:00');
    $this->actingAs($teacher)->get("http://newsa.ekol.test/my-announcements/{$saved->id}")->assertOk();
});

test('an announcement cannot go out unfinished or at a time already past', function (array $form, string $field) {
    $school = newsSchool();

    $this->actingAs(newsUser($school, UserRole::Admin))
        ->post('http://newsa.ekol.test/announcements', announcementForm($form))
        ->assertSessionHasErrors($field);

    expect(Announcement::count())->toBe(0);
})->with([
    'no title' => [['title' => ''], 'title'],
    'no text' => [['body' => ''], 'body'],
    'French title without its text' => [['title_fr' => 'Réunion'], 'body_fr'],
    'French text without its title' => [['body_fr' => 'Nous nous réunissons.'], 'title_fr'],
    'unknown kind' => [['kind' => 'party'], 'kind'],
    'scheduled without a time' => [['intent' => 'schedule', 'publish_on' => '2026-12-16'], 'publish_time'],
    // 10:30 in Douala is 09:30 UTC, half an hour ago.
    'scheduled in the past' => [['intent' => 'schedule', 'publish_on' => '2026-12-15', 'publish_time' => '10:30'], 'publish_on'],
]);

test('a published announcement can be corrected but not taken back to a draft', function () {
    $school = newsSchool();
    $admin = newsUser($school, UserRole::Admin);
    $sent = announcement($school);
    $publishedAt = $sent->publish_at->toDateTimeString();

    $this->actingAs($admin)
        ->put("http://newsa.ekol.test/announcements/{$sent->id}", announcementForm(['intent' => 'draft', 'title' => 'Hidden']))
        ->assertSessionHasErrors('intent');
    expect($sent->refresh()->title)->toBe('Staff meeting');

    $this->actingAs($admin)
        ->put("http://newsa.ekol.test/announcements/{$sent->id}", announcementForm(['title' => 'Staff meeting, 15:00']))
        ->assertSessionHasNoErrors();

    $sent->refresh();
    expect($sent->title)->toBe('Staff meeting, 15:00')
        ->and($sent->publish_at->toDateTimeString())->toBe($publishedAt)
        ->and($sent->edited_at)->not->toBeNull();
});

test('a scheduled announcement can be published early or put back to drafts, once', function () {
    $school = newsSchool();
    $admin = newsUser($school, UserRole::Admin);
    $first = announcement($school, ['publish_at' => now()->addDay()]);
    $second = announcement($school, ['publish_at' => now()->addDay()]);

    $this->actingAs($admin)->post("http://newsa.ekol.test/announcements/{$first->id}/publish")->assertRedirect();
    $this->actingAs($admin)->post("http://newsa.ekol.test/announcements/{$second->id}/unschedule")->assertRedirect();

    expect($first->refresh()->status())->toBe(AnnouncementStatus::Published)
        ->and($second->refresh()->status())->toBe(AnnouncementStatus::Draft);

    // Too late: teachers can already see it.
    $this->actingAs($admin)->post("http://newsa.ekol.test/announcements/{$first->id}/unschedule");
    expect($first->refresh()->status())->toBe(AnnouncementStatus::Published);

    // A draft may be unfinished, so it is not published from here.
    $this->actingAs($admin)->post("http://newsa.ekol.test/announcements/{$second->id}/publish");
    expect($second->refresh()->status())->toBe(AnnouncementStatus::Draft);
});

test('removing an announcement takes it from teachers and leaves its text in the audit trail', function () {
    $school = newsSchool();
    $teacher = newsUser($school, UserRole::Teacher);
    $sent = announcement($school);
    $sent->markReadBy($teacher);

    $this->actingAs(newsUser($school, UserRole::Admin))
        ->delete("http://newsa.ekol.test/announcements/{$sent->id}")
        ->assertRedirect(route('announcements'));

    expect(Announcement::count())->toBe(0)
        ->and(AnnouncementRead::count())->toBe(0)
        ->and(AuditEvent::where('entity_id', $sent->id)->where('action', 'deleted')->sole()->diff['body'])->toBe('We meet in the hall at 14:30.');
    $this->actingAs($teacher)->get("http://newsa.ekol.test/my-announcements/{$sent->id}")->assertNotFound();
});

test('teachers read newest first, and opening one marks it read once', function () {
    $school = newsSchool();
    $teacher = newsUser($school, UserRole::Teacher);
    announcement($school, ['title' => 'Older', 'publish_at' => now()->subDays(3)]);
    $newest = announcement($school, ['title' => 'Newest']);
    announcement($school, ['title' => 'Tomorrow', 'publish_at' => now()->addDay()]);

    $this->actingAs($teacher)
        ->get('http://newsa.ekol.test/my-announcements')
        ->assertInertia(fn (Assert $page) => $page
            ->where('announcements', fn ($listed) => collect($listed)->pluck('title')->all() === ['Newest', 'Older'])
            ->where('announcementBadge', 2));

    $this->actingAs($teacher)->get("http://newsa.ekol.test/my-announcements/{$newest->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/announcement')
            ->where('announcement.body', 'We meet in the hall at 14:30.')
            ->where('announcementBadge', 1));
    $this->travel(5)->minutes();
    $this->actingAs($teacher)->get("http://newsa.ekol.test/my-announcements/{$newest->id}")->assertOk();

    expect(AnnouncementRead::sole()->read_at->toDateTimeString())->toBe('2026-12-15 10:00:00');
});

test('each teacher reads the text for her language, and English when there is no French', function () {
    $school = newsSchool();
    $french = newsUser($school, UserRole::Teacher, ['locale' => 'fr']);
    $english = newsUser($school, UserRole::Teacher, ['locale' => 'en']);
    announcement($school, ['title_fr' => 'Réunion du personnel', 'body_fr' => 'Rendez-vous dans la salle à 14 h 30.']);
    announcement($school, ['title' => 'English only', 'publish_at' => now()->subHours(2)]);

    $titles = fn (User $reader) => collect($this->actingAs($reader)
        ->get('http://newsa.ekol.test/my-announcements')
        ->inertiaProps('announcements'))->pluck('title')->all();

    expect($titles($french))->toBe(['Réunion du personnel', 'English only'])
        ->and($titles($english))->toBe(['Staff meeting', 'English only']);
});

test('administrators see which teachers opened an announcement', function () {
    $school = newsSchool();
    $admin = newsUser($school, UserRole::Admin);
    $opened = newsUser($school, UserRole::Teacher, ['full_name' => 'Amina Bello', 'family_name' => 'Bello']);
    newsUser($school, UserRole::HeadOfDepartment, ['full_name' => 'Paul Che', 'family_name' => 'Che']);
    $moved = newsUser($school, UserRole::Teacher);
    newsUser(newsSchool('newsb'), UserRole::Teacher);
    $sent = announcement($school);

    $this->actingAs($opened)->get("http://newsa.ekol.test/my-announcements/{$sent->id}")->assertOk();
    $this->actingAs($moved)->get("http://newsa.ekol.test/my-announcements/{$sent->id}")->assertOk();
    // Someone who no longer teaches is not counted among the teachers.
    $moved->update(['role' => UserRole::Bursar]);

    $this->actingAs($admin)
        ->get("http://newsa.ekol.test/announcements/{$sent->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('announcements/show')
            ->has('teachers', 2)
            ->where('teachers.0.name', 'Amina Bello')
            ->where('teachers.0.opened', '15 Dec 2026, 11:00')
            ->where('teachers.1.opened', null));
    $this->actingAs($admin)
        ->get('http://newsa.ekol.test/announcements')
        ->assertInertia(fn (Assert $page) => $page
            ->where('teachers', 2)
            ->where('announcements.data.0.opened', 1));
});

test('the list can be narrowed to one status', function () {
    $school = newsSchool();
    announcement($school, ['title' => 'Out']);
    announcement($school, ['title' => 'Waiting', 'publish_at' => now()->addDay()]);
    announcement($school, ['title' => 'Unfinished', 'publish_at' => null]);

    $this->actingAs(newsUser($school, UserRole::Admin))
        ->get('http://newsa.ekol.test/announcements?status=scheduled')
        ->assertInertia(fn (Assert $page) => $page
            ->has('announcements.data', 1)
            ->where('announcements.data.0.title', 'Waiting')
            ->where('counts', ['draft' => 1, 'published' => 1, 'scheduled' => 1]));
});

test('only the principal and administrators manage announcements', function (UserRole $role) {
    $school = newsSchool();
    $user = newsUser($school, $role);
    $sent = announcement($school);
    $waiting = announcement($school, ['publish_at' => now()->addDay()]);
    $base = 'http://newsa.ekol.test/announcements';

    $this->actingAs($user);
    $this->get($base)->assertForbidden();
    $this->get("{$base}/new")->assertForbidden();
    $this->get("{$base}/{$sent->id}")->assertForbidden();
    $this->get("{$base}/{$sent->id}/edit")->assertForbidden();
    $this->post($base, announcementForm())->assertForbidden();
    $this->put("{$base}/{$sent->id}", announcementForm(['title' => 'Changed']))->assertForbidden();
    $this->post("{$base}/{$waiting->id}/publish")->assertForbidden();
    $this->post("{$base}/{$waiting->id}/unschedule")->assertForbidden();
    $this->delete("{$base}/{$sent->id}")->assertForbidden();

    expect(Announcement::count())->toBe(2)
        ->and($sent->refresh()->title)->toBe('Staff meeting')
        ->and($waiting->refresh()->status())->toBe(AnnouncementStatus::Scheduled);
})->with([UserRole::Teacher, UserRole::HeadOfDepartment, UserRole::Bursar, UserRole::Registrar]);

test('only people who teach have the reading page', function (UserRole $role, int $status) {
    $school = newsSchool();

    $this->actingAs(newsUser($school, $role))
        ->get('http://newsa.ekol.test/my-announcements')
        ->assertStatus($status);
})->with([
    'teacher' => [UserRole::Teacher, 200],
    'form master' => [UserRole::FormMaster, 200],
    'head of department' => [UserRole::HeadOfDepartment, 200],
    'bursar' => [UserRole::Bursar, 403],
    'administrator' => [UserRole::Admin, 403],
]);

test('another school’s announcements are never seen, counted or changed', function () {
    $mine = newsSchool();
    $theirs = newsSchool('newsb');
    $foreign = announcement($theirs, ['publish_at' => now()->subHour()]);
    $waiting = announcement($theirs, ['publish_at' => now()->addDay()]);

    $this->actingAs(newsUser($mine, UserRole::Teacher));
    $this->get('http://newsa.ekol.test/my-announcements')
        ->assertInertia(fn (Assert $page) => $page->has('announcements', 0)->where('announcementBadge', null));
    $this->get("http://newsa.ekol.test/my-announcements/{$foreign->id}")->assertNotFound();

    $this->actingAs(newsUser($mine, UserRole::Admin));
    $base = 'http://newsa.ekol.test/announcements';
    $this->get($base)->assertInertia(fn (Assert $page) => $page->has('announcements.data', 0)->where('counts.published', 0));
    $this->get("{$base}/{$foreign->id}")->assertNotFound();
    $this->get("{$base}/{$foreign->id}/edit")->assertNotFound();
    $this->put("{$base}/{$foreign->id}", announcementForm(['title' => 'Changed']))->assertNotFound();
    $this->post("{$base}/{$waiting->id}/publish")->assertNotFound();
    $this->post("{$base}/{$waiting->id}/unschedule")->assertNotFound();
    $this->delete("{$base}/{$foreign->id}")->assertNotFound();

    expect(Announcement::count())->toBe(2)
        ->and(AnnouncementRead::count())->toBe(0)
        ->and($foreign->refresh()->title)->toBe('Staff meeting')
        ->and($waiting->refresh()->status())->toBe(AnnouncementStatus::Scheduled);
});

test('a teacher’s day shows only what she has not opened', function () {
    $school = newsSchool();
    $teacher = newsUser($school, UserRole::Teacher);
    announcement($school, ['title' => 'Opened'])->markReadBy($teacher);
    announcement($school, ['title' => 'New to her']);

    $this->actingAs($teacher)
        ->get('http://newsa.ekol.test/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/today')
            ->has('announcements', 1)
            ->where('announcements.0.title', 'New to her'));
});
