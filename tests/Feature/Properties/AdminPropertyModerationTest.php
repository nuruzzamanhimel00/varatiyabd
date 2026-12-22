<?php

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Models\Property;
use App\Models\User;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Services\PropertyWorkflow;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Notification::fake();
    $this->admin = PropertyFixtures::admin();
    $this->owner = PropertyFixtures::seller();
    $this->pending = PropertyFixtures::listing($this->owner, 'pending', images: 2);
});

it('keeps guests, sellers and buyers out of the admin queue', function (): void {
    $this->get('/admin/properties')->assertRedirect('/admin/login');
    $this->actingAs($this->owner)->get('/admin/properties')->assertForbidden();
    $this->actingAs(User::factory()->approved()->buyer()->create())->get("/admin/properties/{$this->pending->id}")->assertForbidden();
    $this->actingAs($this->owner)->post("/admin/properties/{$this->pending->id}/approve")->assertForbidden();
    expect($this->pending->fresh()->status)->toBe(PropertyStatus::Pending);
});

it('shows the pending queue by default and filters by status, category and search', function (): void {
    PropertyFixtures::listing($this->owner, 'draft');
    $approved = PropertyFixtures::listing($this->owner, 'approved', images: 1, attributes: ['title' => 'Unique Gulshan Duplex']);

    $this->actingAs($this->admin)->get('/admin/properties')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/properties/index')
            ->where('filters.status', 'pending')
            ->has('properties.data', 1)
            ->where('properties.data.0.id', $this->pending->id)
            ->where('counts.pending', 1));

    $this->actingAs($this->admin)->get('/admin/properties?status=all')->assertInertia(fn (Assert $page) => $page->has('properties.data', 3));
    $this->actingAs($this->admin)->get('/admin/properties?status=approved&search=gulshan')
        ->assertInertia(fn (Assert $page) => $page->has('properties.data', 1)->where('properties.data.0.id', $approved->id));
    $this->actingAs($this->admin)->get("/admin/properties?status=all&category={$approved->category_id}")
        ->assertInertia(fn (Assert $page) => $page->has('properties.data', 1));
    $this->actingAs($this->admin)->get("/admin/properties?status=all&search={$approved->id}")
        ->assertInertia(fn (Assert $page) => $page->where('properties.data', fn ($rows) => collect($rows)->pluck('id')->contains($approved->id)));
    $this->actingAs($this->admin)->get('/admin/properties?status=bogus')->assertSessionHasErrors('status');
});

it('treats like wildcards in search literally', function (): void {
    $this->actingAs($this->admin)->get('/admin/properties?status=all&search=%25')
        ->assertInertia(fn (Assert $page) => $page->has('properties.data', 0));
});

it('shows the review page with history and owner summary but no owner email or phone', function (): void {
    app(PropertyWorkflow::class)->addNote($this->pending, $this->admin, 'Check the photos twice.');

    $this->actingAs($this->admin)->get("/admin/properties/{$this->pending->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/properties/show')
            ->where('property.id', $this->pending->id)
            ->has('property.images', 2)
            ->where('owner.name', $this->owner->name)
            ->missing('owner.email')
            ->missing('owner.phone')
            ->has('history', 1)
            ->where('can.approve', true));
});

it('approves a pending listing and notifies the owner', function (): void {
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/approve")
        ->assertRedirect("/admin/properties/{$this->pending->id}")
        ->assertSessionHas('success');

    expect($this->pending->fresh()->status)->toBe(PropertyStatus::Approved);
    Notification::assertSentTo($this->owner, PropertyApprovedNotification::class);
});

it('cannot approve a listing without images or with an unapproved owner', function (): void {
    $noImages = PropertyFixtures::listing($this->owner, 'pending');
    $this->actingAs($this->admin)->post("/admin/properties/{$noImages->id}/approve")->assertSessionHasErrors('blockers.images');
    expect($noImages->fresh()->status)->toBe(PropertyStatus::Pending);

    $this->owner->forceFill(['status' => 'suspended'])->save();
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/approve")->assertSessionHasErrors('approval.owner');
    expect($this->pending->fresh()->status)->toBe(PropertyStatus::Pending);
    Notification::assertNothingSent();
});

it('cannot approve twice or approve a draft', function (): void {
    $draft = PropertyFixtures::listing($this->owner, 'draft', images: 1);
    $this->actingAs($this->admin)->post("/admin/properties/{$draft->id}/approve")->assertForbidden();

    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/approve");
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/approve")->assertForbidden();
});

it('does not let an admin moderate their own listing', function (): void {
    $this->admin->assignRole(UserRole::Seller);
    $own = PropertyFixtures::listing($this->admin, 'pending', images: 1);

    $this->actingAs($this->admin)->post("/admin/properties/{$own->id}/approve")->assertForbidden();
    $this->actingAs($this->admin)->post("/admin/properties/{$own->id}/reject", ['reason' => 'Not allowed'])->assertForbidden();
});

it('rejects only with a reason', function (): void {
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/reject", ['reason' => ''])->assertSessionHasErrors('reason');
    expect($this->pending->fresh()->status)->toBe(PropertyStatus::Pending);

    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/reject", ['reason' => 'Photos do not match the address.'])
        ->assertSessionHasNoErrors();

    expect($this->pending->fresh()->status)->toBe(PropertyStatus::Rejected)
        ->and($this->pending->fresh()->rejection_reason)->toBe('Photos do not match the address.');
    Notification::assertSentTo($this->owner, PropertyRejectedNotification::class, fn ($n) => $n->reason === 'Photos do not match the address.');
});

it('requests changes only with a message', function (): void {
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/request-changes", [])->assertSessionHasErrors('message');

    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/request-changes", ['message' => 'Please add the floor number.']);

    expect($this->pending->fresh()->status)->toBe(PropertyStatus::ChangesRequested);
    Notification::assertSentTo($this->owner, PropertyChangesRequestedNotification::class);
});

it('adds internal notes that never reach the owner pages', function (): void {
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/notes", ['note' => ''])->assertSessionHasErrors('note');
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/notes", ['note' => 'Looks like a duplicate of #12.'])
        ->assertSessionHasNoErrors();

    expect($this->pending->statusHistories()->where('is_internal', true)->count())->toBe(1);

    $draft = PropertyFixtures::listing($this->owner, 'draft');
    $this->actingAs($this->owner)->get("/my-properties/{$draft->id}/edit")
        ->assertInertia(fn (Assert $page) => $page->missing('history'));
    $this->actingAs($this->owner)->post("/admin/properties/{$this->pending->id}/notes", ['note' => 'sneaky'])->assertForbidden();
});

it('archives a listing from the admin and still lists it', function (): void {
    $this->actingAs($this->admin)->post("/admin/properties/{$this->pending->id}/archive")->assertSessionHas('success');

    expect($this->pending->fresh()->status)->toBe(PropertyStatus::Archived);
    $this->actingAs($this->admin)->get('/admin/properties?status=archived')
        ->assertInertia(fn (Assert $page) => $page->has('properties.data', 1));
});

it('can open archived and soft deleted listings', function (): void {
    app(PropertyWorkflow::class)->archive($this->pending, $this->owner, softDelete: true);

    $this->actingAs($this->admin)->get("/admin/properties/{$this->pending->id}")
        ->assertInertia(fn (Assert $page) => $page->where('property.is_archived', true)->where('can.approve', false));
    expect(Property::withTrashed()->count())->toBe(1);
});
