<?php

namespace App\Services\Cms;

use App\Enums\HomeSectionKey;
use App\Models\HomeSection;
use App\Support\BilingualText;
use App\Support\YouTube;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The home page as an admin arranged it: built-in text (`lang/{bn,en}/home.php`) and pictures,
 * with the saved {@see HomeSection} rows on top, field by field. The page is therefore never empty,
 * also before the table exists. Listings, categories, areas and counts are not stored here.
 *
 * @phpstan-type Text array{bn: string, en: string}
 * @phpstan-type Item array{title: Text, body: Text, icon: string|null, group: string|null}
 * @phpstan-type Content array{title: Text, subtitle: Text, button: Text|null, sign: Text|null, items: list<Item>}
 * @phpstan-type Slide array{image: string, alt: Text}
 * @phpstan-type Counter array{source: string, label: Text, visible: bool}
 * @phpstan-type SectionSettings array{style: string, counters: list<Counter>, minimum: int, slides: list<Slide>, interval: int, images: array<string, string>, image: string|null, video: string|null, limit: int|null, mode: string, property_ids: list<int>, places: list<string>|null, start: int, ceiling: int}
 * @phpstan-type Section array{key: HomeSectionKey, visible: bool, customised: bool, content: Content, settings: SectionSettings}
 */
final class HomePage
{
    public const CACHE_KEY = 'cms.home';

    /** Icons for the "why" list; the browser maps them to lucide icons. */
    public const ICONS = ['map', 'phone', 'shield', 'building', 'home', 'search', 'wallet', 'clock', 'heart', 'users', 'star', 'bell'];

    /** Things in the drawn room of the viewing checklist; each can carry one tip. */
    public const SPOTS = ['lock', 'power', 'window', 'wall', 'water', 'stove', 'papers'];

    /** Other public pages that can carry a section: four information pages and the listing page. */
    public const PLACES = ['about', 'how-it-works', 'safety', 'help', 'listing'];

    /** Monthly rents the budget slider stops at. */
    public const BUDGETS = [3000, 5000, 8000, 10000, 12000, 15000, 20000, 25000, 30000, 40000, 50000, 75000, 100000, 150000, 200000];

    /** The slider needs a few stops below its highest one. */
    public const MIN_CEILING = 15000;

    public const GROUPS = ['seeker', 'owner'];

    public const MODES = ['auto', 'manual'];

    /** The hero: the drawn neighbourhood or the photo slider. */
    public const STYLES = ['scene', 'photos'];

    /** Live totals the numbers section can show (`DiscoveryStats::communityCounts()`). */
    public const COUNTERS = ['listings', 'owners', 'renters', 'areas', 'verified', 'rented'];

    /** Fewer numbers than this look empty, so the section is left out. */
    public const MIN_COUNTERS = 3;

    public const MINIMUM = [1, 1000];

    public const INTERVAL = [4, 15];

    public const MAX_SLIDES = 5;

    private const DEFAULT_SLIDES = ['hero-dhaka', 'hero-block', 'hero-living'];

    private const DEFAULT_CATEGORY_IMAGES = ['residential', 'commercial', 'office', 'industrial'];

    public function __construct(private readonly HomeImages $images) {}

    /**
     * Every section in page order, in both languages.
     *
     * @return list<Section>
     */
    public function sections(): array
    {
        $rows = $this->rows();
        $sections = [];
        $order = [];

        foreach (HomeSectionKey::cases() as $index => $key) {
            $row = $rows[$key->value] ?? null;
            $order[] = $key === HomeSectionKey::Hero ? -1 : ($row['sort_order'] ?? $index);
            $sections[] = $this->section($key, $row);
        }

        // Equal positions keep the default order.
        array_multisort($order, SORT_ASC, array_keys($sections), SORT_ASC, $sections);

        return $sections;
    }

    /**
     * @return Section
     */
    public function find(HomeSectionKey $key): array
    {
        return $this->section($key, $this->rows()[$key->value] ?? null);
    }

    /**
     * The visible sections in the current language, ready for the page.
     *
     * @param  list<Section>  $sections
     * @return list<array<string, mixed>>
     */
    public function present(array $sections): array
    {
        $locale = BilingualText::locale();
        $presented = [];

        foreach ($sections as $section) {
            if (! $section['visible']) {
                continue;
            }

            $content = $section['content'];
            $settings = $section['settings'];

            $data = [
                'key' => $section['key']->value,
                'title' => $content['title'][$locale],
                'subtitle' => $content['subtitle'][$locale],
            ];

            if ($content['button'] !== null) {
                $data['button'] = $content['button'][$locale];
            }

            if ($content['sign'] !== null) {
                $data['sign'] = $content['sign'][$locale];
            }

            if ($section['key']->itemRange() !== null) {
                $data['items'] = array_map(static fn (array $item): array => [
                    'title' => $item['title'][$locale],
                    'body' => $item['body'][$locale],
                    'icon' => $item['icon'],
                    'group' => $item['group'],
                ], $content['items']);
            }

            $data += match ($section['key']) {
                HomeSectionKey::Hero => [
                    'style' => $settings['style'],
                    'interval' => $settings['interval'],
                    'slides' => array_map(fn (array $slide): array => [
                        'image' => $this->images->urls($slide['image']),
                        'alt' => $slide['alt'][$locale],
                    ], $settings['slides']),
                ],
                HomeSectionKey::Categories => ['images' => array_map($this->images->urls(...), $settings['images'])],
                HomeSectionKey::Story => ['image' => $this->images->urls($settings['image']), 'video' => $settings['video']],
                HomeSectionKey::Owner => ['image' => $this->images->urls($settings['image'])],
                default => [],
            };

            $presented[] = $data;
        }

        return $presented;
    }

