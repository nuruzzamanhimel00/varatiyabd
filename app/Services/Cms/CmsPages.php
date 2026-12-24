<?php

namespace App\Services\Cms;

use App\Enums\CmsPageKind;
use App\Enums\CmsPageStatus;
use App\Models\CmsPage;
use App\Services\Seo\StaticPages;
use App\Support\Locale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Resolves what the public sees for an information page.
 *
 * A built-in slug (terms, privacy, ...) is served from `lang/{bn,en}/pages.php`
 * unless a live `static` {@see CmsPage} row overrides a locale's field; a blank
 * field, a draft or a page scheduled for later falls back to the lang file, so
 * nothing ever renders empty. Custom pages fall back from the current language
 * to Bangla.
 *
 * @phpstan-import-type CmsContent from CmsPage
 *
 * @phpstan-type PageContent array{title: string, seo_title: string, lead: string, description: string, sections: list<array{heading: string, paragraphs: list<string>, items: list<string>, steps: list<string>}>, faqs: list<array{question: string, answer: string}>, draft: bool, image: string|null}
 */
final class CmsPages
{
    public const FOOTER_CACHE_KEY = 'cms.footer';

    /**
     * Words a custom slug may not use: they would be confusable with an
     * application URL even though custom pages live under /p/.
     *
     * @var list<string>
     */
    private const RESERVED_SLUGS = [
        'admin', 'api', 'en', 'bn', 'login', 'logout', 'register', 'dashboard', 'profile', 'settings',
        'properties', 'my-properties', 'map-search', 'map', 'sitemap', 'robots', 'search', 'p', 'storage', 'up',
    ];

    /**
     * Built-in pages whose text can be overridden (slug => route name). The
     * contact page is a form owned by the support module, so it is left out.
     *
     * @return array<string, string>
     */
    public static function overridable(): array
    {
        return array_diff_key(StaticPages::all(), ['contact' => true]);
    }

    public static function isOverridable(string $slug): bool
    {
        return array_key_exists($slug, self::overridable());
    }

    /**
     * Slugs a custom page may not take.
     *
     * @return list<string>
     */
    public static function reservedSlugs(): array
    {
        return [...array_keys(StaticPages::all()), ...self::RESERVED_SLUGS];
    }

    /**
     * The live row that overrides a built-in page, if any.
     */
    public function liveOverride(string $slug): ?CmsPage
    {
        if (! self::isOverridable($slug)) {
            return null;
        }

        try {
            return CmsPage::query()->live()->where('kind', CmsPageKind::Builtin->value)->where('slug', $slug)->first();
        } catch (Throwable $exception) {
            Log::warning('CMS override lookup failed, serving the default text', ['error' => $exception->getMessage()]);

            return null;
        }
    }

    /**
     * A live custom page by slug, or null (draft, scheduled and missing pages are the same to the public).
     */
    public function liveCustom(string $slug): ?CmsPage
    {
        return CmsPage::query()->live()->where('kind', CmsPageKind::Custom->value)->where('slug', $slug)->first();
    }

    /**
     * Text of a built-in page in the current locale, with the override applied field by field.
     *
     * @return PageContent
     */
    public function staticContent(string $slug, ?CmsPage $override = null): array
    {
        $locale = Locale::current();
        $default = $this->langDefaults($slug, $locale);

        $title = $this->text($override?->{'title_'.$locale}) ?? $default['title'];
        $content = $override === null ? null : self::normaliseContent($override->{'content_'.$locale});
        $hasContent = $content !== null && ! self::isEmptyContent($content);
        $content = $hasContent ? $content : $default['content'];

        return [
            'title' => $title,
            'seo_title' => $this->text($override?->{'seo_title_'.$locale}) ?? $title,
            'lead' => $this->text($override?->{'lead_'.$locale}) ?? $default['lead'],
            'description' => $this->text($override?->{'seo_description_'.$locale}) ?? $default['description'],
            'sections' => $content['sections'],
            'faqs' => $content['faqs'],
            'draft' => $override === null ? in_array($slug, StaticPages::legalDrafts(), true) : $override->is_legal_draft,
            'image' => $override === null ? null : $this->imageUrl($override),
        ];
    }

    /**
     * Text of a custom page (or any row, for the admin preview) in the current
     * locale; blank fields fall back to Bangla.
     *
     * @return PageContent
     */
    public function customContent(CmsPage $page): array
    {
        $locale = Locale::current();
        $fallback = Locale::default();

        $title = $this->text($page->{'title_'.$locale}) ?? $this->text($page->{'title_'.$fallback}) ?? $page->slug;
        $lead = $this->text($page->{'lead_'.$locale}) ?? $this->text($page->{'lead_'.$fallback}) ?? '';
        $content = self::normaliseContent($page->{'content_'.$locale});

        if (self::isEmptyContent($content)) {
            $content = self::normaliseContent($page->{'content_'.$fallback});
        }

        return [
            'title' => $title,
            'seo_title' => $this->text($page->{'seo_title_'.$locale}) ?? $this->text($page->{'seo_title_'.$fallback}) ?? $title,
            'lead' => $lead,
            'description' => $this->text($page->{'seo_description_'.$locale})
                ?? $this->text($page->{'seo_description_'.$fallback})
                ?? Str::limit($lead, 160, ''),
            'sections' => $content['sections'],
            'faqs' => $content['faqs'],
            'draft' => $page->is_legal_draft,
            'image' => $this->imageUrl($page),
        ];
    }

