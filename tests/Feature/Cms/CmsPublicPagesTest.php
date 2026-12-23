<?php

use App\Models\CmsPage;
use App\Models\User;
use App\Services\Cms\CmsPages;
use App\Services\Seo\StaticPages;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * Content in the stored shape with one section.
 *
 * @return array<string, mixed>
 */
function cmsContent(string $heading, string ...$paragraphs): array
{
    return [
        'sections' => [['heading' => $heading, 'paragraphs' => array_values($paragraphs), 'items' => [], 'steps' => []]],
        'faqs' => [],
    ];
}

/**
 * @return list<string>
 */
function cmsSitemapLocs(TestCase $test): array
{
    $document = simplexml_load_string($test->get('/sitemap.xml')->getContent());
    $document->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    return array_map(strval(...), $document->xpath('//s:url/s:loc') ?: []);
}

it('serves the lang file text for every built-in page when no row exists', function (string $slug): void {
    $response = $this->get("/{$slug}")->assertOk();

    expect($response->inertiaProps('title'))->toBe(__("pages.{$slug}.title", locale: 'bn'))
        ->and($response->inertiaProps('lead'))->toBe(__("pages.{$slug}.lead", locale: 'bn'));
})->with(array_values(array_diff(array_keys(StaticPages::all()), ['contact'])));

it('lets a published override replace the lang text per language', function (): void {
    CmsPage::factory()->builtin('terms')->published()->create([
        'title_bn' => 'আসল শর্তাবলি',
        'title_en' => 'Real Terms',
        'lead_bn' => 'আসল ভূমিকা',
        'lead_en' => 'Real lead',
        'content_bn' => cmsContent('ধারা ১', 'এটি আসল আইনি লেখা।'),
        'content_en' => cmsContent('Clause 1', 'This is the real legal text.'),
        'is_legal_draft' => false,
    ]);

    $bn = $this->get('/terms')->assertOk();
    $en = $this->get('/en/terms')->assertOk();

    expect($bn->inertiaProps('title'))->toBe('আসল শর্তাবলি')
        ->and($bn->inertiaProps('sections.0.paragraphs.0'))->toBe('এটি আসল আইনি লেখা।')
        ->and($bn->inertiaProps('draft'))->toBeFalse()
        ->and($en->inertiaProps('title'))->toBe('Real Terms')
        ->and($en->inertiaProps('sections.0.heading'))->toBe('Clause 1')
        ->and($en->inertiaProps('lead'))->toBe('Real lead');
});

it('falls back to the lang text for blank fields of an override', function (): void {
    CmsPage::factory()->builtin('privacy')->published()->create([
        'title_bn' => 'আমাদের গোপনীয়তা নীতি',
        'title_en' => null,
        'lead_bn' => null,
        'lead_en' => null,
        'content_bn' => ['sections' => [], 'faqs' => []],
        'content_en' => null,
    ]);

    $bn = $this->get('/privacy')->assertOk();
    $en = $this->get('/en/privacy')->assertOk();

    expect($bn->inertiaProps('title'))->toBe('আমাদের গোপনীয়তা নীতি')
        ->and($bn->inertiaProps('lead'))->toBe(__('pages.privacy.lead', locale: 'bn'))
        ->and(count($bn->inertiaProps('sections')))->toBe(count(__('pages.privacy.sections', locale: 'bn')))
        ->and($en->inertiaProps('title'))->toBe(__('pages.privacy.title', locale: 'en'))
        ->and(count($en->inertiaProps('sections')))->toBe(count(__('pages.privacy.sections', locale: 'en')));
});

it('keeps the lang text while an override is a draft or scheduled', function (string $state): void {
    CmsPage::factory()->builtin('about')->{$state}()->create(['title_bn' => 'গোপন শিরোনাম']);

    expect($this->get('/about')->assertOk()->inertiaProps('title'))->toBe(__('pages.about.title', locale: 'bn'));
})->with(['draft', 'scheduled']);

