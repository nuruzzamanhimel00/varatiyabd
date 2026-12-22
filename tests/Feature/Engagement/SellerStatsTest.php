<?php

use App\Models\Favourite;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use App\Services\SellerStats;

it('counts totals and the last 30 days for one seller only', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $other = User::factory()->approved()->seller()->create();

    $first = Property::factory()->approved()->create(['user_id' => $seller->id]);
    $second = Property::factory()->approved()->create(['user_id' => $seller->id]);
    Property::factory()->pending()->create(['user_id' => $seller->id]);
    Property::factory()->draft()->create(['user_id' => $seller->id]);
    $foreign = Property::factory()->approved()->create(['user_id' => $other->id]);

    PropertyView::factory()->count(3)->create(['property_id' => $first->id, 'viewed_at' => now()->subDays(2)]);
    PropertyView::factory()->count(2)->create(['property_id' => $first->id, 'viewed_at' => now()->subDays(40)]);
    PropertyView::factory()->create(['property_id' => $second->id, 'viewed_at' => now()->subDay()]);
    PropertyView::factory()->count(9)->create(['property_id' => $foreign->id, 'viewed_at' => now()]);

    Inquiry::factory()->create(['property_id' => $first->id, 'seller_id' => $seller->id, 'created_at' => now()->subDays(3)]);
    Inquiry::factory()->create(['property_id' => $first->id, 'seller_id' => $seller->id, 'created_at' => now()->subDays(50)]);
    Inquiry::factory()->create(['property_id' => $foreign->id, 'seller_id' => $other->id]);

    Favourite::factory()->create(['property_id' => $second->id, 'created_at' => now()->subDays(5)]);
    Favourite::factory()->create(['property_id' => $second->id, 'created_at' => now()->subDays(45)]);
    Favourite::factory()->create(['property_id' => $foreign->id]);

    $stats = SellerStats::for($seller);

    expect($stats['totals'])->toBe([
        'views' => 6,
        'inquiries' => 2,
        'favourites' => 2,
        'active_listings' => 2,
        'pending_listings' => 1,
    ])->and($stats['last_30_days'])->toBe([
        'views' => 4,
        'inquiries' => 1,
        'favourites' => 1,
    ]);
});

it('ranks the top five listings by views', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $properties = Property::factory()->approved()->count(6)->create(['user_id' => $seller->id]);

    foreach ($properties as $index => $property) {
        if ($index > 0) {
            PropertyView::factory()->count($index)->create(['property_id' => $property->id, 'viewed_at' => now()]);
        }
    }
    PropertyView::factory()->count(2)->create(['property_id' => $properties[5]->id, 'viewed_at' => now()->subDays(60)]);
    Inquiry::factory()->create(['property_id' => $properties[5]->id, 'seller_id' => $seller->id]);
    Favourite::factory()->create(['property_id' => $properties[5]->id]);

    $top = SellerStats::for($seller)['top_properties'];

    expect($top)->toHaveCount(5)
        ->and($top[0])->toMatchArray([
            'id' => $properties[5]->id,
            'title' => $properties[5]->title,
            'views' => 7,
            'views_30d' => 5,
            'inquiries' => 1,
            'favourites' => 1,
        ])
        ->and(array_column($top, 'views'))->toBe([7, 4, 3, 2, 1]);
});

it('ignores deleted listings and returns zeros for a new seller', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $property = Property::factory()->approved()->create(['user_id' => $seller->id]);
    PropertyView::factory()->create(['property_id' => $property->id]);
    $property->delete();

    expect(SellerStats::for($seller))->toBe([
        'totals' => ['views' => 0, 'inquiries' => 0, 'favourites' => 0, 'active_listings' => 0, 'pending_listings' => 0],
        'last_30_days' => ['views' => 0, 'inquiries' => 0, 'favourites' => 0],
        'top_properties' => [],
    ]);
});
