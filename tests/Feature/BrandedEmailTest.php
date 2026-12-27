<?php

use App\Enums\UserRole;
use App\Mail\DemoSchoolReadyMail;
use App\Mail\PasswordResetMail;
use App\Mail\StaffInvitationMail;
use App\Mail\VerificationCodeMail;
use App\Mail\WorkspaceReadyMail;
use App\Models\DemoRequest;
use App\Models\DemoSchoolBuilder;
use App\Models\School;
use App\Models\User;
use App\Notifications\PlatformSignInCode;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

function emailSchool(array $overrides = []): School
{
    return new School(['name' => "St. Mary's College", 'slug' => 'stmarys', 'code' => 'SMC', ...$overrides]);
}

function emailOfKind(string $kind): Mailable
{
    return match ($kind) {
        'invitation' => new StaffInvitationMail(emailSchool(), 'Mrs Ngonda', 'Peter Tanyi', 'https://stmarys.ekol.test/invitation/token'),
        'reset' => new PasswordResetMail(emailSchool(), 'Ada Ngonda', 'https://stmarys.ekol.test/reset-password/token', 60),
        'verification' => new VerificationCodeMail('482913', 10),
        'workspace' => new WorkspaceReadyMail(emailSchool(), new User(['full_name' => 'Ada Ngonda', 'email' => 'ada@example.com']), 'https://stmarys.ekol.test'),
        'demo' => new DemoSchoolReadyMail(
            new DemoRequest(['school_name' => 'St Bede College', 'contact_name' => 'Peter Tanyi']),
            'https://demo.ekol.test/demo-school/1?expires=1798000000&signature=abc',
            Carbon::parse('2027-01-10'),
        ),
    };
}

test('each email carries its brand and content in both versions', function (string $kind, string $locale, string $footer, array $content) {
    $mail = emailOfKind($kind)->locale($locale);

    $mail->assertSeeInHtml('class="inner-body"', false);
    $mail->assertSeeInHtml($footer, false);
    $mail->assertSeeInText($footer);

    foreach ($content as $line) {
        $mail->assertSeeInHtml(str_replace('&', '&amp;', $line), false);
        $mail->assertSeeInText($line);
    }
})->with([
    'invitation' => ['invitation', 'en', "Sent by St. Mary's College through Campus", ['Set your portal password', 'Dear Mrs Ngonda,', 'Set my password', 'https://stmarys.ekol.test/invitation/token', 'seven days', 'Peter Tanyi']],
    'invitation in French' => ['invitation', 'fr', "Envoyé par St. Mary's College via Campus", ['Définissez votre mot de passe du portail', 'https://stmarys.ekol.test/invitation/token', 'sept jours']],
    'reset' => ['reset', 'en', "Sent by St. Mary's College through Campus", ['Choose a new password', 'Dear Ada Ngonda,', 'https://stmarys.ekol.test/reset-password/token', '60 minutes and only once', 'your password stays the same']],
    'reset in French' => ['reset', 'fr', "Envoyé par St. Mary's College via Campus", ['Choisissez un nouveau mot de passe', 'https://stmarys.ekol.test/reset-password/token', '60 minutes, une seule fois']],
    'verification' => ['verification', 'en', '© Campus', ['Your verification code', '482913', 'It expires in 10 minutes.']],
    'verification in French' => ['verification', 'fr', '© Campus', ['Votre code de vérification', '482913', 'Il expire dans 10 minutes.']],
    'workspace' => ['workspace', 'en', '© Campus', ["Your St. Mary's College workspace is live", 'Address: https://stmarys.ekol.test', 'Administrator: Ada Ngonda (ada@example.com)']],
    'workspace in French' => ['workspace', 'fr', '© Campus', ["Votre espace St. Mary's College est en ligne", 'Adresse : https://stmarys.ekol.test', 'Ouvrir votre espace']],
    'demo' => ['demo', 'en', '© Campus', ['Your Campus demo school is ready', 'Dear Peter Tanyi,', 'St Bede College', 'https://demo.ekol.test/demo-school/1?expires=1798000000&signature=abc', '10 January 2027']],
    'demo in French' => ['demo', 'fr', '© Campus', ['Votre établissement de démonstration Campus est prêt', '10 janvier 2027']],
]);

