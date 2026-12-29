<?php

use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Livewire\Pulse\SchoolExceptions as SchoolExceptionsCard;
use App\Models\School;
use App\Models\User;
use App\Pulse\Recorders\SchoolExceptions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Facades\Pulse;
use Livewire\Livewire;

function pulseSchool(string $slug = 'pulse-school'): School
{
    return School::create(['name' => 'Pulse High School', 'code' => 'PHS', 'slug' => $slug, 'cycle' => SchoolCycle::Secondary, 'currency' => 'XAF', 'timezone' => 'Africa/Douala']);
}

test('only a signed-in super-admin opens the health dashboard, on the admin site', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'school_id' => null]);
    $admin->forceFill(['is_platform_admin' => true])->save();
    $staff = User::factory()->create(['school_id' => pulseSchool()->id, 'role' => UserRole::Principal]);

    $this->get('http://admin.ekol.test/platform/pulse')->assertRedirect('/platform/login');
    $this->actingAs($staff)->get('http://admin.ekol.test/platform/pulse')->assertRedirect('/platform/login');
    $this->actingAs($admin, 'platform')->get('http://pulse-school.ekol.test/platform/pulse')->assertNotFound();
    $this->actingAs($admin, 'platform')->get('http://admin.ekol.test/platform/pulse')->assertOk();
});

test('a super-admin with no school sign-in opens the health dashboard', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'school_id' => null]);
    $admin->forceFill(['is_platform_admin' => true])->save();
    // Not actingAs(), which would also make the platform guard the default one.
    Auth::guard('platform')->login($admin);

    $this->get('http://admin.ekol.test/platform/pulse')->assertOk();
});

test('errors are counted against the school they happen in and listed by school', function () {
    Pulse::startRecording();
    $school = pulseSchool();
    $recorder = app(SchoolExceptions::class);

    $recorder->record(new RuntimeException('Outside any school'));
    app()->instance('currentSchool', $school);
    $recorder->record(new RuntimeException('Marks failed to save'));
    $recorder->record(new RuntimeException('Marks failed to save'));
    Pulse::ingest();

    expect(DB::table('pulse_entries')->where('type', 'school_exception')->pluck('key')->all())
        ->toBe([$school->id, $school->id]);

    Livewire::test(SchoolExceptionsCard::class, ['lazy' => false])
        ->assertSee('Pulse High School')
        ->assertSee('pulse-school');
});

test('a card shows its results again when they are read back from the cache', function (string $card, string $expected) {
    config(['cache.default' => 'database']);
    Pulse::startRecording();
    $school = pulseSchool();
    $user = User::factory()->create(['school_id' => $school->id, 'full_name' => 'Ada Nkeng']);
    $server = ['name' => 'web-1', 'cpu' => 12, 'memory_used' => 512, 'memory_total' => 1024, 'storage' => [['directory' => '/', 'total' => 100, 'used' => 40]]];

    Pulse::set('system', 'web-1', json_encode($server));
    Pulse::record('cpu', 'web-1', 12)->avg()->onlyBuckets();
    Pulse::record('memory', 'web-1', 512)->avg()->onlyBuckets();
    Pulse::record('exception', json_encode(['RuntimeException', 'app/Marks.php:10']), now()->timestamp)->max()->count();
    Pulse::record('school_exception', $school->id, now()->timestamp)->max()->count();
    Pulse::record('slow_request', json_encode(['GET', '/marks', 'MarkController@index']), 2000)->max()->count();
    Pulse::record('queued', 'database:reports')->count()->onlyBuckets();
    Pulse::record('slow_job', 'App\\Jobs\\PrintReports', 2000)->max()->count();
    Pulse::record('slow_outgoing_request', json_encode(['GET', 'https://sms.example.com']), 2000)->max()->count();
    Pulse::record('slow_query', json_encode(['select * from marks', 'app/Marks.php:20']), 2000)->max()->count();
    Pulse::record('cache_hit', 'school-dashboard')->count();
    Pulse::record('user_request', (string) $user->id)->count();
    Pulse::ingest();

    Livewire::test($card, ['lazy' => false])->assertSee($expected);

    Livewire::test($card, ['lazy' => false])
        ->assertSee($expected)
        ->call('$refresh')
        ->assertSee($expected);
})->with([
    'servers' => ['pulse.servers', 'web-1'],
    'exceptions' => ['pulse.exceptions', 'RuntimeException'],
    'schools with errors' => ['pulse.school-exceptions', 'Pulse High School'],
    'slow requests' => ['pulse.slow-requests', '/marks'],
    'queues' => ['pulse.queues', 'reports'],
    'slow jobs' => ['pulse.slow-jobs', 'PrintReports'],
    'slow outgoing requests' => ['pulse.slow-outgoing-requests', 'sms.example.com'],
    'slow queries' => ['pulse.slow-queries', 'marks'],
    'cache' => ['pulse.cache', 'school-dashboard'],
    'usage' => ['pulse.usage', 'Ada Nkeng'],
]);

test('objects stay blocked in the application cache, and in the Pulse cache unless a card needs them', function () {
    Cache::store('database')->put('list', collect(['a']), 60);
    Cache::store('pulse')->put('school', new School, 60);

    expect(Cache::store('database')->get('list'))->toBeInstanceOf(__PHP_Incomplete_Class::class);
    expect(Cache::store('pulse')->get('school'))->toBeInstanceOf(__PHP_Incomplete_Class::class);
});
