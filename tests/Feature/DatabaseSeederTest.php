<?php

use App\Models\District;
use App\Models\PropertyCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('seeds reference data only, idempotently, with no users', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(District::query()->count())->toBe(64)
        ->and(PropertyCategory::query()->count())->toBeGreaterThan(0)
        ->and(User::query()->count())->toBe(0);
});