it('switches a scheduled override on once its time has come', function (): void {
    $page = CmsPage::factory()->builtin('about')->scheduled()->create(['title_bn' => 'নির্ধারিত শিরোনাম']);

    expect($this->get('/about')->inertiaProps('title'))->not->toBe('নির্ধারিত শিরোনাম');

    $this->travelTo(now()->addDays(2));

    expect($this->get('/about')->inertiaProps('title'))->toBe('নির্ধারিত শিরোনাম');
    expect($page->fresh()->isLive())->toBeTrue();
});

it('uses the override legal-draft flag and defaults to the notice on the lang pages', function (): void {
    expect($this->get('/terms')->inertiaProps('draft'))->toBeTrue();

    CmsPage::factory()->builtin('terms')->published()->create(['is_legal_draft' => true]);
    expect($this->get('/terms')->inertiaProps('draft'))->toBeTrue();

    CmsPage::query()->where('slug', 'terms')->update(['is_legal_draft' => false]);
    expect($this->get('/terms')->inertiaProps('draft'))->toBeFalse();
});

it('uses the override search title and description', function (): void {
    CmsPage::factory()->builtin('help')->published()->create([
        'seo_title_bn' => 'সহায়তা কেন্দ্র - বিশেষ',
        'seo_description_bn' => 'কাস্টম বিবরণ',
    ]);

    $response = $this->get('/help');

    expect($response->inertiaProps('seo.title'))->toBe('সহায়তা কেন্দ্র - বিশেষ')
        ->and($response->inertiaProps('seo.description'))->toBe('কাস্টম বিবরণ')
        ->and($response->inertiaProps('seo.robots'))->toBe('index,follow');
});

it('serves a published custom page in both languages at /p/{slug}', function (): void {
    CmsPage::factory()->published()->create([
        'slug' => 'our-team',
        'title_bn' => 'আমাদের দল',
        'title_en' => 'Our team',
        'content_bn' => cmsContent('পরিচিতি', 'আমরা একটি ছোট দল।'),
        'content_en' => cmsContent('Introduction', 'We are a small team.'),
    ]);

    $bn = $this->get('/p/our-team')->assertOk();
    $en = $this->get('/en/p/our-team')->assertOk();

    expect($bn->inertiaProps('title'))->toBe('আমাদের দল')
        ->and($bn->inertiaProps('sections.0.paragraphs.0'))->toBe('আমরা একটি ছোট দল।')
        ->and($bn->inertiaProps('seo.robots'))->toBe('index,follow')
        ->and($bn->inertiaProps('seo.canonical'))->toBe(rtrim(config('app.url'), '/').'/p/our-team')
        ->and(collect($bn->inertiaProps('seo.alternates'))->pluck('href')->all())->toContain(rtrim(config('app.url'), '/').'/en/p/our-team')
        ->and($en->inertiaProps('title'))->toBe('Our team')
        ->and($en->inertiaProps('sections.0.heading'))->toBe('Introduction')
        ->and($en->inertiaProps('seo.canonical'))->toBe(rtrim(config('app.url'), '/').'/en/p/our-team');

    $bn->assertSee('<html lang="bn"', false);
    $en->assertSee('<html lang="en"', false);
});

it('falls back to Bangla for English fields that are empty on a custom page', function (): void {
    CmsPage::factory()->published()->create([
        'slug' => 'only-bangla',
        'title_bn' => 'শুধু বাংলা',
        'title_en' => null,
        'lead_en' => null,
        'content_en' => null,
        'content_bn' => cmsContent('একমাত্র অংশ', 'বাংলা অনুচ্ছেদ।'),
    ]);

    $en = $this->get('/en/p/only-bangla')->assertOk();

    expect($en->inertiaProps('title'))->toBe('শুধু বাংলা')
        ->and($en->inertiaProps('sections.0.heading'))->toBe('একমাত্র অংশ');
});