test('the platform sign-in code email carries the Campus brand in the reader language', function (string $locale, string $subject, string $heading) {
    app()->setLocale($locale);

    $message = (new PlatformSignInCode('482913'))->toMail(new User);
    $html = (string) $message->render();
    $text = (string) app(Markdown::class)->renderText($message->markdown, $message->data());

    expect($message->subject)->toBe($subject);
    expect($html)->toContain('class="inner-body"', '© Campus', $heading, '482913');
    expect($text)->toContain('© Campus', $heading, '482913');
})->with([
    ['en', 'Campus platform sign-in code', 'Your sign-in code'],
    ['fr', 'Code de connexion à la plateforme Campus', 'Votre code de connexion'],
]);

test('school emails show the school logo, or its initials when a mail app could not draw it', function (?string $logo, string $shown, string $hidden) {
    $mail = new PasswordResetMail(emailSchool(['logo_path' => $logo]), 'Ada', 'https://stmarys.ekol.test/reset-password/token', 60);

    $mail->assertSeeInHtml($shown, false);
    $mail->assertDontSeeInHtml($hidden, false);
    $mail->assertDontSeeInHtml('campus-mark.png', false);
})->with([
    'PNG' => ['logos/1/crest.png', '/storage/logos/1/crest.png"', '>SM</td>'],
    'SVG' => ['logos/1/crest.svg', '>SM</td>', 'crest.svg'],
    'none' => [null, '>SM</td>', '<img'],
]);

test('the Campus mark in emails is a file the site serves', function () {
    emailOfKind('verification')->assertSeeInHtml('http://ekol.test/images/mail/campus-mark.png', false);

    expect(public_path('images/mail/campus-mark.png'))->toBeFile();
});

test('names typed by users cannot add markup or links to an email', function () {
    $school = emailSchool(['name' => '<script>alert(1)</script> [Prize](https://evil.test)']);
    $mail = new StaffInvitationMail($school, '[Click me](https://evil.test)', '<b>Boss</b>', 'https://stmarys.ekol.test/invitation/token');

    $mail->assertDontSeeInHtml('<script>', false);
    $mail->assertDontSeeInHtml('<b>', false);
    $mail->assertDontSeeInHtml('href="https://evil.test"', false);
});

test('the demo link is emailed to the prospect in the language they asked in', function () {
    Mail::fake();
    $this->freezeSecond();
    $demo = DemoRequest::create(['school_name' => 'Collège Bede', 'contact_name' => 'Peter Tanyi', 'email' => 'peter@example.com',
        'role' => 'Principal', 'students' => '300–800', 'whatsapp' => '+237677123456', 'locale' => 'fr', 'status' => 'contacted']);
    $school = app(DemoSchoolBuilder::class)->create($demo);
    $demo->refresh();
    $demo->update(['status' => 'trying']);
    $admin = User::factory()->create(['role' => UserRole::Admin, 'school_id' => null, 'locale' => 'en']);
    $admin->forceFill(['is_platform_admin' => true])->save();

    $this->actingAs($admin, 'platform')->from('http://admin.ekol.test/platform/demos')
        ->post("http://admin.ekol.test/platform/demos/{$demo->id}/email")
        ->assertRedirect('http://admin.ekol.test/platform/demos');

    Mail::assertSent(DemoSchoolReadyMail::class, fn (DemoSchoolReadyMail $mail) => $mail->hasTo('peter@example.com')
        && $mail->locale === 'fr'
        && $mail->url === $demo->accessLink($school)
        && $mail->expiresAt->equalTo($school->fresh()->demo_expires_at));
});

test('the platform sign-in code goes out in the administrator language', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin, 'school_id' => null, 'locale' => 'fr']);
    $admin->forceFill(['is_platform_admin' => true])->save();

    $this->post('http://admin.ekol.test/platform/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect('/platform/login');

    Notification::assertSentTo($admin, PlatformSignInCode::class, fn (PlatformSignInCode $notification) => $notification->locale === 'fr');
});

test('every line of text in an email has a French entry', function () {
    $lines = json_decode((string) file_get_contents(lang_path('fr.json')), true);
    $missing = [];

    foreach ([...File::allFiles(resource_path('views/mail')), ...File::allFiles(resource_path('views/vendor/mail'))] as $file) {
        preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $found);

        foreach ($found[1] as $english) {
            if (! array_key_exists(stripslashes($english), $lines)) {
                $missing[] = $english;
            }
        }
    }

    expect(array_values(array_unique($missing)))->toBe([]);
});
