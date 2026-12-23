<?php

use App\Enums\ContactMessageStatus;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();
});

it('shows the contact form to guests in both languages', function (string $url): void {
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/contact')
        ->has('form_token')
        ->where('prefill', null)
        ->where('limits.message_max', 3000)
        ->has('seo.title')
        ->where('seo.robots', 'index,follow'));
})->with(['/contact', '/en/contact']);

it('keeps the pages.contact route name in both locales', function (): void {
    expect(route('pages.contact', absolute: false))->toBe('/contact')
        ->and(route('en.pages.contact', absolute: false))->toBe('/en/contact');
});

it('prefills the form for a signed-in member', function (): void {
    $member = User::factory()->approved()->buyer()->create(['name' => 'Karim', 'email' => 'karim@example.com']);

    $this->actingAs($member)->get('/contact')->assertInertia(fn (Assert $page) => $page
        ->where('prefill.name', 'Karim')
        ->where('prefill.email', 'karim@example.com'));
});

it('stores a message, hashes the address and tells only active admins', function (): void {
    $admin = supportAdmin();
    $suspendedAdmin = User::factory()->suspended()->admin()->create();
    $member = supportMember();

    $this->from('/contact')->post('/contact', contactPayload())
        ->assertRedirect('/contact')
        ->assertSessionHas('success');

    $message = ContactMessage::query()->sole();
    expect($message->name)->toBe('Rahim Uddin')
        ->and($message->email)->toBe('rahim@example.com')
        ->and($message->phone)->toBe('01712345678')
        ->and($message->status)->toBe(ContactMessageStatus::New)
        ->and($message->user_id)->toBeNull()
        ->and($message->ip_hash)->toHaveLength(64)
        ->and($message->ip_hash)->not->toContain('127.0.0.1')
        ->and($message->getAttributes())->not->toHaveKey('ip_address');

    Notification::assertSentTo($admin, ContactMessageReceived::class, fn ($notification, array $channels): bool => $channels === ['database']);
    Notification::assertNotSentTo($suspendedAdmin, ContactMessageReceived::class);
    Notification::assertNotSentTo($member, ContactMessageReceived::class);
});

it('adds one email to the admin notification only when configured', function (): void {
    config(['support.contact.notify_by_mail' => true]);
    $admin = supportAdmin();

    $this->post('/contact', contactPayload())->assertSessionHasNoErrors();

    Notification::assertSentTo($admin, ContactMessageReceived::class, fn ($notification, array $channels): bool => $channels === ['database', 'mail']);
});

it('links the message to a signed-in sender', function (): void {
    $member = supportMember();

    $this->actingAs($member)->post('/contact', contactPayload())->assertSessionHasNoErrors();

    expect(ContactMessage::query()->sole()->user_id)->toBe($member->id);
});

it('accepts the form in English and with Bangla digits in the phone number', function (): void {
    $this->post('/en/contact', contactPayload(['phone' => '০১৭১২৩৪৫৬৭৮']))->assertSessionHasNoErrors();

    expect(ContactMessage::query()->sole()->phone)->toBe('01712345678');
});

it('allows the phone number to be left out', function (): void {
    $this->post('/contact', contactPayload(['phone' => '']))->assertSessionHasNoErrors();

    expect(ContactMessage::query()->sole()->phone)->toBeNull();
});

it('validates the fields', function (array $override, string $field): void {
    $this->post('/contact', contactPayload($override))->assertSessionHasErrors($field);

    expect(ContactMessage::query()->count())->toBe(0);
})->with([
    'name missing' => [['name' => ''], 'name'],
    'email invalid' => [['email' => 'not-an-email'], 'email'],
    'phone not a BD number' => [['phone' => '12345'], 'phone'],
    'subject missing' => [['subject' => ''], 'subject'],
    'subject too long' => [['subject' => str_repeat('a', 151)], 'subject'],
    'message too short' => [['message' => 'short'], 'message'],
    'message too long' => [['message' => str_repeat('a', 3001)], 'message'],
]);

it('strips markup from the text fields', function (): void {
    $this->post('/contact', contactPayload(['subject' => '<b>Hello</b> there', 'message' => '<script>alert(1)</script>Please help me with this']))
        ->assertSessionHasNoErrors();

    $message = ContactMessage::query()->sole();
    expect($message->subject)->toBe('Hello there')
        ->and($message->message)->not->toContain('<script>');
});

