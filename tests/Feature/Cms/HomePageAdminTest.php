<?php

use App\Enums\HomeSectionKey;
use App\Models\ActivityLog;
use App\Models\HomeSection;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\User;
use App\Services\Cms\HomePage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->withoutVite();
    $this->disk = Storage::fake(config('varatiya.uploads.disk'));
    $this->admin = User::factory()->admin()->create();
});

/**
 * @return array{bn: string, en: string}
 */
function homeText(string $bn, string $en = ''): array
{
    return ['bn' => $bn, 'en' => $en];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function heroPayload(array $overrides = []): array
{
    return array_replace([
        'title' => homeText('নতুন শিরোনাম', 'New title'),
        'subtitle' => homeText('নতুন উপশিরোনাম'),
        'interval' => 8,
        'slides' => [['image' => 'default/hero-dhaka', 'alt' => homeText('ঢাকা')]],
    ], $overrides);
}

/**
 * One presented section of the public home page.
 *
 * @return array<string, mixed>|null
 */
function homeSection(string $key, string $url = '/'): ?array
{
    return collect(test()->get($url)->assertOk()->inertiaProps('sections'))->firstWhere('key', $key);
}

it('keeps the home page editor away from guests and non-admins', function (): void {
    $routes = [
        ['get', '/admin/homepage'], ['put', '/admin/homepage'], ['get', '/admin/homepage/listings'],
        ['get', '/admin/homepage/hero'], ['post', '/admin/homepage/hero'], ['delete', '/admin/homepage/hero'],
    ];

    foreach ($routes as [$method, $url]) {
        $this->{$method}($url)->assertRedirect('/admin/login');
    }

    $user = User::factory()->create();

    foreach ($routes as [$method, $url]) {
        $this->actingAs($user)->{$method}($url)->assertForbidden();
    }

    expect(HomeSection::query()->count())->toBe(0);
});

it('lists the sections and opens every editor', function (): void {
    $this->actingAs($this->admin);

    expect(array_column($this->get('/admin/homepage')->assertOk()->inertiaProps('sections'), 'key'))
        ->toBe(array_column(HomeSectionKey::cases(), 'value'));

    foreach (HomeSectionKey::cases() as $key) {
        expect($this->get("/admin/homepage/{$key->value}")->assertOk()->inertiaProps('section.key'))->toBe($key->value);
    }

    $this->get('/admin/homepage/unknown')->assertNotFound();
});

it('saves text that is live at once, with built-in text where a language is blank', function (): void {
    expect(homeSection('hero')['title'])->toBe(__('home.sections.hero.title', [], 'bn'));

    $this->actingAs($this->admin)->post('/admin/homepage/hero', heroPayload())->assertSessionHasNoErrors()->assertRedirect();

    expect(homeSection('hero'))->title->toBe('নতুন শিরোনাম')->interval->toBe(8)
        ->and(homeSection('hero')['slides'])->toHaveCount(1)
        ->and(homeSection('hero', '/en')['title'])->toBe('New title')
        ->and(homeSection('hero', '/en')['subtitle'])->toBe(__('home.sections.hero.subtitle', [], 'en'))
        ->and(ActivityLog::query()->where('action', 'home_section.updated')->exists())->toBeTrue();
});

it('stores HTML as plain text only', function (): void {
    $this->actingAs($this->admin)->post('/admin/homepage/hero', heroPayload(['title' => homeText('<script>alert(1)</script>')]));

    $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
});

it('re-encodes an uploaded slide in three widths and removes it when it is replaced or reset', function (): void {
    $this->actingAs($this->admin);
    $upload = fn (): array => heroPayload(['slides' => [['file' => UploadedFile::fake()->image('a.jpg', 1600, 900), 'alt' => homeText('ক')]]]);

    $this->post('/admin/homepage/hero', $upload())->assertSessionHasNoErrors();
    $first = $this->disk->allFiles('home');
    expect($first)->toHaveCount(3)->each->toEndWith('.webp');

    $this->post('/admin/homepage/hero', $upload())->assertSessionHasNoErrors();
    expect($this->disk->allFiles('home'))->toHaveCount(3)->not->toContain($first[0]);

    $name = app(HomePage::class)->find(HomeSectionKey::Hero)['settings']['slides'][0]['image'];
    $this->post('/admin/homepage/hero', heroPayload(['slides' => [['image' => $name, 'alt' => homeText('ক')]]]))->assertSessionHasNoErrors();
    expect($this->disk->allFiles('home'))->toHaveCount(3);

    $this->delete('/admin/homepage/hero')->assertRedirect();
    expect($this->disk->allFiles('home'))->toBe([])
        ->and(homeSection('hero')['title'])->toBe(__('home.sections.hero.title', [], 'bn'))
        ->and(homeSection('hero')['slides'])->toHaveCount(3);
});

it('keeps the order of the slides when one of them gets a new picture', function (): void {
    $this->actingAs($this->admin)->post('/admin/homepage/hero', heroPayload(['slides' => [
        ['file' => UploadedFile::fake()->image('a.jpg', 1600, 900), 'alt' => homeText('প্রথম')],
        ['image' => 'default/hero-block', 'alt' => homeText('দ্বিতীয়')],
        ['image' => 'default/hero-living', 'alt' => homeText('তৃতীয়')],
    ]]))->assertSessionHasNoErrors();

    expect(array_column(homeSection('hero')['slides'], 'alt'))->toBe(['প্রথম', 'দ্বিতীয়', 'তৃতীয়']);
});

it('rejects bad pictures and picture names the section does not use', function (): void {
    $this->actingAs($this->admin);
    $slide = fn (array $slide): array => heroPayload(['slides' => [$slide]]);

    $this->post('/admin/homepage/hero', $slide(['file' => UploadedFile::fake()->create('x.jpg', 10, 'text/plain')]))->assertSessionHasErrors('slides.0.file');
    $this->post('/admin/homepage/hero', $slide(['file' => UploadedFile::fake()->image('small.jpg', 300, 200)]))->assertSessionHasErrors('slides.0.file');
    $this->post('/admin/homepage/hero', $slide(['image' => '../../.env']))->assertSessionHasErrors('slides.0.file');
    $this->post('/admin/homepage/hero', $slide(['image' => 'home/'.str_repeat('a', 40)]))->assertSessionHasErrors('slides.0.file');
    $this->post('/admin/homepage/hero', $slide([]))->assertSessionHasErrors('slides.0.file');

    expect($this->disk->allFiles())->toBe([])->and(HomeSection::query()->count())->toBe(0);
});

it('validates texts, lists and limits', function (): void {
    $this->actingAs($this->admin);

    $this->post('/admin/homepage/hero', heroPayload(['title' => homeText(''), 'interval' => 1, 'slides' => []]))
        ->assertSessionHasErrors(['title.bn', 'interval', 'slides']);

    $step = fn (string $group): array => ['title' => homeText('ধাপ'), 'body' => homeText('বিবরণ'), 'group' => $group];
    $how = ['title' => homeText('ক'), 'subtitle' => homeText('')];

    $this->post('/admin/homepage/how', [...$how, 'items' => [$step('seeker'), $step('seeker')]])->assertSessionHasErrors('items');
    $this->post('/admin/homepage/how', [...$how, 'items' => [$step('seeker'), $step('nobody')]])->assertSessionHasErrors('items.1.group');
    $this->post('/admin/homepage/how', [...$how, 'items' => [$step('seeker'), $step('owner')]])->assertSessionHasNoErrors();
    $this->post('/admin/homepage/latest', [...$how, 'limit' => 50])->assertSessionHasErrors('limit');
    $this->post('/admin/homepage/map', $how)->assertSessionHasErrors('button');

    expect(homeSection('how')['items'])->toHaveCount(2);
});

it('changes the order and visibility but keeps the hero first and visible', function (): void {
    $this->actingAs($this->admin);
    $keys = array_reverse(array_column(HomeSectionKey::cases(), 'value'));
    $layout = fn (array $keys): array => ['sections' => array_map(fn (string $key): array => ['key' => $key, 'visible' => ! in_array($key, ['hero', 'why'], true)], $keys)];

    $this->put('/admin/homepage', $layout($keys))->assertSessionHasNoErrors();

    $shown = array_column($this->get('/')->inertiaProps('sections'), 'key');
    expect($shown[0])->toBe('hero')->and($shown[1])->toBe('faq')->and($shown)->not->toContain('why');

    $this->put('/admin/homepage', $layout(['hero', 'faq']))->assertSessionHasErrors('sections');
    $this->put('/admin/homepage', $layout([...array_slice($keys, 1), 'nothing']))->assertSessionHasErrors();

    // Editing a section later does not move it.
    $this->post('/admin/homepage/latest', ['title' => homeText('ক'), 'limit' => 4])->assertSessionHasNoErrors();
    expect(array_column($this->get('/')->inertiaProps('sections'), 'key'))->toBe($shown);
});

it('saves a section for the first time without moving it', function (): void {
    $before = array_column($this->get('/')->inertiaProps('sections'), 'key');

    $this->actingAs($this->admin)->post('/admin/homepage/areas', ['title' => homeText('ক'), 'limit' => 4])->assertSessionHasNoErrors();

    expect(array_column($this->get('/')->inertiaProps('sections'), 'key'))->toBe($before);
});

it('shows hand-picked listings first and drops one that is no longer public', function (): void {
    [$a, $b, $c] = Property::factory()->approved()->withImages(1)->count(3)->create()->all();
    $this->actingAs($this->admin)->post('/admin/homepage/featured', [
        'title' => homeText('বাছাই'), 'limit' => 4, 'mode' => 'manual', 'property_ids' => [$b->id, $a->id],
    ])->assertSessionHasNoErrors();

    $ids = fn (): array => array_column($this->get('/')->inertiaProps('featured'), 'id');
    expect($ids())->toBe([$b->id, $a->id, $c->id]);

    $b->forceFill(['status' => 'rented'])->save();
    expect($ids())->toBe([$a->id, $c->id])
        ->and($this->get('/admin/homepage/featured')->inertiaProps('listings.0.public'))->toBeFalse();
});

it('finds only public listings to pick', function (): void {
    $shown = Property::factory()->approved()->create(['title' => 'Uttara family flat']);
    Property::factory()->pending()->create(['title' => 'Uttara hidden flat']);

    $response = $this->actingAs($this->admin)->getJson('/admin/homepage/listings?q=uttara')->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$shown->id])
        ->and(array_keys($response->json('data.0')))->toBe(['id', 'title', 'location', 'cover_url', 'public']);
});

it('sets a category picture', function (): void {
    $category = PropertyCategory::factory()->create();

    $this->actingAs($this->admin)->post('/admin/homepage/categories', [
        'title' => homeText('ধরন'),
        'images' => [['slug' => $category->slug, 'file' => UploadedFile::fake()->image('c.png', 1000, 800)]],
    ])->assertSessionHasNoErrors();

    expect(homeSection('categories')['images'][$category->slug]['src'])->toContain('/home/')
        ->and(homeSection('categories')['images']['residential']['src'])->toBe('/images/home/category-residential-1024.webp');
});
