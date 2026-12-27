<?php

use App\Enums\AcademicYearStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\SchoolCycle;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Enrolment;
use App\Models\FeeInstallmentTemplate;
use App\Models\Invoice;
use App\Models\Level;
use App\Models\MobilePayment;
use App\Models\Payment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Notifications\ParentVerificationCode;
use BlessDarah\PhpCampay\Campay;
use GuzzleHttp\Client;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Psr\Http\Message\RequestInterface;
use Undjike\CamooNotificationChannel\CamooChannel;

/**
 * A school on 1 October 2025 billing 60 000 FCFA in installments of
 * 50/30/20, with one student whose guardian pays from 677 12 34 56.
 *
 * @return array{school: School, admin: User, student: Student, invoice: Invoice}
 */
function momoWorld(): array
{
    test()->travelTo('2025-10-01 09:00:00');
    Notification::fake();

    $school = School::create([
        'name' => 'Academy momo', 'code' => 'GBHS', 'slug' => 'momo',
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

    foreach ([[1, 50, '2025-09-15'], [2, 30, '2025-11-15'], [3, 20, '2026-01-15']] as [$seq, $percent, $due]) {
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
    $student = Student::create([
        'school_id' => $school->id, 'admission_no' => 'GBHS-25-0001',
        'full_name' => 'Achu Brandon', 'gender' => 'male', 'date_of_birth' => '2013-01-01',
        'guardian_name' => 'Mr. Achu', 'guardian_phone' => '+237 677 12 34 56', 'admitted_on' => '2025-09-01',
    ]);
    Enrolment::create([
        'student_id' => $student->id, 'academic_year_id' => $year->id,
        'school_class_id' => $class->id, 'status' => EnrolmentStatus::Enrolled,
    ]);

    test()->actingAs($admin)
        ->patch('http://momo.ekol.test/fees/structure', [
            'year_id' => $year->id,
            'items' => [['id' => null, 'name' => 'School fees', 'spread' => true, 'new_only' => false, 'amounts' => [$level->id => 60000]]],
        ])
        ->assertSessionHasNoErrors();
    test()->post('http://momo.ekol.test/fees/structure/bill', ['year_id' => $year->id])->assertSessionHasNoErrors();
    auth()->logout();

    return ['school' => $school, 'admin' => $admin, 'student' => $student, 'invoice' => Invoice::where('student_id', $student->id)->firstOrFail()];
}

/**
 * Stand in for Campay: the status it reports is whatever the test
 * sets, and asking it to collect money fails the test.
 *
 * @return ArrayObject<string, mixed>
 */
function fakeCampay(string $status = 'PENDING', ?string $reason = null): ArrayObject
{
    $state = new ArrayObject(['status' => $status, 'reason' => $reason, 'checks' => 0, 'amount' => null]);
    $handler = function (RequestInterface $request) use ($state) {
        $path = $request->getUri()->getPath();

        if (str_ends_with($path, '/token/')) {
            return Create::promiseFor(new Response(200, [], json_encode(['token' => 'test-token'])));
        }

        expect($path)->not->toEndWith('/collect/');

        $state['checks']++;

        return Create::promiseFor(new Response(200, [], json_encode(array_filter([
            'reference' => basename($path), 'status' => $state['status'],
            'amount' => $state['amount'] ?? 30000,
            'operator' => 'MTN', 'operator_reference' => 'MP251001.0912.A1', 'reason' => $state['reason'],
        ]))));
    };

    app()->instance(Campay::class, new Campay('user', 'secret', Campay::DEMO_BASE_URL, new Client(['handler' => $handler])));

    return $state;
}

/**
 * A request a parent made while Campus still took mobile money, left
 * waiting for the operator's answer.
 *
 * @param  array{student: Student, invoice: Invoice}  $world
 */
function openRequest(array $world, int $amount = 30000): MobilePayment
{
    return MobilePayment::create([
        'school_id' => $world['student']->school_id,
        'student_id' => $world['student']->id,
        'invoice_id' => $world['invoice']->id,
        'amount' => $amount,
        'phone' => '677123456',
        'operator' => 'MTN',
        'reference' => 'REF-1',
        'status' => MobilePayment::PENDING,
    ]);
}

/**
 * Prove to parent services that the child is ours: the details, then
 * the code texted to the guardian phone.
 */
function findChild(): void
{
    test()->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'gbhs-25-0001', 'phone' => '6 77 12 34 56'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('parents.verify'));
    test()->post('http://ekol.test/parents/verify', ['code' => lastCode()])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('parents.home'));
}

/**
 * The code in the latest SMS sent to the guardian phone.
 */
function lastCode(): string
{
    $code = null;

    Notification::assertSentOnDemand(ParentVerificationCode::class, function (ParentVerificationCode $notification, array $channels, AnonymousNotifiable $notifiable) use (&$code) {
        $code = $notification->code;

        return $notification instanceof ShouldQueue
            && $notifiable->routes[CamooChannel::class] === '+237677123456';
    });

    return (string) $code;
}

test('parents start on the main address and find the school by name or town', function () {
    $world = momoWorld();
    School::whereSlug('momo')->update(['town' => 'Bamenda']);

    $this->get('http://ekol.test/parents?school=momo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('parents/start')
            ->where('school.name', 'Academy momo')
            ->where('services', ['fees', 'attendance', 'announcements']));

    $this->getJson('http://ekol.test/parents/schools?q=bamen')
        ->assertOk()
        ->assertJsonPath('schools.0.slug', 'momo')
        ->assertJsonPath('schools.0.place', 'Bamenda');
    $this->getJson('http://ekol.test/parents/schools?q=a')->assertJsonCount(0, 'schools');

    $this->get('http://momo.ekol.test/pay')->assertRedirect('//ekol.test/parents?school=momo');
});

test('a parent finds their child by matricule and the phone the school has', function () {
    momoWorld();

    $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-0001', 'phone' => '699000000'])
        ->assertSessionHasErrors('matricule');
    $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-9999', 'phone' => '677123456'])
        ->assertSessionHasErrors('matricule');
    $this->post('http://ekol.test/parents', ['school' => 'nowhere', 'matricule' => 'GBHS-25-0001', 'phone' => '677123456'])
        ->assertSessionHasErrors('school');
    $this->get('http://ekol.test/parents/home')->assertRedirect(route('parents'));
    $this->get('http://ekol.test/parents/fees')->assertRedirect(route('parents'));

    $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'gbhs-25-0001', 'phone' => '+237 677 123 456'])
        ->assertRedirect(route('parents.verify'));
    $this->get('http://ekol.test/parents/home')->assertRedirect(route('parents'));
    $this->post('http://ekol.test/parents/verify', ['code' => lastCode()])->assertRedirect(route('parents.home'));

    $this->get('http://ekol.test/parents/home')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('parents/home')
            ->where('student.name', 'Achu Brandon')
            ->where('fees.balance', 60000)
            ->where('fees.overdue', 30000)
            ->where('attendance.term', 'Term 1'));

    $this->get('http://ekol.test/parents/pay')->assertRedirect(route('parents.fees'));
    $this->get('http://ekol.test/parents/fees')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('parents/fees')
            ->where('student.class', 'Form 1 A')
            ->where('fees.balance', 60000)
            ->where('fees.overdue', 30000)
            ->where('fees.ministry.due', 0)
            ->has('fees.installments', 3)
            ->has('payments', 0));

    $this->post('http://ekol.test/parents/leave')->assertRedirect(route('parents'));
    $this->get('http://ekol.test/parents/home')->assertRedirect(route('parents'));
});

