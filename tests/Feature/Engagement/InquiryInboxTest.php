<?php

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

/**
 * @param  array<string, mixed>  $attributes
 */
function engagementInquiry(Property $property, User $buyer, array $attributes = []): Inquiry
{
    return Inquiry::factory()->create(array_merge([
        'property_id' => $property->id,
        'seller_id' => $property->user_id,
        'buyer_id' => $buyer->id,
    ], $attributes));
}

it('requires sign-in', function (): void {
    $this->get(route('inquiries.index'))->assertRedirect('/login');
    $this->patch(route('inquiries.update', Inquiry::factory()->create()), ['status' => 'closed'])
        ->assertRedirect('/login');
});

it('shows the seller their received inquiries and nobody elses', function (): void {
    $property = engagementListing();
    $mine = engagementInquiry($property, engagementBuyer());
    Inquiry::factory()->create();

    $this->actingAs($property->owner)
        ->get(route('inquiries.index', ['tab' => 'received']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/inquiries/index')
            ->where('tab', 'received')
            ->where('counts.received', 1)
            ->where('counts.received_new', 0)
            ->where('counts.sent', 0)
            ->has('inquiries.data', 1)
            ->where('inquiries.data.0.id', $mine->id)
            ->where('inquiries.data.0.counterpart_name', 'Karim Hossain')
            ->where('inquiries.data.0.property.title', $property->title));
});

it('shows the sender only the inquiries they sent', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();
    engagementInquiry($property, $buyer);
    engagementInquiry(engagementListing(), engagementBuyer());

    $this->actingAs($buyer)
        ->get(route('inquiries.index', ['tab' => 'sent']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'sent')
            ->has('inquiries.data', 1)
            ->where('inquiries.data.0.counterpart_name', $property->owner->name)
            ->where('inquiries.data.0.can_close', true));
});

it('defaults the tab by role', function (): void {
    $this->actingAs(User::factory()->approved()->seller()->create())
        ->get(route('inquiries.index'))
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'received'));

    $this->actingAs(engagementBuyer())
        ->get(route('inquiries.index'))
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'sent'));
});

it('filters by status and rejects unknown statuses', function (): void {
    $property = engagementListing();
    engagementInquiry($property, engagementBuyer());
    engagementInquiry($property, engagementBuyer(), ['status' => InquiryStatus::Closed]);

    $this->actingAs($property->owner)
        ->get(route('inquiries.index', ['tab' => 'received', 'status' => 'closed']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', 'closed')
            ->has('inquiries.data', 1)
            ->where('inquiries.data.0.status', 'closed'));

    $this->actingAs($property->owner)
        ->get(route('inquiries.index', ['status' => 'nope']))
        ->assertSessionHasErrors('status');
});

it('paginates the inbox', function (): void {
    $property = engagementListing();
    Inquiry::factory()->count(12)->create(['property_id' => $property->id, 'seller_id' => $property->user_id]);

    $this->actingAs($property->owner)
        ->get(route('inquiries.index', ['tab' => 'received']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('inquiries.data', 10)
            ->where('inquiries.total', 12)
            ->where('inquiries.last_page', 2));
});

it('never puts phone numbers or emails in the page props', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();
    $buyer->forceFill(['phone' => '01322222222'])->save();
    engagementInquiry($property, $buyer);

    foreach ([[$property->owner, $buyer, 'received'], [$buyer, $property->owner, 'sent']] as [$viewer, $other, $tab]) {
        $content = $this->actingAs($viewer)
            ->get(route('inquiries.index', ['tab' => $tab]))
            ->assertOk()
            ->getContent();

        expect($content)->not->toContain($other->email)
            ->not->toContain((string) $other->phone)
            ->not->toContain('01711111111');
    }
});

it('marks listings that are no longer public as unavailable without a link', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();
    engagementInquiry($property, $buyer);
    $property->forceFill(['status' => 'rented'])->save();

    $this->actingAs($buyer)
        ->get(route('inquiries.index', ['tab' => 'sent']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('inquiries.data.0.property.available', false)
            ->where('inquiries.data.0.property.slug', null));
});

it('lets the owner move an inquiry through its statuses', function (): void {
    $property = engagementListing();
    $inquiry = engagementInquiry($property, engagementBuyer());

    $this->actingAs($property->owner)
        ->patch(route('inquiries.update', $inquiry), ['status' => 'contacted'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $inquiry->refresh();
    expect($inquiry->status)->toBe(InquiryStatus::Contacted)
        ->and($inquiry->contacted_at)->not->toBeNull();

    foreach (['interested', 'not_interested', 'completed', 'closed'] as $status) {
        $this->actingAs($property->owner)
            ->patchJson(route('inquiries.update', $inquiry), ['status' => $status])
            ->assertOk()
            ->assertJson(['status' => $status]);
    }
});

it('does not let the owner move an inquiry back to new', function (): void {
    $property = engagementListing();
    $inquiry = engagementInquiry($property, engagementBuyer(), ['status' => InquiryStatus::Contacted]);

    $this->actingAs($property->owner)
        ->patch(route('inquiries.update', $inquiry), ['status' => 'new'])
        ->assertForbidden();

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::Contacted);
});

it('lets the sender close their own open inquiry and nothing else', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();
    $inquiry = engagementInquiry($property, $buyer);

    $this->actingAs($buyer)
        ->patch(route('inquiries.update', $inquiry), ['status' => 'contacted'])
        ->assertForbidden();

    $this->actingAs($buyer)
        ->patch(route('inquiries.update', $inquiry), ['status' => 'closed'])
        ->assertRedirect();

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::Closed);

    $this->actingAs($buyer)
        ->patch(route('inquiries.update', $inquiry), ['status' => 'closed'])
        ->assertForbidden();
});

