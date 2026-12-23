<?php

use App\Models\User;
use App\Notifications\AccountResetPassword;
use App\Notifications\AccountVerifyEmail;
use App\Notifications\PropertyApprovedNotification;
use App\Services\Settings;

beforeEach(function (): void {
    $this->user = User::factory()->approved()->create(['locale' => 'en']);
});

function sentFrom(): array
{
    $message = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();

    return [
        'from' => $message->getFrom()[0]->getAddress(),
        'name' => $message->getFrom()[0]->getName(),
        'reply' => array_map(fn ($address) => $address->getAddress(), $message->getReplyTo()),
    ];
}

it('uses the configured defaults when the email settings are blank', function (): void {
    config(['mail.from.address' => 'default@example.test', 'mail.from.name' => 'Default Name']);

    $this->user->notify(new PropertyApprovedNotification(1, 'Flat'));

    expect(sentFrom())->toBe(['from' => 'default@example.test', 'name' => 'Default Name', 'reply' => []]);
});

it('applies the admin sender name, address and reply-to to notification mail', function (): void {
    app(Settings::class)->update('email', ['from_name' => 'VaratiyaBD Team', 'from_address' => 'team@example.test', 'reply_to' => 'help@example.test']);

    $this->user->notify(new PropertyApprovedNotification(1, 'Flat'));

    expect(sentFrom())->toBe(['from' => 'team@example.test', 'name' => 'VaratiyaBD Team', 'reply' => ['help@example.test']]);
});

it('lets the name alone override while the address stays the default', function (): void {
    config(['mail.from.address' => 'default@example.test']);
    app(Settings::class)->update('email', ['from_name' => 'Only Name']);

    $this->user->notify(new PropertyApprovedNotification(1, 'Flat'));

    expect(sentFrom())->toMatchArray(['from' => 'default@example.test', 'name' => 'Only Name']);
});

it('applies the sender to the verification and reset mails too', function (): void {
    app(Settings::class)->update('email', ['from_name' => 'VaratiyaBD Team', 'from_address' => 'team@example.test', 'reply_to' => 'help@example.test']);

    $this->user->notify(new AccountVerifyEmail);
    expect(sentFrom())->toBe(['from' => 'team@example.test', 'name' => 'VaratiyaBD Team', 'reply' => ['help@example.test']]);

    $this->user->notify(new AccountResetPassword('token'));
    expect(sentFrom()['from'])->toBe('team@example.test');
});

it('lets an admin save the email settings and rejects bad values', function (): void {
    $admin = User::factory()->approved()->admin()->create();

    $this->actingAs($admin)->put('/admin/settings/email', ['values' => ['from_name' => 'VaratiyaBD', 'from_address' => 'hello@example.test', 'reply_to' => 'help@example.test']])
        ->assertSessionHasNoErrors();

    expect(app(Settings::class)->string('email', 'from_address'))->toBe('hello@example.test');

    foreach ([['from_address' => 'nope'], ['reply_to' => 'nope'], ['from_name' => "Evil\r\nBcc: x@y.z"], ['from_name' => 'A <b@c.d>'], ['from_name' => str_repeat('a', 101)]] as $values) {
        $this->actingAs($admin)->put('/admin/settings/email', ['values' => $values])->assertSessionHasErrors(array_key_first($values));
    }

    expect(app(Settings::class)->string('email', 'from_name'))->toBe('VaratiyaBD');
});
