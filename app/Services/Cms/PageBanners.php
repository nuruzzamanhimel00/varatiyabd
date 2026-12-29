<?php

namespace App\Services\Cms;

use App\Enums\PageBannerKey;
use App\Models\PageBanner;
use App\Support\BilingualText;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Banners of the public pages: built-in text (`lang/{bn,en}/banners.php`) and a drawing, with the
 * saved {@see PageBanner} rows on top. The current page's banner is a shared Inertia prop.
 *
 * @phpstan-type Text array{bn: string, en: string}
 * @phpstan-type Banner array{key: PageBannerKey, visible: bool, customised: bool, title: Text|null, subtitle: Text|null, art: string, image: string|null}
 */
final class PageBanners
{
    public const CACHE_KEY = 'cms.banners';

    /** The drawings; the browser draws them (`resources/js/components/art/scenes.tsx`). */
    public const ART = ['street', 'home', 'path', 'shield', 'talk', 'letter', 'door'];

    public function __construct(private readonly HomeImages $images) {}

    /**
     * @return list<Banner>
     */
    public function all(): array
    {
        return array_map($this->find(...), PageBannerKey::cases());
    }

    /**
     * @return Banner
     */
    public function find(PageBannerKey $key): array
    {
        $row = $this->rows()[$key->value] ?? null;
        $art = $row['art'] ?? null;

        return [
            'key' => $key,
            'visible' => $row['is_visible'] ?? true,
            'customised' => $row !== null && array_filter([$row['title'], $row['subtitle'], $row['art'], $row['image']]) !== [],
            'title' => $key->hasText() ? BilingualText::merge($row['title'] ?? null, "banners.pages.{$key->value}.title") : null,
            'subtitle' => $key->hasText() ? BilingualText::merge($row['subtitle'] ?? null, "banners.pages.{$key->value}.subtitle") : null,
            'art' => in_array($art, self::ART, true) ? $art : $key->defaultArt(),
            'image' => $row['image'] ?? null,
        ];
    }

    /**
     * The banner in the current language, ready for the page.
     *
     * @return array{key: string, visible: bool, title: string|null, subtitle: string|null, art: string, image: array{src: string, srcset: string}|null}
     */
    public function present(PageBannerKey $key): array
    {
        $banner = $this->find($key);
        $locale = BilingualText::locale();

        return [
            'key' => $key->value,
            'visible' => $banner['visible'],
            'title' => $banner['title'][$locale] ?? null,
            'subtitle' => $banner['subtitle'][$locale] ?? null,
            'art' => $banner['art'],
            'image' => $this->images->urls($banner['image']),
        ];
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, array{is_visible: bool, title: array<string, mixed>|null, subtitle: array<string, mixed>|null, art: string|null, image: string|null}>
     */
    private function rows(): array
    {
        try {
            /** @var array<string, array{is_visible: bool, title: array<string, mixed>|null, subtitle: array<string, mixed>|null, art: string|null, image: string|null}> */
            return Cache::rememberForever(self::CACHE_KEY, static function (): array {
                $rows = [];

                foreach (PageBanner::query()->get() as $banner) {
                    $rows[$banner->key->value] = [
                        'is_visible' => $banner->is_visible,
                        'title' => $banner->title,
                        'subtitle' => $banner->subtitle,
                        'art' => $banner->art,
                        'image' => $banner->image,
                    ];
                }

                return $rows;
            });
        } catch (Throwable $exception) {
            Log::warning('Page banners could not be read, showing the built-in ones', ['error' => $exception->getMessage()]);

            return [];
        }
    }
}
