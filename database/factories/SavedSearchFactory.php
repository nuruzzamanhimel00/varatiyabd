<?php

namespace Database\Factories;

use App\Models\SavedSearch;
use App\Models\User;
use App\Services\SavedSearches\CriteriaNormalizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedSearch>
 */
class SavedSearchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $criteria = ['bedrooms' => fake()->numberBetween(1, 4), 'max_rent' => fake()->numberBetween(10, 40) * 1000];

        return [
            'user_id' => User::factory()->approved()->buyer(),
            'name' => 'Saved search '.fake()->unique()->numberBetween(1, 100000),
            'source' => SavedSearch::SOURCE_LIST,
            'criteria' => $criteria,
            'criteria_hash' => CriteriaNormalizer::hash($criteria),
            'notify' => true,
            'last_checked_at' => null,
            'last_notified_at' => null,
        ];
    }

    /**
     * Replace the criteria (keeps the hash in step).
     *
     * @param  array<string, string|int|float>  $criteria
     */
    public function withCriteria(array $criteria): static
    {
        return $this->state(fn (): array => [
            'criteria' => $criteria,
            'criteria_hash' => CriteriaNormalizer::hash($criteria),
        ]);
    }
}
