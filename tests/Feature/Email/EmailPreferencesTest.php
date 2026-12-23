<?php

use App\Enums\EmailCategory;
use App\Models\ActivityLog;
use App\Models\EmailPreference;
use App\Models\User;
use App\Notifications\AccountResetPassword;
use App\Notifications\AccountStatusNotification;
use App\Notifications\AccountVerifiedNotification;
use App\Notifications\AccountVerifyEmail;
use App\Notifications\BaseAppNotification;
use App\Notifications\ContactMessageReceived;
use App\Notifications\InquiryReceived;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyExpiredNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Notifications\ReportDismissed;
use App\Notifications\ReportResolved;
use App\Notifications\SavedSearchDigest;
use App\Notifications\SupportTicketCreated;
use App\Notifications\SupportTicketReplied;
use App\Notifications\SupportTicketStatusChanged;
use App\Notifications\SupportTicketUserReplied;
use App\Notifications\VisitRequestNotification;
use App\Services\EmailPreferences;
use Illuminate\Support\Facades\Notification;

function optOut(User $user, EmailCategory ...$categories): void
{
    foreach ($categories as $category) {
        EmailPreference::query()->create(['user_id' => $user->id, 'category' => $category->value, 'enabled' => false]);
    }
}

function channelsFor(BaseAppNotification $notification, User $user): array
{
    return $notification->via($user);
}

it('defaults every optional category to on', function (): void {
    $user = User::factory()->approved()->create();

    expect(app(EmailPreferences::class)->forUser($user))->toBe([
        'inquiries' => true,
        'visits' => true,
        'property_updates' => true,
        'saved_searches' => true,
        'support' => true,
        'news' => true,
    ])->and(EmailCategory::optional())->not->toContain(EmailCategory::Mandatory);
});

it('sends mail and in-app by default', function (): void {
    $user = User::factory()->approved()->create();

    expect(channelsFor(new InquiryReceived('Karim', 'Flat'), $user))->toBe(['database', 'mail']);
});

it('drops only the mail channel once the category is switched off', function (BaseAppNotification $notification, EmailCategory $category): void {
    $user = User::factory()->approved()->create();
    optOut($user, $category);

    expect($notification->category())->toBe($category)
        ->and(channelsFor($notification, $user))->toBe(['database']);

    $other = User::factory()->approved()->create();
    expect(channelsFor($notification, $other))->toBe(['database', 'mail']);
})->with([
    'inquiry' => [fn () => new InquiryReceived('Karim', 'Flat'), EmailCategory::Inquiries],
    'visit' => [fn () => new VisitRequestNotification('requested', 'Karim', 'Flat'), EmailCategory::Visits],
    'listing approved' => [fn () => new PropertyApprovedNotification(1, 'Flat'), EmailCategory::PropertyUpdates],
    'listing rejected' => [fn () => new PropertyRejectedNotification(1, 'Flat', 'x'), EmailCategory::PropertyUpdates],
    'listing changes' => [fn () => new PropertyChangesRequestedNotification(1, 'Flat', 'x'), EmailCategory::PropertyUpdates],
    'listing expired' => [fn () => new PropertyExpiredNotification(1, 'Flat'), EmailCategory::PropertyUpdates],
    'saved search' => [fn () => new SavedSearchDigest(1, 'Dhaka', 2, ['A'], '/properties'), EmailCategory::SavedSearches],
    'ticket created' => [fn () => new SupportTicketCreated(1, 'TKT-1', 'S'), EmailCategory::Support],
    'ticket replied' => [fn () => new SupportTicketReplied(1, 'TKT-1', 'S'), EmailCategory::Support],
    'ticket user replied' => [fn () => new SupportTicketUserReplied(1, 'TKT-1', 'S'), EmailCategory::Support],
    'ticket closed' => [fn () => new SupportTicketStatusChanged(1, 'TKT-1', 'S', 'closed'), EmailCategory::Support],
    'report resolved' => [fn () => new ReportResolved('Flat'), EmailCategory::Support],
    'report dismissed' => [fn () => new ReportDismissed('Flat'), EmailCategory::Support],
]);

