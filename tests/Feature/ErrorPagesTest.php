<?php

use App\Models\User;

it('renders the branded Inertia page for an unknown URL', function () {
    $this->get('/definitely-not-a-page')
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page->component('errors/show')->where('status', 404));
});

it('renders the branded page in English under the /en prefix', function () {
    $this->get('/en/definitely-not-a-page')
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page->component('errors/show')->where('locale', 'en'));
});

it('renders the branded page for a forbidden request', function () {
    $user = User::factory()->approved()->create();

    $this->actingAs($user)
        ->get('/admin/dashboard')
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page->component('errors/show')->where('status', 403));
});

it('keeps JSON responses for JSON callers', function () {
    $this->getJson('/definitely-not-a-page')
        ->assertNotFound()
        ->assertJsonMissingPath('component');
});
