<?php

use App\Models\User;
use App\Notifications\InquiryReceived;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 */
function engagementNotify(User $user, array $overrides = []): DatabaseNotification
{
    /** @var DatabaseNotification */
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => InquiryReceived::class,
        'data' => array_merge([
            'type' => 'inquiry.received',
            'title_key' => 'notifications.inquiry.received.title',
            'body_key' => 'notifications.inquiry.received.body',
            'params' => ['sender' => 'Karim', 'property' => 'Flat'],
            'url' => '/my-inquiries',
        ], $overrides),
    ]);
}

it('requires sign-in', function (): void {
    $this->get(route('notifications.index'))->assertRedirect('/login');
    $this->post(route('notifications.read-all'))->assertRedirect('/login');
});

it('lists only my notifications with their keys and params', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    $mine = engagementNotify($user);
    engagementNotify(User::factory()->approved()->buyer()->create());

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/notifications/index')
            ->where('filter', 'all')
            ->has('notifications.data', 1)
            ->where('notifications.data.0.id', $mine->id)
            ->where('notifications.data.0.title_key', 'notifications.inquiry.received.title')
            ->where('notifications.data.0.params.sender', 'Karim')
            ->where('notifications.data.0.url', '/my-inquiries')
            ->where('notifications.data.0.read_at', null));
});

it('filters unread and paginates', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    foreach (range(1, 17) as $ignored) {
        engagementNotify($user);
    }
    $user->notifications()->first()->markAsRead();

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page->has('notifications.data', 15)->where('notifications.total', 17));

    $this->actingAs($user)->get(route('notifications.index', ['filter' => 'unread']))
        ->assertInertia(fn (Assert $page) => $page->where('filter', 'unread')->where('notifications.total', 16));
});

it('drops unsafe links from the payload', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    engagementNotify($user, ['url' => 'https://evil.example/phish']);
    engagementNotify($user, ['url' => '//evil.example']);

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.data.0.url', null)
            ->where('notifications.data.1.url', null));
});

it('marks one of my notifications as read', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    $notification = engagementNotify($user);

    $this->actingAs($user)->postJson(route('notifications.read', $notification->id))
        ->assertOk()->assertJson(['read' => true]);

    expect($notification->fresh()->read_at)->not->toBeNull()
        ->and($user->unreadNotifications()->count())->toBe(0);
});

it('cannot read or mark someone elses notification (IDOR)', function (): void {
    $owner = User::factory()->approved()->buyer()->create();
    $other = User::factory()->approved()->buyer()->create();
    $notification = engagementNotify($owner);

    $this->actingAs($other)->postJson(route('notifications.read', $notification->id))->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('marks all of my notifications as read without touching anyone elses', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    $other = User::factory()->approved()->buyer()->create();
    engagementNotify($user);
    engagementNotify($user);
    engagementNotify($other);

    $this->actingAs($user)->post(route('notifications.read-all'))->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});

it('reflects the unread count in the shared props', function (): void {
    $user = User::factory()->approved()->buyer()->create();
    engagementNotify($user);
    engagementNotify($user);

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page->where('unreadNotifications', 2));
});
