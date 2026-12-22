<?php

use App\Models\Property;
use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;

/**
 * A publicly visible listing (approved, owner approved, 30 days left) with a cover image.
 *
 * @param  array<string, mixed>  $attributes
 */
function publicListing(array $attributes = [], int $images = 1): Property
{
    return Property::factory()->approved()->withImages($images)->create($attributes);
}

/**
 * Ids of the listings in an Inertia list prop (default: `properties.data`).
 *
 * @param  TestResponse<Response>  $response
 * @return list<int>
 */
function listedIds(TestResponse $response, string $key = 'properties.data'): array
{
    return array_values(array_map(fn (array $row): int => $row['id'], $response->inertiaProps($key)));
}