it('keeps contact-message mail off unless configured, and honours the preference when on', function (): void {
    $admin = User::factory()->approved()->admin()->create();

    config(['support.contact.notify_by_mail' => false]);
    expect(channelsFor(new ContactMessageReceived(1, 'S'), $admin))->toBe(['database']);

    config(['support.contact.notify_by_mail' => true]);
    expect(channelsFor(new ContactMessageReceived(1, 'S'), $admin))->toBe(['database', 'mail']);

    optOut($admin, EmailCategory::Support);
    expect(channelsFor(new ContactMessageReceived(1, 'S'), $admin))->toBe(['database']);
});

it('always sends mandatory mail, even when every optional category is off', function (BaseAppNotification $notification): void {
    $user = User::factory()->approved()->create();
    optOut($user, ...EmailCategory::optional());

    expect($notification->category())->toBe(EmailCategory::Mandatory)
        ->and(channelsFor($notification, $user))->toBe(['database', 'mail']);
})->with([
    'approved' => [fn () => new AccountStatusNotification('approved')],
    'suspended' => [fn () => new AccountStatusNotification('suspended', 'x')],
    'verified owner' => [fn () => new AccountVerifiedNotification],
]);

it('never gates verification or password-reset mail', function (): void {
    Notification::fake();
    $user = User::factory()->approved()->create();
    optOut($user, ...EmailCategory::optional());

    $user->sendEmailVerificationNotification();
    $user->sendPasswordResetNotification('token');

    Notification::assertSentTo($user, AccountVerifyEmail::class);
    Notification::assertSentTo($user, AccountResetPassword::class);
});

it('treats a notifiable that is not a stored user as always allowed', function (): void {
    expect(app(EmailPreferences::class)->allows(new User, EmailCategory::Inquiries))->toBeTrue()
        ->and(app(EmailPreferences::class)->allows(Notification::route('mail', 'a@example.test'), EmailCategory::News))->toBeTrue();
});

it('lets a user save their own choices and logs the change', function (): void {
    $user = User::factory()->approved()->buyer()->create();

    $this->actingAs($user)
        ->patch('/settings/email-preferences', ['preferences' => ['inquiries' => false, 'news' => '0', 'visits' => true]])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(app(EmailPreferences::class)->forUser($user))->toMatchArray(['inquiries' => false, 'news' => false, 'visits' => true, 'support' => true]);
    expect(ActivityLog::query()->where('action', 'email_preferences.updated')->where('user_id', $user->id)->count())->toBe(1);

    $this->actingAs($user)
        ->patch('/en/settings/email-preferences', ['preferences' => ['inquiries' => true]])
        ->assertSessionHasNoErrors();

    expect(app(EmailPreferences::class)->forUser($user)['inquiries'])->toBeTrue();
});

it('only ever changes the signed-in users own choices', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    $other = User::factory()->approved()->buyer()->create();

    $this->actingAs($user)->patch('/settings/email-preferences', ['preferences' => ['support' => false, 'user_id' => $other->id]])
        ->assertSessionHasErrors('preferences');

    $this->actingAs($user)->patch('/settings/email-preferences', ['preferences' => ['support' => false]]);

    expect(app(EmailPreferences::class)->forUser($other)['support'])->toBeTrue()
        ->and(EmailPreference::query()->where('user_id', $other->id)->count())->toBe(0);
});

it('rejects the mandatory category, unknown keys and non-boolean values', function (array $payload): void {
    $user = User::factory()->approved()->buyer()->create();

    $this->actingAs($user)->patch('/settings/email-preferences', $payload)->assertSessionHasErrors();

    expect(EmailPreference::query()->count())->toBe(0);
})->with([
    'mandatory' => [['preferences' => ['mandatory' => false]]],
    'unknown' => [['preferences' => ['spam' => true]]],
    'not boolean' => [['preferences' => ['inquiries' => 'maybe']]],
    'missing' => [[]],
    'not array' => [['preferences' => 'off']],
]);

it('sends guests to the login', function (): void {
    $this->patch('/settings/email-preferences', ['preferences' => ['news' => false]])->assertRedirect('/login');
});

it('shows the preferences on the settings page', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    optOut($user, EmailCategory::SavedSearches);

    $this->actingAs($user)->get('/settings')->assertOk()->assertInertia(fn ($page) => $page
        ->component('dashboard/settings')
        ->where('emailPreferences.saved_searches', false)
        ->where('emailPreferences.inquiries', true)
        ->missing('emailPreferences.mandatory'));
});
