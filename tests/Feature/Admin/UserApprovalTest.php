<?php

use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\User;
use App\Notifications\AccountStatusNotification;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
});

it('sends guests to the admin login and forbids non admins', function (): void {
    $target = User::factory()->pending()->create();

    $this->get('/admin/users')->assertRedirect('/admin/login');
    $this->post("/admin/users/{$target->id}/approve")->assertRedirect('/admin/login');

    foreach (['seller', 'buyer'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get('/admin/users')->assertForbidden();
        $this->get("/admin/users/{$target->id}")->assertForbidden();
        $this->post("/admin/users/{$target->id}/approve")->assertForbidden();
        $this->post("/admin/users/{$target->id}/block", ['reason' => 'x'])->assertForbidden();
    }

    expect($target->fresh()->status)->toBe(UserStatus::Pending);
});

it('does not let a non approved admin in', function (): void {
    $this->actingAs(User::factory()->admin()->suspended()->create())->get('/admin/users')->assertRedirect('/account/status');
});

it('lists users with status filter, search, counts and the email verified flag', function (): void {
    User::factory()->pending()->unverified()->create(['name' => 'Nasrin Akter', 'email' => 'nasrin@example.com']);
    User::factory()->pending()->create(['name' => 'Karim Uddin', 'phone' => '01712345600']);
    User::factory()->suspended()->create(['name' => 'Suspended Sam']);

    $this->actingAs($this->admin)->get('/admin/users?status=pending')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/users/index')
            ->where('filters.status', 'pending')
            ->has('users.data', 2)
            ->where('counts.pending', 2)
            ->where('counts.suspended', 1)
            ->where('counts.approved', 1)
            ->has('users.data.0', fn (AssertableInertia $row) => $row
                ->has('email_verified')
                ->missing('password')
                ->missing('remember_token')
                ->missing('status_reason')
                ->etc()));

    $this->get('/admin/users?q=nasrin')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('users.data', 1)->where('users.data.0.email_verified', false));
    $this->get('/admin/users?q=0171234560')->assertInertia(fn (AssertableInertia $page) => $page->has('users.data', 1));
    $this->get('/admin/users?q=%25')->assertInertia(fn (AssertableInertia $page) => $page->has('users.data', 0));
});

it('ignores an unknown status filter and paginates', function (): void {
    User::factory()->count(20)->pending()->create();

    $this->actingAs($this->admin)->get('/admin/users?status=hacked')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('users.data', 15)->has('users.links')->where('filters.status', null));
});

it('shows a user with abilities and history', function (): void {
    $target = User::factory()->pending()->create();

    $this->actingAs($this->admin)->get("/admin/users/{$target->id}")->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/users/show')
            ->where('account.id', $target->id)
            ->where('abilities.approve', true)
            ->where('abilities.reject', true)
            ->where('abilities.block', true)
            ->where('abilities.suspend', false)
            ->where('abilities.reactivate', false)
            ->missing('account.password')
            ->missing('account.remember_token'));
});

it('approves a pending user, logs it, notifies and records who approved', function (): void {
    Notification::fake();
    $target = User::factory()->pending()->create();

    $this->actingAs($this->admin)->from('/admin/users')->post("/admin/users/{$target->id}/approve")
        ->assertRedirect('/admin/users')->assertSessionHas('success');

    $target->refresh();
    expect($target->status)->toBe(UserStatus::Approved)
        ->and($target->approved_by)->toBe($this->admin->id)
        ->and($target->approved_at)->not->toBeNull()
        ->and($target->status_reason)->toBeNull();

    $log = ActivityLog::where('action', 'user.approved')->sole();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->subject_id)->toBe($target->id)
        ->and($log->properties)->toMatchArray(['from' => 'pending', 'to' => 'approved']);

    Notification::assertSentTo($target, AccountStatusNotification::class, fn ($n) => $n->type() === 'account.approved');
});

it('lets an approved account reach the dashboard after approval', function (): void {
    $target = User::factory()->pending()->create();
    $this->actingAs($this->admin)->post("/admin/users/{$target->id}/approve");

    $this->actingAs($target->fresh())->get('/dashboard')->assertOk();
});

it('runs each transition with its reason, log entry and notification', function (string $action, string $from, string $to, string $event, bool $needsReason): void {
    Notification::fake();
    $target = User::factory()->{$from}()->create();
    $payload = $needsReason ? ['reason' => 'Because of a good reason.'] : [];

    $this->actingAs($this->admin)->post("/admin/users/{$target->id}/{$action}", $payload)->assertSessionHasNoErrors()->assertSessionHas('success');

    $target->refresh();
    expect($target->status->value)->toBe($to)
        ->and($target->status_reason)->toBe($needsReason ? 'Because of a good reason.' : null);

    $log = ActivityLog::where('action', 'user.'.$event)->sole();
    expect($log->user_id)->toBe($this->admin->id)->and($log->subject_id)->toBe($target->id);
    if ($needsReason) {
        expect($log->properties['reason'])->toBe('Because of a good reason.');
    }

    Notification::assertSentTo($target, AccountStatusNotification::class, fn ($n) => $n->type() === 'account.'.$event
        && ($needsReason ? $n->reason === 'Because of a good reason.' : $n->reason === null));
})->with([
    'reject pending' => ['reject', 'pending', 'rejected', 'rejected', true],
    'suspend approved' => ['suspend', 'approved', 'suspended', 'suspended', true],
    'block approved' => ['block', 'approved', 'blocked', 'blocked', true],
    'block pending' => ['block', 'pending', 'blocked', 'blocked', true],
    'reactivate suspended' => ['reactivate', 'suspended', 'approved', 'reactivated', false],
    'reactivate blocked' => ['reactivate', 'blocked', 'approved', 'reactivated', false],
    'approve rejected' => ['approve', 'rejected', 'approved', 'approved', false],
]);