it('answers a filled honeypot like a success and stores nothing', function (): void {
    supportAdmin();

    $this->from('/contact')->post('/contact', contactPayload(['website' => 'http://spam.example']))
        ->assertRedirect('/contact')
        ->assertSessionHas('success')
        ->assertSessionHasNoErrors();

    expect(ContactMessage::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('rejects a submission that came back faster than the minimum fill time', function (): void {
    $this->post('/contact', contactPayload(['form_token' => contactToken(1)]))->assertSessionHasErrors('form');

    expect(ContactMessage::query()->count())->toBe(0);
});

it('accepts a submission right after the minimum fill time', function (): void {
    $this->post('/contact', contactPayload(['form_token' => contactToken(3)]))->assertSessionHasNoErrors();

    expect(ContactMessage::query()->count())->toBe(1);
});

it('accepts a form token only once', function (): void {
    $token = contactToken(5);

    $this->post('/contact', contactPayload(['form_token' => $token]))->assertSessionHasNoErrors();
    $this->post('/contact', contactPayload(['form_token' => $token, 'email' => 'other@example.com']))->assertSessionHasErrors('form_token');

    expect(ContactMessage::query()->count())->toBe(1);
});

it('rejects a missing, forged or expired form token', function (?string $token): void {
    $this->post('/contact', contactPayload(['form_token' => $token]))->assertSessionHasErrors('form_token');

    expect(ContactMessage::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'garbage' => ['not-a-token'],
    'expired' => fn () => contactToken(60 * 60 * 5),
]);

it('limits one address from one IP to five messages an hour', function (): void {
    foreach (range(1, 5) as $_) {
        $this->post('/contact', contactPayload())->assertSessionHasNoErrors();
    }

    $this->post('/contact', contactPayload())->assertSessionHasErrors(['form' => __('support.contact.rate_limited')]);

    expect(ContactMessage::query()->count())->toBe(5);

    $this->post('/contact', contactPayload(['email' => 'someone.else@example.com']))->assertSessionHasNoErrors();
});

it('limits one IP across addresses and answers the same way', function (): void {
    foreach (range(1, 15) as $number) {
        $this->post('/contact', contactPayload(['email' => "sender{$number}@example.com"]))->assertSessionHasNoErrors();
    }

    $this->post('/contact', contactPayload(['email' => 'sender16@example.com']))
        ->assertSessionHasErrors(['form' => __('support.contact.rate_limited')]);

    expect(ContactMessage::query()->count())->toBe(15);
});

it('stores a png or pdf attachment on the private disk under a random name', function (UploadedFile $file): void {
    $this->post('/contact', contactPayload(['attachment' => $file]))->assertSessionHasNoErrors();

    $message = ContactMessage::query()->sole();
    Storage::disk('local')->assertExists((string) $message->attachment_path);
    Storage::disk('public')->assertDirectoryEmpty('/');

    expect($message->attachment_path)->not->toContain($file->getClientOriginalName())
        ->and($message->attachment_name)->toBe($file->getClientOriginalName())
        ->and($message->attachment_mime)->toBeIn(['image/png', 'application/pdf'])
        ->and($message->attachment_size)->toBeGreaterThan(0);
})->with([
    'png' => fn () => supportPng(),
    'pdf' => fn () => supportPdf(),
]);

it('strips any path from the client file name', function (): void {
    $this->post('/contact', contactPayload(['attachment' => supportPng('../../etc/evil.png')]))->assertSessionHasNoErrors();

    expect(ContactMessage::query()->sole()->attachment_name)->toBe('evil.png');
});

it('rejects attachments by content, not by name', function (UploadedFile $file): void {
    $this->post('/contact', contactPayload(['attachment' => $file]))->assertSessionHasErrors('attachment');

    expect(ContactMessage::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'php renamed to png' => fn () => supportUpload('photo.png', '<?php echo "owned";'),
    'text renamed to pdf' => fn () => supportUpload('invoice.pdf', 'just some plain text'),
    'html renamed to jpg' => fn () => supportUpload('pic.jpg', '<html><script>alert(1)</script></html>'),
    'svg' => fn () => supportUpload('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'exe' => fn () => supportUpload('setup.exe', "MZ\x90\x00\x03\x00\x00\x00"),
    'pdf over 3 MB' => fn () => supportPdf('big.pdf', 3 * 1024 * 1024 + 10),
]);

it('allows only one attachment on the contact form', function (): void {
    $this->post('/contact', contactPayload(['attachment' => [supportPng(), supportPng('b.png')]]))->assertSessionHasErrors('attachment');
});
