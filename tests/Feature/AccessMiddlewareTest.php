<?php

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware(['web', 'auth', 'approved'])->get('/_t/members', fn () => 'ok');
    Route::middleware(['web', 'auth', 'role:admin'])->get('/_t/admin-only', fn () => 'ok');
    Route::middleware(['web', 'auth'])->get('/admin/_t/secret', fn () => 'ok');
});

it('sends guests to the login page', function (): void {
    $this->get('/_t/members')->assertRedirect('/login');
});

it('sends guests of admin paths to the admin login', function (): void {
    $this->get('/admin/_t/secret')->assertRedirect('/admin/login');
});

it('lets approved users through and redirects everyone else to the status screen', function (): void {
    $this->actingAs(User::factory()->approved()->create())->get('/_t/members')->assertOk();

    foreach (['pending', 'rejected', 'suspended', 'blocked'] as $state) {
        $this->actingAs(User::factory()->{$state}()->create())
            ->get('/_t/members')
            ->assertRedirect('/account/status');
    }
});

it('rechecks status on every request', function (): void {
    $user = User::factory()->approved()->create();
    $this->actingAs($user)->get('/_t/members')->assertOk();

    $user->forceFill(['status' => 'suspended'])->save();

    $this->get('/_t/members')->assertRedirect('/account/status');
});

it('allows only the listed roles', function (): void {
    $this->actingAs(User::factory()->approved()->seller()->create())->get('/_t/admin-only')->assertForbidden();
    $this->actingAs(User::factory()->approved()->admin()->create())->get('/_t/admin-only')->assertOk();
});

it('writes activity log entries', function (): void {
    $user = User::factory()->approved()->create();

    $log = ActivityLogger::log($user, 'user.approved', $user, ['note' => 'x']);

    expect($log->action)->toBe('user.approved')
        ->and($log->user_id)->toBe($user->id)
        ->and($log->subject_id)->toBe($user->id)
        ->and($log->properties)->toBe(['note' => 'x']);
});
