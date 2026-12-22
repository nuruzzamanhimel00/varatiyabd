<?php

use App\Models\Property;
use App\Models\User;

/**
 * A publicly visible listing with known contact details.
 *
 * @param  array<string, mixed>  $attributes
 */
function engagementListing(array $attributes = [], ?User $owner = null): Property
{
    $owner ??= User::factory()->approved()->seller()->create([
        'name' => 'Rahim Uddin',
        'phone' => '018'.fake()->unique()->numerify('########'),
    ]);

    return Property::factory()->approved()->create(array_merge([
        'user_id' => $owner->id,
        'contact_phone' => '01711111111',
        'whatsapp_number' => null,
        'show_phone' => true,
    ], $attributes));
}

function engagementBuyer(): User
{
    return User::factory()->approved()->buyer()->create(['name' => 'Karim Hossain']);
}
