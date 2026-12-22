<?php

use App\Support\Locale;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::post('/_locale-probe', fn () => response()->json(['locale' => app()->getLocale()]))
        ->middleware('web');
});

it('serves Bangla at the root', function () {
    $this->get('/')->assertOk();

    expect(app()->getLocale())->toBe('bn');
});

it('serves English under /en', function () {
    $this->get('/en')->assertOk();

    expect(app()->getLocale())->toBe('en');
});

it('registers every module route twice, with en. names for English', function () {
    expect(Route::has('home'))->toBeTrue()
        ->and(Route::has('en.home'))->toBeTrue();
});

it('keeps the session locale for unsafe requests', function () {
    $this->get('/en')->assertOk();

    $this->post('/_locale-probe')->assertOk()->assertJson(['locale' => 'en']);

    $this->get('/')->assertOk();

    $this->post('/_locale-probe')->assertOk()->assertJson(['locale' => 'bn']);
});

it('builds localized routes and paths', function () {
    app()->setLocale('en');
    expect(Locale::route('home', absolute: false))->toBe('/en')
        ->and(Locale::path('/properties'))->toBe('/en/properties');

    app()->setLocale('bn');
    expect(Locale::route('home', absolute: false))->toBe('/')
        ->and(Locale::path('/properties'))->toBe('/properties');
});
