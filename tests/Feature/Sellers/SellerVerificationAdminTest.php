<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\AccountVerifiedNotification;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
    $this->seller = User::factory()->seller()->create();
});

it('sends guests to the admin login and forbids sellers and buyers', function () {
    $this->post("/admin/users/{$this->seller->id}/verify")->assertRedirect('/admin/login');
    $this->post("/admin/users/{$this->seller->id}/unverify")->assertRedirect('/admin/login');

    foreach (['seller', 'buyer'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->post("/admin/users/{$this->seller->id}/verify")->assertForbidden();
        $this->post("/admin/users/{$this->seller->id}/unverify")->assertForbidden();
    }

    expect($this->seller->fresh()->admin_verified_at)->toBeNull();
});

it('does not let a suspended admin verify', function () {
    $this->actingAs(User::factory()->admin()->suspended()->create())
        ->post("/admin/users/{$this->seller->id}/verify")
        ->assertRedirect('/account/status');

    expect($this->seller->fresh()->admin_verified_at)->toBeNull();
});

it('lets an admin verify a seller, logs it and notifies the seller', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post("/admin/users/{$this->seller->id}/verify")
        ->assertRedirect()
        ->assertSessionHas('success');

    $fresh = $this->seller->fresh();

    expect($fresh->admin_verified_at)->not->toBeNull()
        ->and($fresh->isAdminVerified())->toBeTrue();

    $log = ActivityLog::where('action', 'user.admin_verified')->sole();

    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->subject_id)->toBe($this->seller->id);

    Notification::assertSentTo($this->seller, AccountVerifiedNotification::class, fn (AccountVerifiedNotification $notification): bool => $notification->type() === 'account.admin_verified');
});

it('stores a database notification with bn and en translation keys', function () {
    $this->actingAs($this->admin)->post("/admin/users/{$this->seller->id}/verify")->assertRedirect();

    $payload = $this->seller->notifications()->sole()->data;

    expect($payload['type'])->toBe('account.admin_verified')
        ->and($payload['title_key'])->toBe('notifications.account.admin_verified.title')
        ->and($payload['body_key'])->toBe('notifications.account.admin_verified.body');
});

it('writes the verification email in the user locale and says it does not prove ownership', function (string $locale, string $subject, string $disclaimer) {
    $user = User::factory()->seller()->create(['locale' => $locale]);

    app()->setLocale($locale);
    $mail = (new AccountVerifiedNotification)->toMail($user);
    $text = implode(' ', array_map(fn ($line): string => (string) $line, $mail->introLines));

    expect($mail->subject)->toBe($subject)
        ->and($text)->toContain($disclaimer);
})->with([
    'en' => ['en', 'Your account is now verified by VaratiyaBD', 'does not confirm ownership of any property'],
    'bn' => ['bn', 'VaratiyaBD আপনার অ্যাকাউন্ট যাচাই করেছে', 'সম্পত্তির মালিকানা নিশ্চিত করে না'],
]);

it('survives a queue serialisation round trip', function () {
    $restored = unserialize(serialize(new AccountVerifiedNotification));

    expect($restored->type())->toBe('account.admin_verified');
});

it('lets an admin remove the verification and logs it without notifying', function () {
    $verified = User::factory()->seller()->adminVerified()->create();
    Notification::fake();

    $this->actingAs($this->admin)->post("/admin/users/{$verified->id}/unverify")
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($verified->fresh()->admin_verified_at)->toBeNull();

    $log = ActivityLog::where('action', 'user.admin_unverified')->sole();

    expect($log->user_id)->toBe($this->admin->id)->and($log->subject_id)->toBe($verified->id);

    Notification::assertNothingSent();
});

it('refuses impossible verification changes', function () {
    $verified = User::factory()->seller()->adminVerified()->create();

    $this->actingAs($this->admin);

    // Already verified, never verified, self, and accounts that are not approved.
    $this->post("/admin/users/{$verified->id}/verify")->assertForbidden();
    $this->post("/admin/users/{$this->seller->id}/unverify")->assertForbidden();
    $this->post("/admin/users/{$this->admin->id}/verify")->assertForbidden();

    foreach (['pending', 'suspended', 'blocked', 'rejected'] as $state) {
        $user = User::factory()->{$state}()->seller()->create();

        $this->post("/admin/users/{$user->id}/verify")->assertForbidden();
        expect($user->fresh()->admin_verified_at)->toBeNull();
    }

    expect(ActivityLog::count())->toBe(0);
});

it('lets an admin remove the badge from a suspended seller', function () {
    $suspended = User::factory()->seller()->suspended()->adminVerified()->create();

    $this->actingAs($this->admin)->post("/admin/users/{$suspended->id}/unverify")->assertRedirect();

    expect($suspended->fresh()->admin_verified_at)->toBeNull();
});

it('works under the English prefix too', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post("/en/admin/users/{$this->seller->id}/verify")->assertRedirect();

    expect($this->seller->fresh()->isAdminVerified())->toBeTrue();
});

it('shows the verification level and abilities on the admin user page', function () {
    $this->actingAs($this->admin)->get("/admin/users/{$this->seller->id}")->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('verification.level', 'email_verified')
            ->where('verification.can_verify', true)
            ->where('verification.can_unverify', false));

    $this->seller->forceFill(['admin_verified_at' => now()])->save();

    $this->get("/admin/users/{$this->seller->id}")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('verification.level', 'admin_verified')
        ->where('verification.can_verify', false)
        ->where('verification.can_unverify', true));
});

it('keeps the policy rules in one place', function () {
    $policy = new UserPolicy;
    $verified = User::factory()->seller()->adminVerified()->create();

    expect($policy->verify($this->admin, $this->seller))->toBeTrue()
        ->and($policy->verify($this->admin, $verified))->toBeFalse()
        ->and($policy->unverify($this->admin, $verified))->toBeTrue()
        ->and($policy->unverify($this->admin, $this->seller))->toBeFalse()
        ->and($policy->verify($this->seller, User::factory()->create()))->toBeFalse();
});