it('answers 404 for drafts, scheduled pages, overrides and unknown slugs at /p/{slug}', function (): void {
    CmsPage::factory()->draft()->create(['slug' => 'secret-draft']);
    CmsPage::factory()->scheduled()->create(['slug' => 'later-page']);
    CmsPage::factory()->builtin('terms')->published()->create();

    foreach (['secret-draft', 'later-page', 'terms', 'does-not-exist', 'Bad_Slug!', '1'] as $slug) {
        $this->get("/p/{$slug}")->assertNotFound();
        $this->get("/en/p/{$slug}")->assertNotFound();
    }
});

it('shows a custom page once its scheduled time passes and hides it again when unpublished', function (): void {
    $page = CmsPage::factory()->scheduled()->create(['slug' => 'timed']);

    $this->get('/p/timed')->assertNotFound();

    $this->travelTo(now()->addDays(2));
    $this->get('/p/timed')->assertOk();

    $page->update(['status' => 'draft', 'published_at' => null]);
    $this->get('/p/timed')->assertNotFound();
});

it('renders content as plain text: markup is data, never HTML', function (): void {
    $payload = '<script>alert(1)</script><img src=x onerror=alert(2)>';

    CmsPage::factory()->published()->create([
        'slug' => 'xss-check',
        'title_bn' => $payload,
        'lead_bn' => $payload,
        'content_bn' => [
            'sections' => [['heading' => $payload, 'paragraphs' => [$payload], 'items' => [$payload], 'steps' => [$payload]]],
            'faqs' => [['question' => $payload, 'answer' => $payload]],
        ],
    ]);

    $response = $this->get('/p/xss-check')->assertOk();

    // The value travels as an Inertia prop (JSON in an escaped attribute) and React renders it as text.
    expect($response->inertiaProps('sections.0.paragraphs.0'))->toBe($payload)
        ->and($response->getContent())->not->toContain('<script>alert(1)</script>')
        ->and($response->getContent())->not->toContain('<img src=x onerror=alert(2)>');
});

it('normalises content into plain trimmed strings and drops empty entries', function (): void {
    $content = CmsPages::normaliseContent([
        'sections' => [
            ['heading' => '  Hello  ', 'paragraphs' => ['  one ', '', null, ['nested']], 'items' => 'not-a-list', 'steps' => [' a ']],
            ['heading' => '', 'paragraphs' => [], 'items' => [], 'steps' => []],
            'garbage',
        ],
        'faqs' => [['question' => ' Q ', 'answer' => ' A '], ['question' => 'No answer', 'answer' => ''], 'junk'],
    ]);

    expect($content)->toBe([
        'sections' => [['heading' => 'Hello', 'paragraphs' => ['one'], 'items' => [], 'steps' => ['a']]],
        'faqs' => [['question' => 'Q', 'answer' => 'A']],
    ]);
});

it('adds FAQ structured data only to custom pages that have questions', function (): void {
    CmsPage::factory()->published()->create([
        'slug' => 'with-faq',
        'content_bn' => ['sections' => [], 'faqs' => [['question' => 'প্রশ্ন?', 'answer' => 'উত্তর।']]],
    ]);
    CmsPage::factory()->published()->create(['slug' => 'no-faq']);

    $withFaq = $this->get('/p/with-faq')->inertiaProps('seo.json_ld');
    $without = $this->get('/p/no-faq')->inertiaProps('seo.json_ld');

    expect(collect($withFaq['@graph'])->pluck('@type')->all())->toBe(['BreadcrumbList', 'FAQPage'])
        ->and(collect($without['@graph'])->pluck('@type')->all())->toBe(['BreadcrumbList']);
});

it('lists published custom pages in the sitemap, never drafts or scheduled pages', function (): void {
    CmsPage::factory()->published()->create(['slug' => 'in-sitemap']);
    CmsPage::factory()->draft()->create(['slug' => 'draft-page']);
    CmsPage::factory()->scheduled()->create(['slug' => 'scheduled-page']);

    $locs = cmsSitemapLocs($this);
    $base = rtrim(config('app.url'), '/');

    expect($locs)->toContain("{$base}/p/in-sitemap", "{$base}/en/p/in-sitemap")
        ->and($locs)->not->toContain("{$base}/p/draft-page", "{$base}/p/scheduled-page", "{$base}/en/p/scheduled-page");
});