test('guesses sent together cannot share an attempt', function () {
    momoWorld();
    $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-0001', 'phone' => '677123456']);
    $code = lastCode();
    $before = session('parent_pending');

    foreach (range(1, 5) as $attempt) {
        // Each request starts from the session as it was before any guess.
        $this->withSession(['parent_pending' => $before])
            ->post('http://ekol.test/parents/verify', ['code' => $code === '111111' ? '222222' : '111111']);
    }

    $this->withSession(['parent_pending' => $before])
        ->post('http://ekol.test/parents/verify', ['code' => $code])
        ->assertSessionHasErrors('code');
});

test('a wrong, late or overused code keeps parent services closed', function () {
    momoWorld();

    $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-0001', 'phone' => '677123456']);
    $code = lastCode();

    $this->get('http://ekol.test/parents/verify')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('parents/verify')->where('phone', '6•• ••• •56'));

    $this->post('http://ekol.test/parents/verify', ['code' => $code === '111111' ? '222222' : '111111'])->assertSessionHasErrors('code');
    $this->get('http://ekol.test/parents/home')->assertRedirect(route('parents'));

    $this->post('http://ekol.test/parents/verify/resend')->assertSessionHasErrors('code');
    $this->travel(11)->minutes();
    $this->post('http://ekol.test/parents/verify', ['code' => $code])->assertSessionHasErrors('code');

    $this->post('http://ekol.test/parents/verify/resend')->assertRedirect(route('parents.verify'));
    $fresh = lastCode();
    foreach (range(1, 5) as $attempt) {
        $this->post('http://ekol.test/parents/verify', ['code' => $fresh === '111111' ? '222222' : '111111']);
    }
    $this->post('http://ekol.test/parents/verify', ['code' => $fresh])->assertSessionHasErrors('code');
    $this->get('http://ekol.test/parents/home')->assertRedirect(route('parents'));
});

