<?php

use App\Enums\PageBannerKey;
use App\Models\ActivityLog;
use App\Models\PageBanner;
use App\Models\User;
use App\Services\Cms\PageBanners;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->withoutVite();
    $this->disk = Storage::fake(config('varatiya.uploads.disk'));
    $this->admin = User::factory()->admin()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function bannerPayload(array $overrides = []): array
{
    return array_replace([
        'visible' => 1,
        'art' => 'home',
        'title' => ['bn' => 'নতুন ব্যানার', 'en' => 'New banner'],
        'subtitle' => ['bn' => 'ছোট লেখা', 'en' => ''],
    ], $overrides);
}

it('keeps the banner editor away from guests and non-admins', function (string $method, string $url): void {
    $this->call($method, $url)->assertRedirect();
    $this->actingAs(User::factory()->seller()->create())->call($method, $url)->assertForbidden();

    expect(PageBanner::query()->count())->toBe(0);
})->with([
    ['GET', '/admin/page-banners'], ['GET', '/admin/page-banners/contact'],
    ['POST', '/admin/page-banners/contact'], ['DELETE', '/admin/page-banners/contact'],
]);

it('gives each page its own banner in the page language', function (string $path, ?string $key): void {
    expect($this->get($path)->assertOk()->inertiaProps('banner.key'))->toBe($key)
        ->and($this->get('/en'.$path)->assertOk()->inertiaProps('banner.key'))->toBe($key);
})->with([
    ['/properties', 'properties'], ['/about', 'about'], ['/how-it-works', 'how-it-works'], ['/safety', 'safety'],
    ['/faq', 'faq'], ['/contact', 'contact'], ['/login', 'login'], ['/register', 'register'],
    ['/forgot-password', 'password'], ['/privacy', null], ['/map-search', null], ['/admin/login', null],
]);

it('saves text and drawing, falling back to the built-in English', function (): void {
    $this->actingAs($this->admin)->post('/admin/page-banners/contact', bannerPayload())->assertSessionHasNoErrors()->assertRedirect();

    $english = $this->get('/en/contact')->inertiaProps('banner');

    expect($this->get('/contact')->inertiaProps('banner'))->title->toBe('নতুন ব্যানার')->art->toBe('home')
        ->and($english['title'])->toBe('New banner')
        ->and($english['subtitle'])->toBe(__('banners.pages.contact.subtitle', [], 'en'))
        ->and(ActivityLog::query()->where('action', 'page_banner.updated')->exists())->toBeTrue();
});

it('hides a banner and stores HTML as plain text', function (): void {
    $this->actingAs($this->admin)->post('/admin/page-banners/contact', bannerPayload(['visible' => 0, 'title' => ['bn' => '<script>alert(1)</script>']]));

    expect($this->get('/contact')->assertDontSee('<script>alert(1)</script>', false)->inertiaProps('banner.visible'))->toBeFalse();
});

it('stores no text for pages whose text lives elsewhere', function (): void {
    $this->actingAs($this->admin)->post('/admin/page-banners/about', bannerPayload())->assertSessionHasNoErrors();

    expect(PageBanner::query()->firstOrFail())->title->toBeNull()->art->toBe('home')
        ->and($this->get('/about')->inertiaProps('banner.title'))->toBeNull();
});

it('keeps, replaces and removes an uploaded picture', function (): void {
    $this->actingAs($this->admin);
    $upload = fn (): array => bannerPayload(['file' => UploadedFile::fake()->image('b.jpg', 1000, 750)]);

    $this->post('/admin/page-banners/contact', $upload())->assertSessionHasNoErrors();
    $first = $this->disk->allFiles('home');
    expect($first)->not->toBe([])->and($this->get('/contact')->inertiaProps('banner.image.src'))->toBeString();

    $this->post('/admin/page-banners/contact', bannerPayload(['keep_image' => 1]))->assertSessionHasNoErrors();
    expect($this->disk->allFiles('home'))->toBe($first);

    $this->post('/admin/page-banners/contact', $upload())->assertSessionHasNoErrors();
    expect($this->disk->allFiles('home'))->toHaveCount(count($first))->not->toContain($first[0]);

    $this->delete('/admin/page-banners/contact')->assertRedirect();
    expect($this->disk->allFiles('home'))->toBe([])
        ->and($this->get('/contact')->inertiaProps('banner'))->image->toBeNull()->title->toBe(__('banners.pages.contact.title', [], 'bn'));
});

it('rejects bad input', function (array $input, string $field): void {
    $this->actingAs($this->admin)->post('/admin/page-banners/contact', bannerPayload($input))->assertSessionHasErrors($field);

    expect(PageBanner::query()->count())->toBe(0)->and($this->disk->allFiles())->toBe([]);
})->with([
    'unknown drawing' => [['art' => 'castle'], 'art'],
    'no Bangla title' => [['title' => ['bn' => '', 'en' => 'x']], 'title.bn'],
    'long title' => [['title' => ['bn' => str_repeat('ক', 121)]], 'title.bn'],
    'not a picture' => [fn (): array => ['file' => UploadedFile::fake()->create('x.jpg', 10, 'text/plain')], 'file'],
    'small picture' => [fn (): array => ['file' => UploadedFile::fake()->image('x.jpg', 300, 200)], 'file'],
]);

it('answers 404 for a banner that does not exist', function (): void {
    $this->actingAs($this->admin)->get('/admin/page-banners/dashboard')->assertNotFound();
});

it('lists every banner and opens each editor', function (): void {
    $this->actingAs($this->admin);

    expect($this->get('/admin/page-banners')->assertOk()->inertiaProps('banners'))->toHaveCount(count(PageBannerKey::cases()));

    foreach (PageBannerKey::cases() as $key) {
        expect($this->get("/admin/page-banners/{$key->value}")->assertOk()->inertiaProps('item.name'))->not->toStartWith('banners.');
    }
});

it('still shows the built-in banner before the table exists', function (): void {
    Schema::drop('page_banners');
    PageBanners::forget();

    expect($this->get('/contact')->assertOk()->inertiaProps('banner.art'))->toBe('letter');
});
