<?php

use App\Services\Seo\RobotsTxt;

it('blocks everything outside production', function () {
    $response = $this->get('/robots.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('text/plain')
        ->and($response->getContent())->toBe("User-agent: *\nDisallow: /\n");
});

it('allows the public site and blocks private areas in production', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $body = $this->get('/robots.txt')->assertOk()->getContent();

    foreach ([
        '/admin', '/en/admin', '/dashboard', '/my-', '/en/my-', '/account', '/notifications', '/profile',
        '/settings', '/map-search/data', '/reference', '/login', '/register', '/forgot-password', '/reset-password',
    ] as $path) {
        expect($body)->toContain("Disallow: {$path}\n");
    }

    expect($body)->toContain("Allow: /\n")
        ->and($body)->not->toContain("Disallow: /\n")
        ->and($body)->toContain('Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml');
});

it('keeps every blocked prefix out of the public routes', function () {
    foreach (RobotsTxt::PRIVATE_PREFIXES as $prefix) {
        expect($prefix)->not->toBe('/properties')->not->toBe('/category')->not->toBe('/location');
    }
});

it('sets no cookies on robots.txt', function () {
    $this->get('/robots.txt')->assertOk()->assertHeaderMissing('Set-Cookie');
});

it('is not duplicated under /en', function () {
    $this->get('/en/robots.txt')->assertNotFound();
});