test('a phone that typed the code is remembered for the child and codes are capped', function () {
    momoWorld();
    $student = Student::sole();

    $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-0001', 'phone' => '677123456']);
    $this->post('http://ekol.test/parents/verify', ['code' => lastCode()])->assertCookie('parent_trust');

    $this->post('http://ekol.test/parents/leave');
    foreach (range(1, 4) as $attempt) {
        $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-0001', 'phone' => '677123456'])
            ->assertRedirect(route('parents.verify'));
    }
    $this->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-0001', 'phone' => '677123456'])
        ->assertSessionHasErrors('matricule');
    Notification::assertSentOnDemandTimes(ParentVerificationCode::class, 5);

    $this->withCookie('parent_trust', json_encode([hash('sha256', $student->id.'|677123456')]))
        ->post('http://ekol.test/parents', ['school' => 'momo', 'matricule' => 'GBHS-25-0001', 'phone' => '677123456'])
        ->assertRedirect(route('parents.home'));
    Notification::assertSentOnDemandTimes(ParentVerificationCode::class, 5);
});

test('a parent opens the attendance of the current term', function () {
    $world = momoWorld();
    findChild();

    $this->get('http://ekol.test/parents/attendance')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('parents/attendance')
            ->where('termLabel', 'Term 1')
            ->where('stats.days', 0)
            ->where('events', []));
});

test('an approved request is recorded once on the invoice with a receipt', function () {
    $world = momoWorld();
    $campay = fakeCampay('PENDING');

    $request = openRequest($world);
    findChild();

    $campay['status'] = 'SUCCESSFUL';
    $this->travel(5)->seconds();
    $this->artisan('payments:check-mobile')->assertSuccessful();
    $request->refresh()->refreshStatus(app(Campay::class));
    $this->artisan('payments:check-mobile')->assertSuccessful();

    $payment = Payment::sole();
    $this->get("http://ekol.test/parents/receipts/{$payment->id}")
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('parents/receipt')
        ->where('receipt.kind', 'digital')
        ->where('receipt.method', 'MTN Mobile Money')
        ->where('receipt.paid_from', '677123456')
        ->where('receipt.reference', 'MP251001.0912.A1'));

    $receipt = $this->get("http://ekol.test/parents/receipts/{$payment->id}");
    $this->get($receipt->inertiaProps('receipt.verification_url'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('fees/receipt-verify')
        ->where('receipt.reference', 'MP251001.0912.A1')
        ->missing('student')->missing('receipt.paid_from'));

    expect((float) $payment->amount)->toBe(30000.0)
        ->and($payment->reference)->toBe('MP251001.0912.A1')
        ->and($request->refresh()->payment_id)->toBe($payment->id)
        ->and($world['invoice']->refresh()->ledger()['balance'])->toBe(30000.0);
});

