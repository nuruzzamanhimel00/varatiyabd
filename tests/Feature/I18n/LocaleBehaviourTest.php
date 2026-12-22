<?php

use App\Models\User;
use App\Notifications\AccountStatusNotification;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mime\Email;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return list<Email>
 */
function i18nSentEmails(): array
{
    /** @var MailManager $mail */
    $mail = app('mail.manager');

    $messages = $mail->mailer('array')->getSymfonyTransport()->messages();

    return array_values($messages->map(fn ($sent): Email => $sent->getOriginalMessage())->all());
}

it('renders the root in Bangla and /en in English with the matching <html lang>', function () {
    $this->get('/')->assertOk()->assertSee('<html lang="bn"', false);
    expect(App::getLocale())->toBe('bn');

    $this->get('/en')->assertOk()->assertSee('<html lang="en"', false);
    expect(App::getLocale())->toBe('en');

    $this->get('/en/properties')->assertOk()->assertSee('<html lang="en"', false);
    $this->get('/properties')->assertOk()->assertSee('<html lang="bn"', false);
});

it('shares the locale with the page and translates server text per URL', function () {
    expect($this->get('/')->inertiaProps('locale'))->toBe('bn')
        ->and($this->get('/en')->inertiaProps('locale'))->toBe('en')
        ->and($this->get('/about')->inertiaProps('title'))->toBe(__('pages.about.title', locale: 'bn'))
        ->and($this->get('/en/about')->inertiaProps('title'))->toBe(__('pages.about.title', locale: 'en'));
});

it('returns validation errors in the English session locale', function () {
    $this->get('/en/login')->assertOk();

    $response = $this->from('/en/login')->post('/login', []);

    $response->assertSessionHasErrors('email');
    $message = (string) session('errors')->first('email');

    expect($message)->not->toBe('')
        ->and($message)->not->toMatch('/[\x{0980}-\x{09FF}]/u');
});

it('returns validation errors in the Bangla session locale', function () {
    $this->get('/login')->assertOk();

    $response = $this->from('/login')->post('/login', []);

    $response->assertSessionHasErrors('email');
    $message = (string) session('errors')->first('email');

    expect($message)->toMatch('/[\x{0980}-\x{09FF}]/u')
        ->and($message)->toContain(__('validation.attributes.email', locale: 'bn'));
});

it('switches the validation language when the session locale changes', function () {
    $this->get('/en/forgot-password');
    $this->post('/forgot-password', ['email' => 'nope'])->assertSessionHasErrors('email');
    $english = (string) session('errors')->first('email');

    $this->get('/forgot-password');
    $this->post('/forgot-password', ['email' => 'nope'])->assertSessionHasErrors('email');
    $bangla = (string) session('errors')->first('email');

    expect($english)->not->toBe($bangla)
        ->and($english)->toContain('valid email')
        ->and($bangla)->toMatch('/[\x{0980}-\x{09FF}]/u');
});

it('uses Bangla attribute names for the real form fields', function () {
    $attributes = i18nBanglaAttributes();

    foreach (['title', 'description', 'monthly_rent', 'advance_rent', 'phone', 'email', 'password', 'category_id', 'district_id'] as $field) {
        expect($attributes)->toHaveKey($field);
        expect($attributes[$field])->toMatch('/[\x{0980}-\x{09FF}]/u');
    }
});

/**
 * @return array<string, string>
 */
function i18nBanglaAttributes(): array
{
    $messages = require lang_path('bn/validation.php');

    return $messages['attributes'];
}

it('sends the notification email in the recipient locale, whatever the request locale is', function () {
    $bangla = User::factory()->approved()->create(['locale' => 'bn']);
    $english = User::factory()->approved()->create(['locale' => 'en']);

    App::setLocale('en');
    $bangla->notify(new AccountStatusNotification('approved'));

    App::setLocale('bn');
    $english->notify(new AccountStatusNotification('approved'));

    $emails = i18nSentEmails();

    expect($emails)->toHaveCount(2);

    $toBangla = collect($emails)->first(fn (Email $email): bool => $email->getTo()[0]->getAddress() === $bangla->email);
    $toEnglish = collect($emails)->first(fn (Email $email): bool => $email->getTo()[0]->getAddress() === $english->email);

    expect($toBangla->getSubject())->toBe(__('account.mail.status.approved.subject', locale: 'bn'))
        ->and($toBangla->getSubject())->toMatch('/[\x{0980}-\x{09FF}]/u')
        ->and($toEnglish->getSubject())->toBe(__('account.mail.status.approved.subject', locale: 'en'))
        ->and($toEnglish->getSubject())->not->toMatch('/[\x{0980}-\x{09FF}]/u');
});

it('renders toMail in the preferred locale of the recipient', function () {
    Notification::fake();

    $user = User::factory()->approved()->create(['locale' => 'bn']);
    $user->notify(new AccountStatusNotification('approved'));

    Notification::assertSentTo($user, AccountStatusNotification::class, function (AccountStatusNotification $notification) use ($user): bool {
        expect($user->preferredLocale())->toBe('bn');

        App::setLocale($user->preferredLocale());
        $message = $notification->toMail($user);

        expect($message->subject)->toBe(__('account.mail.status.approved.subject', locale: 'bn'));

        return true;
    });
});

it('keeps the query string in the url the language switcher builds from', function () {
    $page = $this->get('/en/properties?q=flat&page=2')->assertOk()->inertiaPage();

    expect($page['url'])->toStartWith('/en/properties?')
        ->and($page['url'])->toContain('q=flat')
        ->and($page['url'])->toContain('page=2');
});