it('hides other peoples inquiries from reading and updating (IDOR)', function (): void {
    $inquiry = engagementInquiry(engagementListing(), engagementBuyer());
    $stranger = engagementBuyer();

    $this->actingAs($stranger)
        ->patch(route('inquiries.update', $inquiry), ['status' => 'closed'])
        ->assertNotFound();

    $this->actingAs(User::factory()->approved()->seller()->create())
        ->patch(route('inquiries.update', $inquiry), ['status' => 'contacted'])
        ->assertNotFound();

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::New);

    $this->actingAs($stranger)
        ->get(route('inquiries.index', ['tab' => 'received']))
        ->assertInertia(fn (Assert $page) => $page->has('inquiries.data', 0));
});

it('validates the new status', function (): void {
    $property = engagementListing();
    $inquiry = engagementInquiry($property, engagementBuyer());

    $this->actingAs($property->owner)
        ->patchJson(route('inquiries.update', $inquiry), ['status' => 'bogus'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

it('moves new inquiries to viewed when the seller opens the inbox', function (): void {
    $property = engagementListing();
    $inquiry = engagementInquiry($property, engagementBuyer());

    $this->actingAs($property->owner)
        ->get(route('inquiries.index', ['tab' => 'received']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('inquiries.data.0.status', 'viewed')
            ->whereNot('inquiries.data.0.viewed_at', null)
            ->where('counts.received_new', 0));

    $inquiry->refresh();
    expect($inquiry->status)->toBe(InquiryStatus::Viewed)
        ->and($inquiry->viewed_at)->not->toBeNull();
});

it('only marks the inquiries on the current page and keeps the rest new', function (): void {
    $property = engagementListing();
    Inquiry::factory()->count(12)->create(['property_id' => $property->id, 'seller_id' => $property->user_id]);

    $this->actingAs($property->owner)
        ->get(route('inquiries.index', ['tab' => 'received']))
        ->assertInertia(fn (Assert $page) => $page->where('counts.received_new', 2));

    expect(Inquiry::query()->where('status', 'viewed')->count())->toBe(10)
        ->and(Inquiry::query()->where('status', 'new')->count())->toBe(2);
});

it('does not touch later statuses or the sent tab when viewing', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();
    $contacted = engagementInquiry($property, $buyer, ['status' => InquiryStatus::Contacted]);
    $fresh = engagementInquiry($property, $buyer);

    $this->actingAs($buyer)->get(route('inquiries.index', ['tab' => 'sent']))
        ->assertInertia(fn (Assert $page) => $page->where('inquiries.data.0.status', 'new'));

    $this->actingAs($property->owner)->get(route('inquiries.index', ['tab' => 'received']));

    expect($contacted->fresh()->status)->toBe(InquiryStatus::Contacted)
        ->and($contacted->fresh()->viewed_at)->toBeNull()
        ->and($fresh->fresh()->status)->toBe(InquiryStatus::Viewed);
});

it('does not mark inquiries viewed on a prefetch request', function (): void {
    $property = engagementListing();
    $inquiry = engagementInquiry($property, engagementBuyer());

    $this->actingAs($property->owner)
        ->withHeaders(['Purpose' => 'prefetch'])
        ->get(route('inquiries.index', ['tab' => 'received']))
        ->assertOk();

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::New);
});

it('lets the sender see the viewed status and still close it', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();
    engagementInquiry($property, $buyer, ['status' => InquiryStatus::Viewed, 'viewed_at' => now()]);

    $this->actingAs($buyer)
        ->get(route('inquiries.index', ['tab' => 'sent']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('inquiries.data.0.status', 'viewed')
            ->where('inquiries.data.0.can_close', true));
});

it('lets the owner move a viewed inquiry forward but never back to new or viewed', function (): void {
    $property = engagementListing();
    $inquiry = engagementInquiry($property, engagementBuyer(), ['status' => InquiryStatus::Viewed]);

    foreach (['new', 'viewed'] as $status) {
        $this->actingAs($property->owner)
            ->patch(route('inquiries.update', $inquiry), ['status' => $status])
            ->assertForbidden();
    }

    $this->actingAs($property->owner)
        ->patch(route('inquiries.update', $inquiry), ['status' => 'contacted'])
        ->assertRedirect();

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::Contacted);
});

it('lets the owner set viewed from new but the policy forbids it afterwards', function (): void {
    $property = engagementListing();
    $inquiry = engagementInquiry($property, engagementBuyer());

    $this->actingAs($property->owner)
        ->patchJson(route('inquiries.update', $inquiry), ['status' => 'viewed'])
        ->assertOk();

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::Viewed);
});

it('treats viewed as an open status and labels it', function (): void {
    expect(InquiryStatus::Viewed->isOpen())->toBeTrue()
        ->and(InquiryStatus::Viewed->label())->toBe('Viewed')
        ->and(InquiryStatus::Closed->isOpen())->toBeFalse();
});
