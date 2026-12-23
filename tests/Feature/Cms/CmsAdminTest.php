<?php

use App\Enums\CmsPageKind;
use App\Enums\CmsPageStatus;
use App\Models\ActivityLog;
use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake(config('varatiya.uploads.disk'));
    $this->admin = User::factory()->admin()->create();
});

/**
 * A valid create/update payload (custom page, saved as a draft).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function cmsPayload(array $overrides = []): array
{
    return array_replace([
        'kind' => 'custom',
        'slug' => 'our-story',
        'title_bn' => 'আমাদের গল্প',
        'title_en' => 'Our story',
        'lead_bn' => 'সংক্ষিপ্ত ভূমিকা',
        'lead_en' => 'A short intro',
        'content_bn' => [
            'sections' => [['heading' => 'শুরু', 'paragraphs' => ['প্রথম অনুচ্ছেদ', 'দ্বিতীয় অনুচ্ছেদ'], 'items' => ['এক', 'দুই'], 'steps' => ['ধাপ ১']]],
            'faqs' => [['question' => 'প্রশ্ন?', 'answer' => 'উত্তর।']],
        ],
        'content_en' => ['sections' => [], 'faqs' => []],
        'publication' => 'draft',
        'show_in_footer' => false,
        'sort_order' => 0,
        'is_legal_draft' => false,
    ], $overrides);
}

it('keeps every admin page route away from guests and non-admins', function (): void {
    $page = CmsPage::factory()->create();
    $routes = [
        ['get', '/admin/pages'],
        ['get', '/admin/pages/create'],
        ['post', '/admin/pages'],
        ['get', "/admin/pages/{$page->id}/edit"],
        ['get', "/admin/pages/{$page->id}/preview"],
        ['put', "/admin/pages/{$page->id}"],
        ['patch', "/admin/pages/{$page->id}/publish"],
        ['patch', "/admin/pages/{$page->id}/unpublish"],
        ['post', "/admin/pages/{$page->id}/image"],
        ['delete', "/admin/pages/{$page->id}/image"],
        ['delete', "/admin/pages/{$page->id}"],
    ];

    foreach ($routes as [$method, $url]) {
        $this->{$method}($url)->assertRedirect('/admin/login');
    }

    foreach (['seller', 'buyer'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }
    }

    expect(CmsPage::query()->count())->toBe(1)->and($page->fresh()->status)->toBe(CmsPageStatus::Draft);
});

it('lists pages with a status filter, search and the built-in pages', function (): void {
    CmsPage::factory()->published()->create(['slug' => 'live-one', 'title_en' => 'Live one']);
    CmsPage::factory()->scheduled()->create(['slug' => 'later-one']);
    CmsPage::factory()->draft()->create(['slug' => 'draft-one']);
    CmsPage::factory()->builtin('terms')->published()->create();

    $all = $this->actingAs($this->admin)->get('/admin/pages')->assertOk();

    expect($all->inertiaProps('counts'))->toBe(['all' => 4, 'live' => 2, 'scheduled' => 1, 'draft' => 1])
        ->and($all->inertiaProps('pages.data'))->toHaveCount(4)
        ->and(collect($all->inertiaProps('builtin'))->pluck('slug')->all())->not->toContain('contact')
        ->and(collect($all->inertiaProps('builtin'))->firstWhere('slug', 'terms')['state'])->toBe('live')
        ->and(collect($all->inertiaProps('builtin'))->firstWhere('slug', 'about')['override_id'])->toBeNull();

    $drafts = $this->actingAs($this->admin)->get('/admin/pages?status=draft');
    $live = $this->actingAs($this->admin)->get('/admin/pages?status=live');
    $scheduled = $this->actingAs($this->admin)->get('/admin/pages?status=scheduled');
    $search = $this->actingAs($this->admin)->get('/admin/pages?q=later');

    expect(collect($drafts->inertiaProps('pages.data'))->pluck('slug')->all())->toBe(['draft-one'])
        ->and(collect($live->inertiaProps('pages.data'))->pluck('slug')->sort()->values()->all())->toBe(['live-one', 'terms'])
        ->and(collect($scheduled->inertiaProps('pages.data'))->pluck('slug')->all())->toBe(['later-one'])
        ->and(collect($search->inertiaProps('pages.data'))->pluck('slug')->all())->toBe(['later-one']);

    $this->actingAs($this->admin)->get('/admin/pages?status=bogus')->assertSessionHasErrors('status');
});

it('paginates the list', function (): void {
    CmsPage::factory()->count(17)->create();

    $first = $this->actingAs($this->admin)->get('/admin/pages');
    $second = $this->actingAs($this->admin)->get('/admin/pages?page=2');

    expect($first->inertiaProps('pages.data'))->toHaveCount(15)
        ->and($second->inertiaProps('pages.data'))->toHaveCount(2);
});

it('creates a custom draft with normalised content and audits it', function (): void {
    $response = $this->actingAs($this->admin)->post('/admin/pages', cmsPayload([
        'title_bn' => '  আমাদের গল্প  ',
        'content_bn' => [
            'sections' => [
                ['heading' => ' শুরু ', 'paragraphs' => ['প্রথম', '  ', 'দ্বিতীয়'], 'items' => [], 'steps' => []],
                ['heading' => '', 'paragraphs' => [], 'items' => [], 'steps' => []],
            ],
            'faqs' => [],
        ],
    ]));

    $page = CmsPage::query()->where('slug', 'our-story')->firstOrFail();

    $response->assertRedirect("/admin/pages/{$page->id}/edit");

    expect($page->kind)->toBe(CmsPageKind::Custom)
        ->and($page->status)->toBe(CmsPageStatus::Draft)
        ->and($page->published_at)->toBeNull()
        ->and($page->title_bn)->toBe('আমাদের গল্প')
        ->and($page->content_bn['sections'])->toEqual([['heading' => 'শুরু', 'paragraphs' => ['প্রথম', 'দ্বিতীয়'], 'items' => [], 'steps' => []]])
        ->and($page->updated_by)->toBe($this->admin->id);

    $log = ActivityLog::query()->where('action', 'cms_page.created')->firstOrFail();

    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->subject_type)->toBe('cms_page')
        ->and($log->subject_id)->toBe($page->id)
        ->and($log->properties['slug'])->toBe('our-story');
});

it('publishes immediately, or schedules in Bangladesh time, when asked', function (): void {
    $this->actingAs($this->admin)->post('/admin/pages', cmsPayload(['slug' => 'now-page', 'publication' => 'published']))->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post('/admin/pages', cmsPayload([
        'slug' => 'later-page',
        'publication' => 'scheduled',
        'published_at' => now()->addDays(3)->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i'),
    ]))->assertSessionHasNoErrors();

    $now = CmsPage::query()->where('slug', 'now-page')->firstOrFail();
    $later = CmsPage::query()->where('slug', 'later-page')->firstOrFail();

    expect($now->state())->toBe('live')
        ->and($later->state())->toBe('scheduled')
        ->and($later->published_at->isFuture())->toBeTrue()
        ->and($later->published_at->diffInHours(now()->addDays(3)))->toBeLessThan(1);

    $this->get('/p/now-page')->assertOk();
    $this->get('/p/later-page')->assertNotFound();
});

it('reads a scheduled time as Dhaka time (six hours ahead of UTC)', function (): void {
    $this->travelTo('2027-01-01 00:00:00');

    $this->actingAs($this->admin)->post('/admin/pages', cmsPayload([
        'publication' => 'scheduled',
        'published_at' => '2027-01-02T12:00',
    ]))->assertSessionHasNoErrors();

    expect(CmsPage::query()->firstOrFail()->published_at->format('Y-m-d H:i'))->toBe('2027-01-02 06:00');
});

it('validates the slug: format, uniqueness, built-in and reserved words', function (string $slug, string $kind): void {
    CmsPage::factory()->create(['slug' => 'taken-slug']);

    $this->actingAs($this->admin)
        ->post('/admin/pages', cmsPayload(['slug' => $slug, 'kind' => $kind]))
        ->assertSessionHasErrors('slug');

    expect(CmsPage::query()->count())->toBe(1);
})->with([
    'uppercase' => ['Our-Team', 'custom'],
    'space' => ['our team', 'custom'],
    'underscore' => ['our_team', 'custom'],
    'slash' => ['a/b', 'custom'],
    'leading hyphen' => ['-team', 'custom'],
    'double hyphen' => ['a--b', 'custom'],
    'bangla letters' => ['আমাদের', 'custom'],
    'too long' => [str_repeat('a', 81), 'custom'],
    'duplicate' => ['taken-slug', 'custom'],
    'built-in slug as custom' => ['terms', 'custom'],
    'contact as custom' => ['contact', 'custom'],
    'reserved word' => ['admin', 'custom'],
    'reserved en' => ['en', 'custom'],
    'static with unknown slug' => ['not-a-builtin', 'static'],
    'static contact is a form' => ['contact', 'static'],
]);

it('accepts well formed slugs', function (string $slug): void {
    $this->actingAs($this->admin)->post('/admin/pages', cmsPayload(['slug' => $slug]))->assertSessionHasNoErrors();

    expect(CmsPage::query()->where('slug', $slug)->exists())->toBeTrue();
})->with(['team', 'our-team', 'team-2', '2027-notice', 'a1-b2-c3']);

it('validates titles, content shape and sizes', function (array $override, string $errorKey): void {
    $this->actingAs($this->admin)
        ->post('/admin/pages', cmsPayload($override))
        ->assertSessionHasErrors($errorKey);

    expect(CmsPage::query()->count())->toBe(0);
})->with([
    'missing Bangla title' => [['title_bn' => ''], 'title_bn'],
    'title too long' => [['title_en' => str_repeat('a', 191)], 'title_en'],
    'seo description too long' => [['seo_description_bn' => str_repeat('a', 321)], 'seo_description_bn'],
    'content not an array' => [['content_bn' => 'just text'], 'content_bn'],
    'sections not an array' => [['content_bn' => ['sections' => 'x']], 'content_bn.sections'],
    'paragraph too long' => [['content_en' => ['sections' => [['heading' => 'h', 'paragraphs' => [str_repeat('a', 10001)]]]]], 'content_en.sections.0.paragraphs.0'],
    'too many sections' => [['content_en' => ['sections' => array_fill(0, 61, ['heading' => 'h'])]], 'content_en.sections'],
    'faq answer too long' => [['content_bn' => ['faqs' => [['question' => 'q', 'answer' => str_repeat('a', 5001)]]]], 'content_bn.faqs.0.answer'],
    'unknown publication' => [['publication' => 'archived'], 'publication'],
    'schedule without a time' => [['publication' => 'scheduled', 'published_at' => null], 'published_at'],
    'schedule in the past' => [['publication' => 'scheduled', 'published_at' => '2020-01-01T10:00'], 'published_at'],
    'schedule not a date' => [['publication' => 'scheduled', 'published_at' => 'tomorrow'], 'published_at'],
    'footer order negative' => [['sort_order' => -1], 'sort_order'],
    'unknown kind' => [['kind' => 'html'], 'kind'],
]);

it('refuses to publish a custom page that has no Bangla text', function (): void {
    $this->actingAs($this->admin)
        ->post('/admin/pages', cmsPayload(['publication' => 'published', 'lead_bn' => null, 'content_bn' => ['sections' => [], 'faqs' => []]]))
        ->assertSessionHasErrors('content_bn');

    expect(CmsPage::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->post('/admin/pages', cmsPayload(['lead_bn' => null, 'content_bn' => ['sections' => [], 'faqs' => []]]))
        ->assertSessionHasNoErrors();
});

it('returns Bangla and English validation messages', function (): void {
    $this->actingAs($this->admin)
        ->post('/admin/pages', cmsPayload(['slug' => 'Bad Slug']))
        ->assertSessionHasErrors(['slug' => __('cms.validation.slug_format', locale: 'bn')]);

    $this->actingAs($this->admin)->withSession(['locale' => 'en'])
        ->post('/en/admin/pages', cmsPayload(['slug' => 'Bad Slug']))
        ->assertSessionHasErrors(['slug' => __('cms.validation.slug_format', locale: 'en')]);

    expect(__('cms.validation.slug_format', locale: 'bn'))->not->toBe(__('cms.validation.slug_format', locale: 'en'));
});

it('prefills a built-in page with its standard text and creates a legal override as draft-notice on', function (): void {
    $form = $this->actingAs($this->admin)->get('/admin/pages/create?slug=terms')->assertOk();

    expect($form->inertiaProps('page.kind'))->toBe('static')
        ->and($form->inertiaProps('page.slug'))->toBe('terms')
        ->and($form->inertiaProps('page.title_bn'))->toBe(__('pages.terms.title', locale: 'bn'))
        ->and($form->inertiaProps('page.is_legal_draft'))->toBeTrue()
        ->and($form->inertiaProps('page.content_en.sections'))->not->toBe([])
        ->and($form->inertiaProps('defaults.bn.title'))->toBe(__('pages.terms.title', locale: 'bn'));

    $this->actingAs($this->admin)->get('/admin/pages/create?slug=contact')->assertNotFound();
    $this->actingAs($this->admin)->get('/admin/pages/create?slug=nope')->assertNotFound();

    $this->actingAs($this->admin)->post('/admin/pages', cmsPayload([
        'kind' => 'static',
        'slug' => 'terms',
        'title_bn' => 'শর্তাবলি',
        'publication' => 'published',
        'is_legal_draft' => true,
    ]))->assertSessionHasNoErrors();

    $row = CmsPage::query()->where('slug', 'terms')->firstOrFail();

    expect($row->kind)->toBe(CmsPageKind::Builtin)->and($row->is_legal_draft)->toBeTrue();

    $this->actingAs($this->admin)->get('/admin/pages/create?slug=terms')->assertRedirect("/admin/pages/{$row->id}/edit");

    // A second override of the same page is refused.
    $this->actingAs($this->admin)->post('/admin/pages', cmsPayload(['kind' => 'static', 'slug' => 'terms']))->assertSessionHasErrors('slug');
});

it('updates a page, keeps its address, and audits the changed fields only', function (): void {
    $page = CmsPage::factory()->published()->create(['slug' => 'about-us', 'title_bn' => 'পুরনো']);
    $publishedAt = $page->published_at;

    $this->actingAs($this->admin)->put("/admin/pages/{$page->id}", cmsPayload([
        'slug' => 'hijack',
        'kind' => 'static',
        'title_bn' => 'নতুন শিরোনাম',
        'publication' => 'published',
    ]))->assertSessionHasNoErrors();

    $page->refresh();

    expect($page->slug)->toBe('about-us')
        ->and($page->kind)->toBe(CmsPageKind::Custom)
        ->and($page->title_bn)->toBe('নতুন শিরোনাম')
        ->and($page->published_at->equalTo($publishedAt))->toBeTrue()
        ->and($page->updated_by)->toBe($this->admin->id);

    $log = ActivityLog::query()->where('action', 'cms_page.updated')->firstOrFail();

    expect($log->properties['fields'])->toContain('title_bn')
        ->and($log->properties['fields'])->not->toContain('updated_by')
        ->and(json_encode($log->properties))->not->toContain('নতুন শিরোনাম')
        ->and(ActivityLog::query()->where('action', 'cms_page.published')->count())->toBe(0);
});

it('publishes, schedules and unpublishes with one audit entry per transition', function (): void {
    $page = CmsPage::factory()->draft()->create();

    $this->actingAs($this->admin)->patch("/admin/pages/{$page->id}/publish")->assertSessionHas('success');
    expect($page->fresh()->state())->toBe('live');

    $this->actingAs($this->admin)->patch("/admin/pages/{$page->id}/unpublish")->assertSessionHas('success');
    expect($page->fresh()->state())->toBe('draft')->and($page->fresh()->published_at)->toBeNull();

    $this->actingAs($this->admin)->put("/admin/pages/{$page->id}", cmsPayload([
        'publication' => 'scheduled',
        'published_at' => now()->addDay()->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i'),
    ]))->assertSessionHasNoErrors();
    expect($page->fresh()->state())->toBe('scheduled');

    expect(ActivityLog::query()->orderBy('id')->pluck('action')->all())->toEqual([
        'cms_page.published', 'cms_page.unpublished', 'cms_page.scheduled', 'cms_page.updated',
    ]);
});

it('will not publish an empty custom page from the quick action', function (): void {
    $page = CmsPage::factory()->draft()->create(['lead_bn' => null, 'content_bn' => null]);

    $this->actingAs($this->admin)->patch("/admin/pages/{$page->id}/publish")->assertSessionHas('error');

    expect($page->fresh()->state())->toBe('draft');
});

it('deletes a custom page for good and resets a built-in override to the default text', function (): void {
    $custom = CmsPage::factory()->published()->create(['slug' => 'gone-soon']);
    $override = CmsPage::factory()->builtin('terms')->published()->create(['title_bn' => 'কাস্টম শর্তাবলি']);

    expect($this->get('/terms')->inertiaProps('title'))->toBe('কাস্টম শর্তাবলি');

    $this->actingAs($this->admin)->delete("/admin/pages/{$custom->id}")->assertRedirect('/admin/pages');
    $this->actingAs($this->admin)->delete("/admin/pages/{$override->id}")->assertRedirect('/admin/pages');

    expect(CmsPage::query()->count())->toBe(0);

    $this->get('/p/gone-soon')->assertNotFound();
    expect($this->get('/terms')->assertOk()->inertiaProps('title'))->toBe(__('pages.terms.title', locale: 'bn'));

    $deleted = ActivityLog::query()->where('action', 'cms_page.deleted')->get();

    expect($deleted)->toHaveCount(2)->and($deleted->pluck('properties.slug')->all())->toEqual(['gone-soon', 'terms']);
});

it('previews any page for admins only, noindex, whatever its status', function (string $state): void {
    $page = CmsPage::factory()->{$state}()->create(['slug' => 'preview-me', 'title_bn' => 'প্রিভিউ পাতা']);

    $response = $this->actingAs($this->admin)->get("/admin/pages/{$page->id}/preview")->assertOk();

    expect($response->inertiaProps('title'))->toBe('প্রিভিউ পাতা')
        ->and($response->inertiaProps('preview.state'))->toBe($page->state())
        ->and($response->inertiaProps('seo.robots'))->toBe('noindex,nofollow')
        ->and($response->inertiaProps('seo.json_ld'))->toBeNull();

    $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    $this->actingAs($this->admin)->get("/en/admin/pages/{$page->id}/preview")->assertOk();
})->with(['draft', 'scheduled', 'published']);

it('previews a built-in override even while it is a draft, without changing the public page', function (): void {
    $page = CmsPage::factory()->builtin('privacy')->draft()->create(['title_bn' => 'খসড়া গোপনীয়তা']);

    expect($this->actingAs($this->admin)->get("/admin/pages/{$page->id}/preview")->inertiaProps('title'))->toBe('খসড়া গোপনীয়তা')
        ->and($this->get('/privacy')->inertiaProps('title'))->toBe(__('pages.privacy.title', locale: 'bn'));
});

it('shows the edit form with content in the editor shape', function (): void {
    $page = CmsPage::factory()->scheduled()->create();

    $response = $this->actingAs($this->admin)->get("/admin/pages/{$page->id}/edit")->assertOk();

    $response->assertInertia(fn (AssertableInertia $inertia) => $inertia
        ->component('admin/pages/form')
        ->where('page.state', 'scheduled')
        ->where('page.publication', 'scheduled')
        ->where('is_new', false)
        ->has('page.content_bn.sections.0.paragraphs'));
});

it('stores a re-encoded sharing image, uses it for SEO, and removes it', function (): void {
    $page = CmsPage::factory()->published()->create(['slug' => 'with-image']);

    $this->actingAs($this->admin)->post("/admin/pages/{$page->id}/image", [
        'og_image' => UploadedFile::fake()->image('share.png', 1000, 600),
    ])->assertSessionHasNoErrors();

    $path = $page->fresh()->og_image_path;
    $disk = Storage::disk(config('varatiya.uploads.disk'));

    expect($path)->toStartWith('cms/')->and($path)->toEndWith('.jpg')->and($path)->not->toContain('share')
        ->and($disk->exists($path))->toBeTrue();

    [$width, $height] = getimagesizefromstring((string) $disk->get($path));
    expect([$width, $height])->toBe([1200, 630]);

    expect($this->get('/p/with-image')->inertiaProps('seo.image'))->toContain($path);

    $this->actingAs($this->admin)->delete("/admin/pages/{$page->id}/image")->assertSessionHasNoErrors();

    expect($page->fresh()->og_image_path)->toBeNull()->and($disk->exists($path))->toBeFalse()
        ->and(ActivityLog::query()->whereIn('action', ['cms_page.image_updated', 'cms_page.image_removed'])->count())->toBe(2);
});

it('rejects images that are not images, too small or too big, and deletes the file with the page', function (): void {
    $page = CmsPage::factory()->create();

    foreach ([
        UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        UploadedFile::fake()->createWithContent('fake.png', '<?php echo 1;'),
        UploadedFile::fake()->image('tiny.png', 100, 50),
        UploadedFile::fake()->image('huge.png', 1200, 630)->size(6000),
    ] as $file) {
        $this->actingAs($this->admin)->post("/admin/pages/{$page->id}/image", ['og_image' => $file])->assertSessionHasErrors('og_image');
    }

    expect($page->fresh()->og_image_path)->toBeNull();

    $this->actingAs($this->admin)->post("/admin/pages/{$page->id}/image", ['og_image' => UploadedFile::fake()->image('ok.jpg', 1200, 630)]);
    $path = $page->fresh()->og_image_path;

    $this->actingAs($this->admin)->delete("/admin/pages/{$page->id}");

    expect(Storage::disk(config('varatiya.uploads.disk'))->exists($path))->toBeFalse();
});

it('serves the admin pages in English under /en', function (): void {
    $page = CmsPage::factory()->create();

    $this->actingAs($this->admin)->get('/en/admin/pages')->assertOk();
    $this->actingAs($this->admin)->get("/en/admin/pages/{$page->id}/edit")->assertOk();
});
