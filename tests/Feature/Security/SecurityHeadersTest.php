<?php

it('sends the baseline hardening headers', function () {
    $this->get('/login')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('sends the CSP in report-only mode by default without blocking', function () {
    $response = $this->get('/login')->assertOk();

    $policy = $response->headers->get('Content-Security-Policy-Report-Only');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($policy)->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toContain('https://fonts.bunny.net');
});

it('allows the configured map tile host in img-src, widening the subdomain placeholder', function () {
    config(['varatiya.map.tile_url' => 'https://{s}.tiles.example.com/{z}/{x}/{y}.png']);

    $policy = $this->get('/login')->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)->toContain('https://*.tiles.example.com');
});

it('enforces the CSP when CSP_MODE is enforce', function () {
    config(['varatiya.csp_mode' => 'enforce']);

    $response = $this->get('/login')->assertOk();

    expect($response->headers->has('Content-Security-Policy'))->toBeTrue()
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('omits the CSP when CSP_MODE is off', function () {
    config(['varatiya.csp_mode' => 'off']);

    $response = $this->get('/login')->assertOk();

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('does not allow inline scripts or dev-server hosts outside the local environment', function () {
    $policy = $this->get('/login')->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)->toContain("script-src 'self';")
        ->not->toContain('localhost');
});

it('allows the Vite dev server only in the local environment', function () {
    app()->detectEnvironment(fn () => 'local');

    $policy = $this->get('/login')->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)->toContain('http://localhost:*')->toContain('ws://localhost:*');
});

it('rejects an unknown Host header in production but accepts APP_URL and TRUSTED_HOSTS', function () {
    config([
        'app.url' => 'https://varatiyabd.example',
        'varatiya.trusted_hosts' => ['^lb\.internal$'],
    ]);
    app()->detectEnvironment(fn () => 'production');

    $this->get('https://evil.test/login')->assertStatus(400);
    $this->get('https://varatiyabd.example/login')->assertOk();
    $this->get('https://www.varatiyabd.example/login')->assertOk();
    $this->get('http://lb.internal/login')->assertOk();
});

it('lets pages frame only the YouTube player', function (): void {
    $policy = (string) $this->get('/login')->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)->toContain("; frame-src 'self' https://www.youtube-nocookie.com;")
        ->and((string) $this->get('/robots.txt')->headers->get('Content-Security-Policy-Report-Only'))->not->toContain('frame-src');
});