test('a request nobody approved is marked timed out, then closed as failed after a day', function () {
    $world = momoWorld();
    fakeCampay('PENDING');

    openRequest($world);

    $this->travel(MobilePayment::GIVE_UP_MINUTES + 1)->minutes();
    $this->artisan('payments:check-mobile')->assertSuccessful();

    expect(MobilePayment::sole()->status)->toBe(MobilePayment::TIMED_OUT)
        ->and(Payment::count())->toBe(0);
    $this->travel(MobilePayment::CONFIRM_HOURS)->hours();
    $this->artisan('payments:check-mobile')->assertSuccessful();

    expect(MobilePayment::sole()->status)->toBe(MobilePayment::FAILED)
        ->and(MobilePayment::sole()->failure_reason)->toBe('timeout')
        ->and(Payment::count())->toBe(0);
});

test('a timed-out request that Campay later reports successful is still recorded', function () {
    $world = momoWorld();
    $campay = fakeCampay('PENDING');

    openRequest($world);
    $this->travel(MobilePayment::GIVE_UP_MINUTES + 1)->minutes();
    $this->artisan('payments:check-mobile')->assertSuccessful();
    expect(MobilePayment::sole()->status)->toBe(MobilePayment::TIMED_OUT);

    $campay['status'] = 'SUCCESSFUL';
    $this->travel(2)->hours();
    $this->artisan('payments:check-mobile')->assertSuccessful();

    expect(MobilePayment::sole()->status)->toBe(MobilePayment::SUCCESSFUL)
        ->and(MobilePayment::sole()->failure_reason)->toBeNull()
        ->and(MobilePayment::sole()->payment_id)->toBe(Payment::sole()->id)
        ->and($world['invoice']->refresh()->ledger()['balance'])->toBe(30000.0);
});

test('a poller that lost the race never turns a settled request into a failed one', function () {
    $world = momoWorld();
    $campay = fakeCampay('PENDING');

    openRequest($world);
    $stale = MobilePayment::sole();

    $campay['status'] = 'SUCCESSFUL';
    MobilePayment::sole()->refreshStatus(app(Campay::class));

    $campay['status'] = 'FAILED';
    $stale->refreshStatus(app(Campay::class));

    expect(MobilePayment::sole()->status)->toBe(MobilePayment::SUCCESSFUL)
        ->and(MobilePayment::sole()->payment_id)->toBe(Payment::sole()->id);
});

test('money collected for an invoice settled meanwhile is recorded and flagged as overpaid', function () {
    $world = momoWorld();
    $campay = fakeCampay('PENDING');

    openRequest($world);
    $world['invoice']->recordPayment('40000.00', 'cash', $world['admin']);

    $campay['status'] = 'SUCCESSFUL';
    $request = MobilePayment::sole()->refreshStatus(app(Campay::class));

    expect($request->status)->toBe(MobilePayment::SUCCESSFUL)
        ->and((float) $request->payment?->amount)->toBe(30000.0)
        ->and((float) $request->overpaid_amount)->toBe(10000.0)
        ->and(AuditEvent::where('entity_id', $request->id)->where('action', 'overpaid')->value('diff'))
        ->toMatchArray(['overpaid' => '10000.00']);

    $this->actingAs($world['admin'])
        ->get('http://momo.ekol.test/fees/mobile-money')
        ->assertInertia(fn (Assert $page) => $page->where('requests.rows.0.overpaid', 10000));
});

