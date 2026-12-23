<?php

use App\Models\Property;
use App\Models\User;
use App\Models\VisitRequest;

require_once __DIR__.'/../Engagement/Helpers.php';

/**
 * A date inside the booking window, in Bangladesh time.
 */
function visitDate(int $daysAhead = 3): string
{
    return now('Asia/Dhaka')->addDays($daysAhead)->toDateString();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function visitPayload(array $overrides = []): array
{
    return array_merge([
        'preferred_date' => visitDate(),
        'preferred_time' => '11:00',
        'message' => 'I would like to see the flat.',
    ], $overrides);
}

/**
 * A request on a fresh public listing: the seller owns the listing.
 *
 * @param  array<string, mixed>  $attributes
 * @return array{visit: VisitRequest, seller: User, buyer: User, property: Property}
 */
function visitScenario(string $state = 'pending', array $attributes = []): array
{
    $property = engagementListing();
    $buyer = engagementBuyer();
    $factory = VisitRequest::factory()->state(['property_id' => $property->id, 'buyer_id' => $buyer->id]);

    if ($state !== 'pending') {
        $factory = $factory->{$state}();
    }

    return [
        'visit' => $factory->create($attributes),
        'seller' => $property->owner,
        'buyer' => $buyer,
        'property' => $property,
    ];
}