it('refreshes the sitemap as soon as a page is published or removed', function (): void {
    $locs = fn (): array => cmsSitemapLocs($this);
    $url = rtrim(config('app.url'), '/').'/p/flip';

    $page = CmsPage::factory()->draft()->create(['slug' => 'flip']);
    expect($locs())->not->toContain($url);

    $page->update(['status' => 'published', 'published_at' => now()]);
    expect($locs())->toContain($url);

    $page->delete();
    expect($locs())->not->toContain($url);
});

it('shows footer pages in the current language, in order, only while live', function (): void {
    CmsPage::factory()->published()->inFooter(2)->create(['slug' => 'second', 'title_bn' => 'দ্বিতীয়', 'title_en' => 'Second']);
    CmsPage::factory()->published()->inFooter(1)->create(['slug' => 'first', 'title_bn' => 'প্রথম', 'title_en' => null]);
    CmsPage::factory()->published()->create(['slug' => 'not-in-footer']);
    CmsPage::factory()->draft()->inFooter()->create(['slug' => 'draft-footer']);
    CmsPage::factory()->scheduled()->inFooter()->create(['slug' => 'scheduled-footer']);
    CmsPage::factory()->builtin('about')->published()->inFooter()->create();

    $bn = $this->get('/')->inertiaProps('cmsFooterPages');
    $en = $this->get('/en')->inertiaProps('cmsFooterPages');

    expect($bn)->toBe([
        ['slug' => 'first', 'title' => 'প্রথম', 'url' => '/p/first'],
        ['slug' => 'second', 'title' => 'দ্বিতীয়', 'url' => '/p/second'],
    ])->and($en)->toBe([
        ['slug' => 'first', 'title' => 'প্রথম', 'url' => '/en/p/first'],
        ['slug' => 'second', 'title' => 'Second', 'url' => '/en/p/second'],
    ]);
});

it('adds a scheduled footer page on time and drops an unpublished one at once', function (): void {
    $page = CmsPage::factory()->scheduled()->inFooter()->create(['slug' => 'soon']);

    expect($this->get('/')->inertiaProps('cmsFooterPages'))->toBe([]);

    $this->travelTo(now()->addDays(2));
    expect(collect($this->get('/')->inertiaProps('cmsFooterPages'))->pluck('slug')->all())->toBe(['soon']);

    $page->update(['status' => 'draft', 'published_at' => null]);
    expect($this->get('/')->inertiaProps('cmsFooterPages'))->toBe([]);
});

it('has default text for every overridable built-in page', function (): void {
    foreach (CmsPages::overridable() as $slug => $route) {
        expect(Lang::has("pages.{$slug}.title", 'bn'))->toBeTrue()
            ->and(app(CmsPages::class)->langDefaults($slug, 'bn')['title'])->not->toBe($slug);
    }
});

it('never lets a built-in slug or reserved word become a custom slug', function (): void {
    expect(CmsPages::reservedSlugs())->toContain('terms', 'privacy', 'contact', 'admin', 'en', 'login', 'p')
        ->and(CmsPages::isOverridable('contact'))->toBeFalse()
        ->and(CmsPages::isOverridable('terms'))->toBeTrue();
});

it('answers 404 on the public URL of a draft even for a signed-in admin', function (): void {
    CmsPage::factory()->draft()->create(['slug' => 'draft-leak', 'title_bn' => 'গোপন খসড়া শিরোনাম']);
    $admin = User::factory()->admin()->create();

    // A signed-in admin gets the same 404 on the public URL: preview is a separate route.
    $this->actingAs($admin)->get('/p/draft-leak')->assertNotFound();
});
