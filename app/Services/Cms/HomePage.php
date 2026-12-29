<?php

namespace App\Services\Cms;

use App\Enums\HomeSectionKey;
use App\Models\HomeSection;
use App\Support\Locale;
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
 * @phpstan-type Content array{title: Text, subtitle: Text, button: Text|null, items: list<Item>}
 * @phpstan-type Slide array{image: string, alt: Text}
 * @phpstan-type SectionSettings array{slides: list<Slide>, interval: int, images: array<string, string>, image: string|null, limit: int|null, mode: string, property_ids: list<int>}
 * @phpstan-type Section array{key: HomeSectionKey, visible: bool, customised: bool, content: Content, settings: SectionSettings}
 */
final class HomePage
{
    public const CACHE_KEY = 'cms.home';

    public const LOCALES = ['bn', 'en'];

    /** Icons for the "why" list; the browser maps them to lucide icons. */
    public const ICONS = ['map', 'phone', 'shield', 'building', 'home', 'search', 'wallet', 'clock', 'heart', 'users', 'star', 'bell'];

    public const GROUPS = ['seeker', 'owner'];

    public const MODES = ['auto', 'manual'];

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
        $locale = Locale::current() === 'en' ? 'en' : 'bn';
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
                    'interval' => $settings['interval'],
                    'slides' => array_map(fn (array $slide): array => [
                        'image' => $this->images->urls($slide['image']),
                        'alt' => $slide['alt'][$locale],
                    ], $settings['slides']),
                ],
                HomeSectionKey::Categories => ['images' => array_map($this->images->urls(...), $settings['images'])],
                HomeSectionKey::Owner => ['image' => $this->images->urls($settings['image'])],
                default => [],
            };

            $presented[] = $data;
        }

        return $presented;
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
                    'title' => $this->text($item['title'] ?? null),
                    'body' => $this->text($item['body'] ?? null),
                    'icon' => $this->oneOf($item['icon'] ?? null, self::ICONS),
                    'group' => $this->oneOf($item['group'] ?? null, self::GROUPS),
                ];
            }
        }

        return [
            'title' => $this->text($saved['title'] ?? null, "home.sections.{$key->value}.title"),
            'subtitle' => $this->text($saved['subtitle'] ?? null, "home.sections.{$key->value}.subtitle"),
            'button' => $key->hasButton() ? $this->text($saved['button'] ?? null, "home.sections.{$key->value}.button") : null,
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
                $slides[] = ['image' => $slide['image'], 'alt' => $this->text($slide['alt'] ?? null)];
            }
        }

        if ($slides === [] && $key === HomeSectionKey::Hero) {
            foreach (self::DEFAULT_SLIDES as $name) {
                $slides[] = ['image' => "default/{$name}", 'alt' => $this->text(null, "home.slides.{$name}")];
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

        $image = is_string($saved['image'] ?? null) ? $saved['image'] : 'default/owner';
        $range = $key->limitRange();
        $limit = $saved['limit'] ?? 8;
        $interval = $saved['interval'] ?? 6;
        $ids = is_array($saved['property_ids'] ?? null) ? $saved['property_ids'] : [];

        return [
            'slides' => $slides,
            'interval' => is_numeric($interval) ? (int) $interval : 6,
            'images' => $images,
            'image' => $key === HomeSectionKey::Owner ? $image : null,
            'limit' => $range === null ? null : max($range[0], min($range[1], is_numeric($limit) ? (int) $limit : 8)),
            'mode' => $this->oneOf($saved['mode'] ?? null, self::MODES) ?? 'auto',
            'property_ids' => array_values(array_map(intval(...), array_filter($ids, is_numeric(...)))),
        ];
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
                'title' => $this->text(null, "{$path}.{$index}.title"),
                'body' => $this->text(null, "{$path}.{$index}.body"),
                'icon' => $this->oneOf($item['icon'] ?? null, self::ICONS),
                'group' => $this->oneOf($item['group'] ?? null, self::GROUPS),
            ];
        }

        return $items;
    }

    /**
     * A text in both languages: the saved one, else the built-in one, else the other language.
     *
     * @return Text
     */
    private function text(mixed $saved, ?string $default = null): array
    {
        $text = [];

        foreach (self::LOCALES as $locale) {
            $value = is_array($saved) && is_string($saved[$locale] ?? null) ? trim($saved[$locale]) : '';

            if ($value === '' && $default !== null) {
                $builtIn = trans($default, [], $locale);
                $value = is_string($builtIn) ? $builtIn : '';
            }

            $text[$locale] = $value;
        }

        return [
            'bn' => $text['bn'] !== '' ? $text['bn'] : $text['en'],
            'en' => $text['en'] !== '' ? $text['en'] : $text['bn'],
        ];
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
