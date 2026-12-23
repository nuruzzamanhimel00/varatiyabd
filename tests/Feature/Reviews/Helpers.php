<?php

use App\Models\Inquiry;
use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\Settings;

/**
 * Switch the review module on (it ships off) with optional setting overrides.
 *
 * @param  array<string, mixed>  $overrides
 */
function reviewsOn(array $overrides = []): void
{
    app(Settings::class)->update('reviews', ['enabled' => true, ...$overrides]);
}

function reviewSeller(array $attributes = []): User
{
    return User::factory()->approved()->seller()->create(['name' => 'Rahim Uddin', ...$attributes]);
}

function reviewBuyer(array $attributes = []): User
{
    return User::factory()->approved()->buyer()->create(['name' => 'Karim Hossain Chowdhury', ...$attributes]);
}

/**
 * An inquiry the buyer sent to the seller, `$daysAgo` days ago.
 */
function reviewInquiry(User $buyer, User $seller, int $daysAgo = 1): Inquiry
{
    $property = Property::factory()->approved()->create(['user_id' => $seller->id]);

    return Inquiry::factory()->create([
        'property_id' => $property->id,
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'created_at' => now()->subDays($daysAgo),
    ]);
}

/**
 * A visit request in the given state ("accepted", "completed", "pending", ...).
 */
function reviewVisit(User $buyer, User $seller, string $state = 'accepted', int $daysAgo = 1): VisitRequest
{
    $property = Property::factory()->approved()->create(['user_id' => $seller->id]);
    $factory = VisitRequest::factory()->state([
        'property_id' => $property->id,
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'created_at' => now()->subDays($daysAgo),
    ]);

    $factory = match ($state) {
        'accepted' => $factory->accepted(),
        'completed' => $factory->completed(),
        'rejected' => $factory->rejected(),
        default => $factory,
    };

    return $factory->create(['created_at' => now()->subDays($daysAgo), 'responded_at' => $state === 'pending' ? null : now()->subDays($daysAgo), 'completed_at' => $state === 'completed' ? now()->subDays($daysAgo) : null]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function reviewPayload(array $overrides = []): array
{
    return [
        'rating' => 5,
        'title' => 'Honest and quick',
        'body' => 'The owner answered fast and the flat matched the photos exactly.',
        ...$overrides,
    ];
}

function reviewUrl(User $seller, string $prefix = ''): string
{
    return $prefix.'/sellers/'.$seller->id.'/reviews';
}

/**
 * A stored review from a fresh, real interaction.
 *
 * @param  array<string, mixed>  $attributes
 */
function storedReview(User $seller, string $state = 'approved', array $attributes = []): Review
{
    $buyer = reviewBuyer();
    $inquiry = reviewInquiry($buyer, $seller);

    return Review::factory()->{$state}()->create([
        'reviewer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'inquiry_id' => $inquiry->id,
        ...$attributes,
    ]);
}
