<?php

use App\Services\Seo\StaticPages;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
});

it('serves every text-based static page in Bangla and English', function (string $slug) {
    $bn = $this->get("/{$slug}")->assertOk();
    $en = $this->get("/en/{$slug}")->assertOk();

    expect($bn->inertiaProps('page'))->toBe($slug)
        ->and($bn->inertiaProps('title'))->not->toBe($en->inertiaProps('title'))
        ->and($bn->inertiaProps('sections') !== [] || $bn->inertiaProps('faqs') !== [])->toBeTrue()
        ->and(count($bn->inertiaProps('sections')))->toBe(count($en->inertiaProps('sections')))
        ->and(count($bn->inertiaProps('faqs')))->toBe(count($en->inertiaProps('faqs')));

    $bn->assertSee('<html lang="bn"', false);
    $en->assertSee('<html lang="en"', false);
})->with(array_values(array_diff(array_keys(StaticPages::all()), ['contact'])));

it('serves the contact form from the support module under the stable pages.contact name', function () {
    $bn = $this->get('/contact')->assertOk();
    $en = $this->get('/en/contact')->assertOk();

    expect($bn->inertiaProps('seo.title'))->not->toBe($en->inertiaProps('seo.title'));

    $bn->assertInertia(fn (AssertableInertia $page) => $page->component('public/contact'));
    $bn->assertSee('<html lang="bn"', false);
    $en->assertSee('<html lang="en"', false);
});

it('gives every static page a unique title and description, and indexes it', function () {
    $titles = [];
    $descriptions = [];

    foreach (array_keys(StaticPages::all()) as $slug) {
        $response = $this->get("/{$slug}")->assertOk();

        $titles[] = $response->inertiaProps('seo.title');
        $descriptions[] = $response->inertiaProps('seo.description');

        expect($response->inertiaProps('seo.robots'))->toBe('index,follow')
            ->and($response->inertiaProps('seo.canonical'))->toBe(rtrim(config('app.url'), '/')."/{$slug}")
            ->and($response->inertiaProps('seo.alternates'))->toHaveCount(3);
    }

    expect(array_unique($titles))->toHaveCount(count(StaticPages::all()))
        ->and(array_unique($descriptions))->toHaveCount(count(StaticPages::all()));
});

it('registers the paths and route names the layouts link to', function () {
    foreach (StaticPages::all() as $slug => $name) {
        expect(route($name, absolute: false))->toBe("/{$slug}")
            ->and(route("en.{$name}", absolute: false))->toBe("/en/{$slug}");
    }
});

it('flags the legal pages as draft pending legal review', function (string $slug, bool $draft) {
    expect($this->get("/{$slug}")->inertiaProps('draft'))->toBe($draft)
        ->and($this->get("/en/{$slug}")->inertiaProps('draft'))->toBe($draft);
})->with([
    ['terms', true],
    ['privacy', true],
    ['about', false],
    ['faq', false],
]);

it('adds breadcrumb data to every page and FAQPage data to the FAQ only', function () {
    $faq = $this->get('/faq')->inertiaProps('seo.json_ld');
    $about = $this->get('/about')->inertiaProps('seo.json_ld');

    expect(collect($faq['@graph'])->pluck('@type')->all())->toBe(['BreadcrumbList', 'FAQPage'])
        ->and($faq['@graph'][1]['mainEntity'])->toHaveCount(count($this->get('/faq')->inertiaProps('faqs')))
        ->and(collect($about['@graph'])->pluck('@type')->all())->toBe(['BreadcrumbList']);
});

it('does not invent contact details on the contact page', function () {
    $props = $this->get('/en/contact')->assertOk()->inertiaProps();
    unset($props['form_token']);
    $text = json_encode($props);

    expect($text)->not->toMatch('/@[a-z0-9-]+\.[a-z]/i')
        ->and($text)->not->toMatch('/\+?880|01[3-9]\d{8}/');

    // The form posts to the same URL; a bare request is a validation failure, not a missing page.
    $this->post('/contact')->assertRedirect()->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
});

it('lists the other pages as related links', function () {
    $links = $this->get('/en/about')->inertiaProps('links');

    expect($links)->toHaveCount(count(StaticPages::all()) - 1)
        ->and(collect($links)->pluck('slug')->all())->not->toContain('about')
        ->and(collect($links)->firstWhere('slug', 'faq')['url'])->toBe('/en/faq');
});
