<?php

namespace App\Services\Cms;

use App\Enums\HomeSectionKey;
use App\Services\Search\DiscoveryStats;
use App\Services\Search\FilterOptions;

/**
 * Live numbers of the sections that need them, on the home page and on the other public pages an
 * admin put a section on. A section without anything to count is left out.
 *
 * @phpstan-import-type Section from HomePage
 * @phpstan-import-type SectionSettings from HomePage
 *
 * @phpstan-type Counters list<array{source: string, label: string, count: int}>
 * @phpstan-type Budget array{stops: list<int>, start: int, categories: list<array{slug: string, name: string, counts: list<int>}>}
 */
final class SectionFigures
{
    public function __construct(
        private readonly HomePage $page,
        private readonly DiscoveryStats $stats,
        private readonly FilterOptions $options,
    ) {}

    /**
     * @param  array<string, Section>  $sections  By key.
     * @return array{sections: array<string, Section>, counters: Counters, budget: Budget|null}
     */
    public function fill(array $sections): array
    {
        $stats = $sections[HomeSectionKey::Stats->value] ?? null;
        $budget = $sections[HomeSectionKey::Budget->value] ?? null;

        $filled = [
            'counters' => $stats === null ? [] : $this->page->counters($stats['settings'], $this->stats->communityCounts()),
            'budget' => $budget === null ? null : $this->budget($budget['settings']),
        ];

        if ($filled['counters'] === []) {
            unset($sections[HomeSectionKey::Stats->value]);
        }

        if ($filled['budget'] === null) {
            unset($sections[HomeSectionKey::Budget->value]);
        }

        return ['sections' => $sections, ...$filled];
    }

    /**
     * The sections an admin put on another page ({@see HomePage::PLACES}), or null when there are
     * none. Hiding a section on the home page does not touch the other pages.
     *
     * @return array{sections: list<array<string, mixed>>, counters: Counters, budget: Budget|null}|null
     */
    public function forPlace(string $place): ?array
    {
        if (! in_array($place, HomePage::PLACES, true)) {
            return null;
        }

        $sections = [];

        foreach ($this->page->sections() as $section) {
            if (in_array($place, $section['settings']['places'] ?? [], true)) {
                $sections[$section['key']->value] = [...$section, 'visible' => true];
            }
        }

        $filled = $this->fill($sections);

        if ($filled['sections'] === []) {
            return null;
        }

        return [...$filled, 'sections' => $this->page->present(array_values($filled['sections']))];
    }

    /**
     * Listings per category within each budget; null when nothing is within the highest one.
     *
     * @param  SectionSettings  $settings
     * @return Budget|null
     */
    private function budget(array $settings): ?array
    {
        $stops = array_values(array_filter(HomePage::BUDGETS, static fn (int $rent): bool => $rent <= $settings['ceiling']));
        $counts = $this->stats->countsUpTo($stops);
        $categories = [];

        foreach ($this->options->lists()['categories'] as $category) {
            $perStop = $counts[$category['id']] ?? [];

            if ($perStop !== [] && max($perStop) > 0) {
                $categories[] = ['slug' => $category['slug'], 'name' => $category['name'], 'counts' => $perStop];
            }
        }

        if ($categories === []) {
            return null;
        }

        return ['stops' => $stops, 'start' => (int) array_search($settings['start'], $stops, true), 'categories' => $categories];
    }
}