    /**
     * The numbers to show, in the admin's order and the current language. One that is hidden, zero
     * or below the minimum is left out, and with fewer than {@see self::MIN_COUNTERS} there are none.
     *
     * @param  SectionSettings  $settings
     * @param  array<string, int>  $totals
     * @return list<array{source: string, label: string, count: int}>
     */
    public function counters(array $settings, array $totals): array
    {
        $locale = BilingualText::locale();
        $counters = [];

        foreach ($settings['counters'] as $counter) {
            $count = $totals[$counter['source']] ?? 0;

            if ($counter['visible'] && $count >= $settings['minimum']) {
                $counters[] = ['source' => $counter['source'], 'label' => $counter['label'][$locale], 'count' => $count];
            }
        }

        return count($counters) >= self::MIN_COUNTERS ? $counters : [];
    }

    /**
     * Names of all pictures a section uses.
     *
     * @param  SectionSettings  $settings
     * @return list<string>
     */
    public static function imageNames(array $settings): array
    {
        return array_values(array_unique(array_filter([
            ...array_column($settings['slides'], 'image'),
            ...array_values($settings['images']),
            $settings['image'],
        ])));
    }

    /**
     * What an item of the section can be marked with; empty when its items have no icon.
     *
     * @return list<string>
     */
    public static function icons(HomeSectionKey $key): array
    {
        return match ($key) {
            HomeSectionKey::Why => self::ICONS,
            HomeSectionKey::Visit => self::SPOTS,
            default => [],
        };
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array{is_visible: bool, sort_order: int, content: array<string, mixed>|null, settings: array<string, mixed>|null}|null  $row
     * @return Section
     */
    private function section(HomeSectionKey $key, ?array $row): array
    {
        return [
            'key' => $key,
            'visible' => $key === HomeSectionKey::Hero || ($row['is_visible'] ?? true),
            'customised' => ($row['content'] ?? null) !== null || ($row['settings'] ?? null) !== null,
            'content' => $this->content($key, $row['content'] ?? null),
            'settings' => $this->settings($key, $row['settings'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $saved
     * @return Content
     */
    private function content(HomeSectionKey $key, ?array $saved): array
    {
        $items = [];

        foreach (is_array($saved['items'] ?? null) ? $saved['items'] : [] as $item) {
            if (is_array($item)) {
                $items[] = [
                    'title' => BilingualText::merge($item['title'] ?? null),
                    'body' => BilingualText::merge($item['body'] ?? null),
                    'icon' => $this->oneOf($item['icon'] ?? null, self::icons($key)),
                    'group' => $this->oneOf($item['group'] ?? null, self::GROUPS),
                ];
            }
        }

        return [
            'title' => BilingualText::merge($saved['title'] ?? null, "home.sections.{$key->value}.title"),
            'subtitle' => BilingualText::merge($saved['subtitle'] ?? null, "home.sections.{$key->value}.subtitle"),
            'button' => $key->hasButton() ? BilingualText::merge($saved['button'] ?? null, "home.sections.{$key->value}.button") : null,
            'sign' => $key->hasSign() ? BilingualText::merge($saved['sign'] ?? null, "home.sections.{$key->value}.sign") : null,
            'items' => $items === [] && $key->itemRange() !== null ? $this->defaultItems($key) : $items,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $saved
     * @return SectionSettings
     */
    private function settings(HomeSectionKey $key, ?array $saved): array
    {
        $slides = [];

        foreach (is_array($saved['slides'] ?? null) ? $saved['slides'] : [] as $slide) {
            if (is_array($slide) && is_string($slide['image'] ?? null)) {
                $slides[] = ['image' => $slide['image'], 'alt' => BilingualText::merge($slide['alt'] ?? null)];
            }
        }

        if ($slides === [] && $key === HomeSectionKey::Hero) {
            foreach (self::DEFAULT_SLIDES as $name) {
                $slides[] = ['image' => "default/{$name}", 'alt' => BilingualText::merge(null, "home.slides.{$name}")];
            }
        }

        $images = [];

        if ($key === HomeSectionKey::Categories) {
            foreach (self::DEFAULT_CATEGORY_IMAGES as $slug) {
                $images[$slug] = "default/category-{$slug}";
            }

            foreach (is_array($saved['images'] ?? null) ? $saved['images'] : [] as $slug => $image) {
                if (is_string($image)) {
                    $images[(string) $slug] = $image;
                }
            }
        }

        $image = match ($key) {
            HomeSectionKey::Owner, HomeSectionKey::Story => is_string($saved['image'] ?? null) ? $saved['image'] : "default/{$key->value}",
            default => null,
        };
        $video = $saved['video'] ?? null;
        $range = $key->limitRange();
        $limit = $saved['limit'] ?? 8;
        $interval = $saved['interval'] ?? 6;
        $ids = is_array($saved['property_ids'] ?? null) ? $saved['property_ids'] : [];

        $minimum = $saved['minimum'] ?? self::MINIMUM[0];
        $places = $key->defaultPlaces();

        if ($places !== null && is_array($saved['places'] ?? null)) {
            $places = array_values(array_intersect(self::PLACES, $saved['places']));
        }

        $ceiling = $this->budget($saved['ceiling'] ?? null, 100000);

        return [
            'style' => $this->oneOf($saved['style'] ?? null, self::STYLES) ?? self::STYLES[0],
            'counters' => $key === HomeSectionKey::Stats ? $this->savedCounters($saved['counters'] ?? null) : [],
            'minimum' => max(self::MINIMUM[0], min(self::MINIMUM[1], is_numeric($minimum) ? (int) $minimum : self::MINIMUM[0])),
            'slides' => $slides,
            'interval' => is_numeric($interval) ? (int) $interval : 6,
            'images' => $images,
            'image' => $image,
            'video' => $key === HomeSectionKey::Story && YouTube::isId($video) ? $video : null,
            'limit' => $range === null ? null : max($range[0], min($range[1], is_numeric($limit) ? (int) $limit : 8)),
            'mode' => $this->oneOf($saved['mode'] ?? null, self::MODES) ?? 'auto',
            'property_ids' => array_values(array_map(intval(...), array_filter($ids, is_numeric(...)))),
            'places' => $places,
            'start' => min($ceiling, $this->budget($saved['start'] ?? null, 20000)),
            'ceiling' => $ceiling,
        ];
    }

    private function budget(mixed $value, int $default): int
    {
        return is_numeric($value) && in_array((int) $value, self::BUDGETS, true) ? (int) $value : $default;
    }

    /**
     * Every counter once: the saved ones in their order, then any the admin has not seen yet.
     *
     * @return list<Counter>
     */
    private function savedCounters(mixed $saved): array
    {
        $rows = [];

        foreach (is_array($saved) ? $saved : [] as $counter) {
            $source = is_array($counter) ? $this->oneOf($counter['source'] ?? null, self::COUNTERS) : null;

            if ($source !== null) {
                $rows[$source] = $counter;
            }
        }

        return array_map(static fn (string $source): array => [
            'source' => $source,
            'label' => BilingualText::merge($rows[$source]['label'] ?? null, "home.counters.{$source}"),
            'visible' => (bool) ($rows[$source]['visible'] ?? true),
        ], array_values(array_unique([...array_keys($rows), ...self::COUNTERS])));
    }

    /**
     * @return list<Item>
     */
    private function defaultItems(HomeSectionKey $key): array
    {
        $path = "home.sections.{$key->value}.items";
        $bangla = trans($path, [], 'bn');
        $items = [];

        foreach (is_array($bangla) ? $bangla : [] as $index => $item) {
            $items[] = [
                'title' => BilingualText::merge(null, "{$path}.{$index}.title"),
                'body' => BilingualText::merge(null, "{$path}.{$index}.body"),
                'icon' => $this->oneOf($item['icon'] ?? null, self::icons($key)),
                'group' => $this->oneOf($item['group'] ?? null, self::GROUPS),
            ];
        }

        return $items;
    }

    /**
     * @param  list<string>  $allowed
     */
    private function oneOf(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    /**
     * @return array<string, array{is_visible: bool, sort_order: int, content: array<string, mixed>|null, settings: array<string, mixed>|null}>
     */
    private function rows(): array
    {
        try {
            /** @var array<string, array{is_visible: bool, sort_order: int, content: array<string, mixed>|null, settings: array<string, mixed>|null}> */
            return Cache::rememberForever(self::CACHE_KEY, static function (): array {
                $rows = [];

                foreach (HomeSection::query()->get() as $section) {
                    $rows[$section->key->value] = [
                        'is_visible' => $section->is_visible,
                        'sort_order' => $section->sort_order,
                        'content' => $section->content,
                        'settings' => $section->settings,
                    ];
                }

                return $rows;
            });
        } catch (Throwable $exception) {
            Log::warning('Home page changes could not be read, showing the built-in page', ['error' => $exception->getMessage()]);

            return [];
        }
    }
}
