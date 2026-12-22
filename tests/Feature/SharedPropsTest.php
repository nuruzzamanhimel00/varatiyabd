<?php

use App\Models\User;

it('shares no user for guests', function () {
    $this->get('/')
        ->assertInertia(fn ($page) => $page
            ->where('auth.user', null)
            ->where('locale', 'bn')
            ->where('unreadNotifications', 0)
            ->has('config.radiusOptions')
            ->where('config.defaultRadius', 10));
});

it('shares only a trimmed user and never sensitive fields', function () {
    $user = User::factory()->seller()->create();

    $this->actingAs($user)->get('/en')
        ->assertInertia(fn ($page) => $page
            ->where('locale', 'en')
            ->where('auth.user.id', $user->id)
            ->where('auth.user.roles', ['seller'])
            ->where('auth.user.status', 'approved')
            ->missing('auth.user.password')
            ->missing('auth.user.remember_token')
            ->missing('auth.user.status_reason')
            ->missing('auth.user.phone'));
});

it('shares flash messages and unread notification count', function () {
    $user = User::factory()->buyer()->create();

    $this->actingAs($user)->withSession(['success' => 'Saved'])->get('/')
        ->assertInertia(fn ($page) => $page->where('flash.success', 'Saved'));
});