test('a settled request records what Campay collected, not what was asked', function () {
    $world = momoWorld();
    $campay = fakeCampay('PENDING');

    openRequest($world);
    $campay['status'] = 'SUCCESSFUL';
    $campay['amount'] = 20000;
    $request = MobilePayment::sole()->refreshStatus(app(Campay::class));

    expect($request->status)->toBe(MobilePayment::SUCCESSFUL)
        ->and((float) $request->payment?->amount)->toBe(20000.0)
        ->and($request->overpaid_amount)->toBeNull()
        ->and($world['invoice']->refresh()->ledger()['balance'])->toBe(40000.0)
        ->and(AuditEvent::where('entity_id', $request->id)->where('action', 'amount_differs')->value('diff'))
        ->toMatchArray(['requested' => '30000.00', 'collected' => '20000.00']);
});

test('the bursar still reads past mobile money requests but cannot act on them', function () {
    $world = momoWorld();
    $campay = fakeCampay('PENDING');

    openRequest($world);
    $request = MobilePayment::firstOrFail();

    $this->actingAs($world['admin'])
        ->get('http://momo.ekol.test/fees/mobile-money')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('fees/mobile-money')
            ->where('totals.waiting', 1)
            ->where('requests.rows.0.status', 'pending')
            ->where('requests.rows.0.student.name', 'Achu Brandon'));

    $this->post("http://momo.ekol.test/fees/mobile-money/{$request->id}/check")->assertNotFound();

    $teacher = User::factory()->create(['school_id' => $world['school']->id, 'role' => UserRole::Teacher]);
    $this->actingAs($teacher)->get('http://momo.ekol.test/fees/mobile-money')->assertForbidden();
});

test('parents can open their child receipt but cannot open another childs receipt', function () {
    $world = momoWorld();
    $payment = $world['invoice']->recordPayment('30000.00', 'cash', $world['admin']);
    $session = ['parent' => ['school_id' => $world['school']->id, 'student_id' => $world['student']->id]];

    $this->withSession($session)->get("http://ekol.test/parents/receipts/{$payment->id}")
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('parents/receipt')->where('student.name', 'Achu Brandon')
        ->where('receipt.balance', 30000)->where('receipt.state', 'partial'));
    $other = Student::create([
        'school_id' => $world['school']->id, 'admission_no' => 'OTHER', 'full_name' => 'Other Child',
        'gender' => 'male', 'date_of_birth' => '2013-01-01', 'guardian_name' => 'Another Guardian',
        'guardian_phone' => '+237670000000', 'admitted_on' => '2025-09-01',
    ]);
    $this->withSession(['parent' => ['school_id' => $world['school']->id, 'student_id' => $other->id]])
        ->get("http://ekol.test/parents/receipts/{$payment->id}")->assertNotFound();
    $this->withSession(['parent' => null])->get("http://ekol.test/parents/receipts/{$payment->id}")
        ->assertRedirect(route('parents'));
});

test('a declined request records nothing', function () {
    $world = momoWorld();
    fakeCampay('FAILED', 'Insufficient balance');
    openRequest($world);

    $this->artisan('payments:check-mobile')->assertSuccessful();

    expect(MobilePayment::sole()->status)->toBe(MobilePayment::FAILED)
        ->and(MobilePayment::sole()->failure_reason)->toBe('insufficient')
        ->and(Payment::count())->toBe(0);
});

test('nothing in Campus starts a mobile money payment', function () {
    momoWorld();
    fakeCampay();
    findChild();

    $this->post('http://ekol.test/parents/pay', ['amount' => 30000])->assertMethodNotAllowed();
    $this->post('http://ekol.test/parents/pay/phone', ['phone' => '677123456'])->assertNotFound();
    $this->post('http://ekol.test/parents/fees', ['amount' => 30000])->assertMethodNotAllowed();

    $posts = collect(Route::getRoutes()->getRoutesByMethod()['POST'])->map->uri();
    expect($posts->filter(fn (string $uri) => preg_match('#^parents/pay|mobile-money#', $uri)))->toBeEmpty()
        ->and(MobilePayment::count())->toBe(0);
});
