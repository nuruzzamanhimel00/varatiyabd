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
        'style' => 'photos',
        'sign' => homeText('ভাড়া হবে', 'To let'),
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

/**
 * The numbers form: every counter once, the listed ones switched off.
 *
 * @param  list<string>  $hidden
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function statsPayload(array $hidden = [], array $overrides = []): array
{
    return array_replace([
        'title' => homeText('আমাদের মহল্লা', 'Our neighbourhood'),
        'subtitle' => homeText(''),
        'minimum' => 1,
        'counters' => array_map(fn (string $source): array => [
            'source' => $source, 'visible' => ! in_array($source, $hidden, true), 'label' => homeText("সংখ্যা {$source}", "Number {$source}"),
        ], array_reverse(HomePage::COUNTERS)),
    ], $overrides);
}

it('switches the hero between the drawing and the photos and changes the board', function (): void {
    expect(homeSection('hero'))->style->toBe('scene')->sign->toBe(__('home.sections.hero.sign', [], 'bn'));

    $this->actingAs($this->admin);
    $this->post('/admin/homepage/hero', heroPayload())->assertSessionHasNoErrors();
    expect(homeSection('hero', '/en'))->style->toBe('photos')->sign->toBe('To let');

    $this->post('/admin/homepage/hero', heroPayload(['style' => 'video']))->assertSessionHasErrors('style');
    $this->post('/admin/homepage/hero', heroPayload(['sign' => homeText(str_repeat('ক', 25))]))->assertSessionHasErrors('sign.bn');
});

it('saves the order, wording and visibility of the numbers', function (): void {
    User::factory()->seller()->adminVerified()->create();
    User::factory()->buyer()->create();
    Property::factory()->approved()->create();

    $this->actingAs($this->admin)->post('/admin/homepage/stats', statsPayload(['renters']))->assertSessionHasNoErrors();

    $counters = $this->get('/en')->inertiaProps('counters');
    expect(array_column($counters, 'source'))->toBe(['verified', 'areas', 'owners', 'listings'])
        ->and($counters[0]['label'])->toBe('Number verified')
        ->and($this->get('/admin/homepage/stats')->inertiaProps('totals.renters'))->toBe(1);
});

it('rejects number lists that are too short, repeated, unknown or mostly hidden', function (): void {
    $this->actingAs($this->admin);
    $counters = statsPayload()['counters'];
    $post = fn (array $overrides) => $this->post('/admin/homepage/stats', statsPayload([], $overrides));

    $this->post('/admin/homepage/stats', statsPayload(['listings', 'owners', 'renters', 'areas']))->assertSessionHasErrors('counters');
    $post(['counters' => array_slice($counters, 1)])->assertSessionHasErrors('counters');
    $post(['counters' => [$counters[0], $counters[0], ...array_slice($counters, 2)]])->assertSessionHasErrors();
    $post(['counters' => [['source' => 'admins'] + $counters[0], ...array_slice($counters, 1)]])->assertSessionHasErrors('counters.0.source');
    $post(['minimum' => 0])->assertSessionHasErrors('minimum');

    expect(HomeSection::query()->count())->toBe(0);
});

it('saves the approval steps and the stamp', function (): void {
    $step = ['title' => homeText('ধাপ', 'Step'), 'body' => homeText('বিবরণ', 'Details')];
    $payload = fn (int $steps): array => ['title' => homeText('ক'), 'sign' => homeText('ঠিক আছে', 'Checked'), 'items' => array_fill(0, $steps, $step)];
    $this->actingAs($this->admin);

    $this->post('/admin/homepage/approval', $payload(2))->assertSessionHasErrors('items');
    $this->post('/admin/homepage/approval', $payload(3))->assertSessionHasNoErrors();

    expect(homeSection('approval', '/en'))->sign->toBe('Checked')->items->toHaveCount(3);
});

/**
 * The viewing checklist form with one tip per thing in the room.
 *
 * @param  list<string>  $spots
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function visitPayload(array $spots, array $overrides = []): array
{
    return array_replace([
        'title' => homeText('দেখে নিন', 'Check this'),
        'sign' => homeText('শেষ', 'Done'),
        'button' => homeText('আরও', 'More'),
        'items' => array_map(fn (string $spot): array => ['icon' => $spot, 'title' => homeText("জিনিস {$spot}", $spot), 'body' => homeText('বিবরণ')], $spots),
    ], $overrides);
}

it('saves the budget slider and rejects amounts it does not stop at', function (): void {
    Property::factory()->approved()->create(['monthly_rent' => 9000]);
    $payload = fn (mixed $start, mixed $ceiling): array => ['title' => homeText('বাজেট'), 'button' => homeText('দেখুন'), 'start' => $start, 'ceiling' => $ceiling];
    $this->actingAs($this->admin);

    foreach ([[11111, 50000, 'start'], [50000, 20000, 'start'], [5000, 10000, 'ceiling'], ['', 20000, 'start']] as [$start, $ceiling, $field]) {
        $this->post('/admin/homepage/budget', $payload($start, $ceiling))->assertSessionHasErrors($field);
    }

    $this->post('/admin/homepage/budget', $payload(10000, 30000))->assertSessionHasNoErrors();
    $budget = $this->get('/')->inertiaProps('budget');

    expect($budget['stops'][$budget['start']])->toBe(10000)->and(end($budget['stops']))->toBe(30000);
});

it('saves the viewing checklist with a different thing in the room for each tip', function (): void {
    $this->actingAs($this->admin);

    $this->post('/admin/homepage/visit', visitPayload(['lock', 'water', 'lock', 'wall']))->assertSessionHasErrors('items.2.icon');
    $this->post('/admin/homepage/visit', visitPayload(['lock', 'water', 'star', 'wall']))->assertSessionHasErrors('items.2.icon');
    $this->post('/admin/homepage/visit', visitPayload(['lock', 'water', 'wall']))->assertSessionHasErrors('items');
    $this->post('/admin/homepage/visit', visitPayload(['water', 'lock', 'papers', 'wall']))->assertSessionHasNoErrors();

    $section = homeSection('visit', '/en');
    expect($section)->sign->toBe('Done')->and(array_column($section['items'], 'icon'))->toBe(['water', 'lock', 'papers', 'wall']);
});

it('puts a section on the pages an admin ticks, whether or not the home page shows it', function (): void {
    $this->actingAs($this->admin);
    $spots = ['lock', 'water', 'wall', 'papers'];
    $on = fn (string $url): array => array_column($this->get($url)->assertOk()->inertiaProps('extra.sections') ?? [], 'key');

    $this->post('/admin/homepage/visit', visitPayload($spots, ['places' => ['terms']]))->assertSessionHasErrors('places.0');
    $this->post('/admin/homepage/visit', visitPayload($spots, ['places' => ['help']]))->assertSessionHasNoErrors();
    HomeSection::query()->where('key', 'visit')->update(['is_visible' => false]);
    HomePage::forget();

    expect($on('/help'))->toBe(['visit'])
        ->and($on('/safety'))->toBe([])
        ->and(homeSection('visit'))->toBeNull();

    // Every box unticked: the browser then sends no list at all.
    $this->post('/admin/homepage/visit', visitPayload($spots))->assertSessionHasNoErrors();
    expect($on('/help'))->toBe([])->and($on('/safety'))->toBe([]);

    $this->delete('/admin/homepage/visit');
    expect($on('/safety'))->toBe(['visit']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function storyPayload(array $overrides = []): array
{
    return array_replace([
        'title' => homeText('আমাদের গল্প', 'Our story'),
        'subtitle' => homeText('এক গলির গল্প'),
        'button' => homeText('দেখুন', 'Watch'),
        'video' => 'https://youtu.be/dQw4w9WgXcQ?si=abc',
        'image' => 'default/story',
        'places' => ['about'],
    ], $overrides);
}

it('plays the built-in film until an admin gives a YouTube link, and again once the link is removed', function (): void {
    $this->actingAs($this->admin);
    $about = fn (): mixed => collect($this->get('/about')->assertOk()->inertiaProps('extra.sections'))->firstWhere('key', 'story');

    expect(public_path('videos/story.mp4'))->toBeFile()
        ->and(homeSection('story'))->toHaveKey('video', null)
        ->and($about())->toHaveKey('video', null);

    $this->post('/admin/homepage/story', storyPayload())->assertSessionHasNoErrors();

    expect(homeSection('story', '/en'))->video->toBe('dQw4w9WgXcQ')->title->toBe('Our story')->button->toBe('Watch')
        ->and(homeSection('story')['image']['src'])->toBe('/images/home/story-1024.webp')
        ->and($about()['video'])->toBe('dQw4w9WgXcQ');

    $this->post('/admin/homepage/story', storyPayload(['video' => '']))->assertSessionHasNoErrors();
    expect(homeSection('story'))->toHaveKey('video', null)->title->toBe('আমাদের গল্প');
});

it('keeps only the id of a YouTube link and refuses every other address', function (): void {
    $this->actingAs($this->admin);

    foreach ([
        'https://www.youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=5s', 'youtube.com/watch?v=dQw4w9WgXcQ', 'https://m.youtube.com/watch?v=dQw4w9WgXcQ',
        'https://www.youtube.com/embed/dQw4w9WgXcQ', 'https://youtube.com/shorts/dQw4w9WgXcQ?x=1', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
    ] as $link) {
        $this->post('/admin/homepage/story', storyPayload(['video' => $link]))->assertSessionHasNoErrors();
        expect(HomeSection::query()->where('key', 'story')->sole()->settings['video'])->toBe('dQw4w9WgXcQ');
    }

    foreach ([
        'https://vimeo.com/123456789', 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', 'https://evil.test/watch?v=dQw4w9WgXcQ', 'https://youtube.com@evil.test/watch?v=dQw4w9WgXcQ',
        'javascript:alert(1)', 'https://youtu.be/short', 'https://www.youtube.com/watch?v[]=dQw4w9WgXcQ', 'https://www.youtube.com/@channel', '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ">',
    ] as $link) {
        $this->post('/admin/homepage/story', storyPayload(['video' => $link]))->assertSessionHasErrors('video');
    }

    expect(HomeSection::query()->where('key', 'story')->sole()->settings['video'])->toBe('dQw4w9WgXcQ');
});

it('stores a new story picture as 16:9 and rejects one that is too small', function (): void {
    $this->actingAs($this->admin);
    $with = fn (int $width, int $height): array => array_diff_key(storyPayload(['file' => UploadedFile::fake()->image('a.jpg', $width, $height)]), ['image' => 1]);

    $this->post('/admin/homepage/story', $with(800, 600))->assertSessionHasErrors('file');
    $this->post('/admin/homepage/story', $with(1920, 1080))->assertSessionHasNoErrors();

    $file = collect($this->disk->allFiles('home'))->first(fn (string $name): bool => str_ends_with($name, '-1600.webp'));
    expect(array_slice((array) getimagesizefromstring((string) $this->disk->get($file)), 0, 2))->toBe([1600, 900]);
});