    /**
     * Custom pages that are in the footer and live right now, in the current locale.
     *
     * @return list<array{slug: string, title: string, url: string}>
     */
    public function footerLinks(): array
    {
        $locale = Locale::current();
        $fallback = Locale::default();
        $now = Carbon::now()->getTimestamp();
        $links = [];

        foreach ($this->footerRows() as $row) {
            if ($row['published_at'] !== null && $row['published_at'] > $now) {
                continue;
            }

            $title = $this->text($row['title_'.$locale] ?? null) ?? $this->text($row['title_'.$fallback] ?? null) ?? $row['slug'];

            $links[] = [
                'slug' => $row['slug'],
                'title' => $title,
                'url' => Locale::route('pages.custom.show', ['slug' => $row['slug']], false),
            ];
        }

        return $links;
    }

    /**
     * Live custom pages for the sitemap.
     *
     * @return list<array{slug: string, updated_at: Carbon}>
     */
    public function sitemapPages(): array
    {
        $pages = [];

        foreach (CmsPage::query()->live()->where('kind', CmsPageKind::Custom->value)->orderBy('id')->get(['slug', 'updated_at']) as $page) {
            $pages[] = ['slug' => $page->slug, 'updated_at' => Carbon::instance($page->updated_at ?? now())];
        }

        return $pages;
    }

    /**
     * The lang-file text of a built-in page in a locale (what shows without an override).
     *
     * @return array{title: string, lead: string, description: string, content: CmsContent}
     */
    public function langDefaults(string $slug, string $locale): array
    {
        /** @var array<string, mixed> $text */
        $text = trans("pages.{$slug}", [], $locale);

        return [
            'title' => (string) ($text['title'] ?? $slug),
            'lead' => (string) ($text['lead'] ?? ''),
            'description' => (string) ($text['description'] ?? ''),
            'content' => self::normaliseContent(['sections' => $text['sections'] ?? [], 'faqs' => $text['faqs'] ?? []]),
        ];
    }

    public function imageUrl(CmsPage $page): ?string
    {
        if ($page->og_image_path === null) {
            return null;
        }

        return Storage::disk(config('varatiya.uploads.disk'))->url($page->og_image_path);
    }

    /**
     * Force any stored or submitted content into the one shape the page
     * renders: trimmed plain strings, no empty entries, nothing else.
     *
     * @return CmsContent
     */
    public static function normaliseContent(mixed $content): array
    {
        $content = is_array($content) ? $content : [];
        $sections = [];
        $faqs = [];

        foreach (is_array($content['sections'] ?? null) ? $content['sections'] : [] as $section) {
            if (! is_array($section)) {
                continue;
            }

            $normalised = [
                'heading' => self::clean($section['heading'] ?? ''),
                'paragraphs' => self::cleanList($section['paragraphs'] ?? []),
                'items' => self::cleanList($section['items'] ?? []),
                'steps' => self::cleanList($section['steps'] ?? []),
            ];

            if ($normalised['heading'] !== '' || $normalised['paragraphs'] !== [] || $normalised['items'] !== [] || $normalised['steps'] !== []) {
                $sections[] = $normalised;
            }
        }

        foreach (is_array($content['faqs'] ?? null) ? $content['faqs'] : [] as $faq) {
            if (! is_array($faq)) {
                continue;
            }

            $question = self::clean($faq['question'] ?? '');
            $answer = self::clean($faq['answer'] ?? '');

            if ($question !== '' && $answer !== '') {
                $faqs[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return ['sections' => $sections, 'faqs' => $faqs];
    }

    /**
     * @param  CmsContent  $content
     */
    public static function isEmptyContent(array $content): bool
    {
        return $content['sections'] === [] && $content['faqs'] === [];
    }

    /**
     * Drop the cached footer links (called by the model observer).
     */
    public static function forget(): void
    {
        try {
            Cache::forget(self::FOOTER_CACHE_KEY);
        } catch (Throwable $exception) {
            Log::warning('CMS footer cache could not be cleared', ['error' => $exception->getMessage()]);
        }
    }

    /**
     * Published footer rows (the scheduled time is checked on read, so a
     * scheduled page appears on time without a cache flush).
     *
     * @return list<array{slug: string, title_bn: string|null, title_en: string|null, published_at: int|null}>
     */
    private function footerRows(): array
    {
        try {
            /** @var list<array{slug: string, title_bn: string|null, title_en: string|null, published_at: int|null}> */
            return Cache::rememberForever(self::FOOTER_CACHE_KEY, fn (): array => CmsPage::query()
                ->where('kind', CmsPageKind::Custom->value)
                ->where('status', CmsPageStatus::Published->value)
                ->where('show_in_footer', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['slug', 'title_bn', 'title_en', 'published_at'])
                ->map(fn (CmsPage $page): array => [
                    'slug' => $page->slug,
                    'title_bn' => $page->title_bn,
                    'title_en' => $page->title_en,
                    'published_at' => $page->published_at?->getTimestamp(),
                ])
                ->all());
        } catch (Throwable $exception) {
            Log::warning('CMS footer links unavailable', ['error' => $exception->getMessage()]);

            return [];
        }
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function clean(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @return list<string>
     */
    private static function cleanList(mixed $values): array
    {
        $clean = [];

        foreach (is_array($values) ? $values : [] as $value) {
            $text = self::clean($value);

            if ($text !== '') {
                $clean[] = $text;
            }
        }

        return $clean;
    }
}