it('requires a reason of at most 500 characters to reject, suspend or block', function (string $action): void {
    $target = User::factory()->pending()->create();
    $this->actingAs($this->admin);

    $this->post("/admin/users/{$target->id}/{$action}", [])->assertSessionHasErrors('reason');
    $this->post("/admin/users/{$target->id}/{$action}", ['reason' => str_repeat('a', 501)])->assertSessionHasErrors('reason');
    $this->post("/admin/users/{$target->id}/{$action}", ['reason' => '   '])->assertSessionHasErrors('reason');

    expect($target->fresh()->status)->toBe(UserStatus::Pending);
    $this->post("/admin/users/{$target->id}/{$action}", ['reason' => str_repeat('a', 500)]);
})->with(['reject', 'suspend', 'block']);

it('refuses illegal transitions without changing anything or notifying', function (string $action, string $from): void {
    Notification::fake();
    $target = User::factory()->{$from}()->create();
    $status = $target->status;

    $this->actingAs($this->admin)->post("/admin/users/{$target->id}/{$action}", ['reason' => 'Because.'])
        ->assertSessionHas('error');

    expect($target->fresh()->status)->toBe($status);
    Notification::assertNothingSent();
    expect(ActivityLog::count())->toBe(0);
})->with([
    'approve approved' => ['approve', 'approved'],
    'approve blocked' => ['approve', 'blocked'],
    'reject approved' => ['reject', 'approved'],
    'suspend pending' => ['suspend', 'pending'],
    'block blocked' => ['block', 'blocked'],
    'reactivate pending' => ['reactivate', 'pending'],
    'reactivate approved' => ['reactivate', 'approved'],
]);

it('cannot act on itself', function (string $action): void {
    Notification::fake();

    $this->actingAs($this->admin)->post("/admin/users/{$this->admin->id}/{$action}", ['reason' => 'Because.'])->assertForbidden();

    expect($this->admin->fresh()->status)->toBe(UserStatus::Approved);
    Notification::assertNothingSent();
})->with(['approve', 'reject', 'suspend', 'block', 'reactivate']);

it('hides every action for the admin own detail page', function (): void {
    $this->actingAs($this->admin)->get("/admin/users/{$this->admin->id}")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('abilities.suspend', false)->where('abilities.block', false));
});

it('lets one approved admin moderate another', function (): void {
    $second = User::factory()->admin()->create();

    $this->actingAs($this->admin)->post("/admin/users/{$second->id}/suspend", ['reason' => 'Review.'])->assertSessionHasNoErrors();

    expect($second->fresh()->status)->toBe(UserStatus::Suspended);
});

it('never lets the last approved admin be moderated, not even by a demoted admin', function (): void {
    $suspended = User::factory()->admin()->suspended()->create();
    $policy = new UserPolicy;

    // The only approved admin cannot be touched by an admin who is no longer approved ...
    expect($policy->block($suspended, $this->admin))->toBeFalse()
        ->and($policy->suspend($suspended, $this->admin))->toBeFalse();

    // ... and the admin themself is refused too, so the last admin can never be removed.
    expect($policy->block($this->admin, $this->admin))->toBeFalse();
});

it('keeps a suspended or blocked owner out of the public listings', function (): void {
    $owner = User::factory()->seller()->create();
    $property = Property::factory()->for($owner, 'owner')->create(['status' => 'approved']);
    expect(Property::publiclyVisible()->whereKey($property->id)->exists())->toBeTrue();

    $this->actingAs($this->admin)->post("/admin/users/{$owner->id}/suspend", ['reason' => 'Review.']);

    expect(Property::publiclyVisible()->whereKey($property->id)->exists())->toBeFalse();
});

it('returns 404 for unknown users', function (): void {
    $this->actingAs($this->admin)->get('/admin/users/999999')->assertNotFound();
    $this->post('/admin/users/999999/approve')->assertNotFound();
});

it('works under /en too', function (): void {
    Notification::fake();
    $target = User::factory()->pending()->create();

    $this->actingAs($this->admin)->get('/en/admin/users')->assertOk();
    $this->post("/en/admin/users/{$target->id}/approve")->assertSessionHas('success');
});
