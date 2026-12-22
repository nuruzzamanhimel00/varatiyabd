<?php

use App\Models\PropertyImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Storage::fake('public');
    $this->owner = PropertyFixtures::seller();
    $this->property = PropertyFixtures::listing($this->owner, 'draft');
    $this->url = "/my-properties/{$this->property->id}/images";
});

function photo(string $name = 'a.jpg', int $width = 800, int $height = 600): UploadedFile
{
    return UploadedFile::fake()->image($name, $width, $height);
}

it('uploads photos as webp with a thumbnail and makes the first one the cover', function (): void {
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('a.jpg', 1000, 700), photo('b.png')]])
        ->assertSessionHasNoErrors();

    $images = $this->property->images()->get();
    expect($images)->toHaveCount(2)
        ->and($images[0]->is_cover)->toBeTrue()
        ->and($images[1]->is_cover)->toBeFalse()
        ->and($images[0]->width)->toBe(1000)
        ->and($images[0]->path)->toStartWith("properties/{$this->property->id}/")
        ->and($images[0]->path)->toEndWith('.webp');

    foreach ($images as $image) {
        Storage::disk('public')->assertExists([$image->path, $image->thumb_path]);
        expect((new finfo(FILEINFO_MIME_TYPE))->buffer(Storage::disk('public')->get($image->path)))->toBe('image/webp');
    }
});

it('resizes big photos to the configured width and builds a narrower thumbnail', function (): void {
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('big.jpg', 2400, 1600)]]);

    $image = $this->property->images()->firstOrFail();
    [$width] = getimagesizefromstring(Storage::disk('public')->get($image->path));
    [$thumbWidth] = getimagesizefromstring(Storage::disk('public')->get($image->thumb_path));

    expect($width)->toBe(1600)->and($image->width)->toBe(1600)
        ->and($thumbWidth)->toBe(480);
});

it('strips exif and other metadata from the stored file', function (): void {
    $source = photo();
    $jpeg = (string) file_get_contents($source->getRealPath());
    $marker = 'GPS-SECRET-MARKER-12345';
    $exif = "Exif\0\0".$marker;
    $segment = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
    $withExif = substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    $path = tempnam(sys_get_temp_dir(), 'exif');
    file_put_contents($path, $withExif);
    expect($withExif)->toContain($marker);

    $upload = new UploadedFile($path, 'with-exif.jpg', 'image/jpeg', null, true);
    $this->actingAs($this->owner)->post($this->url, ['images' => [$upload]])->assertSessionHasNoErrors();

    $stored = Storage::disk('public')->get($this->property->images()->firstOrFail()->path);
    expect($stored)->not->toContain($marker);
});

it('rejects wrong types, svg and disguised files', function (string $name, string $content): void {
    $file = UploadedFile::fake()->createWithContent($name, $content);

    $this->actingAs($this->owner)->post($this->url, ['images' => [$file]])->assertSessionHasErrors();

    expect($this->property->images()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'svg' => ['x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'svg renamed jpg' => ['x.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'php renamed jpg' => ['shell.jpg', '<?php system($_GET["c"]); ?>'],
    'html' => ['x.html', '<html><script>1</script></html>'],
    'pdf' => ['x.pdf', "%PDF-1.4\n"],
    'truncated png' => ['broken.png', "\x89PNG\r\n\x1a\nnot really a png"],
]);

it('rejects oversize and undersized photos', function (): void {
    config(['varatiya.uploads.images.max_kb' => 10]);
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('big.jpg', 1600, 1200)->size(50)]])
        ->assertSessionHasErrors('images.0');

    config(['varatiya.uploads.images.max_kb' => 5120]);
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('tiny.jpg', 100, 100)]])
        ->assertSessionHasErrors('images.0');

    expect($this->property->images()->count())->toBe(0);
});

it('enforces the maximum number of photos per listing', function (): void {
    config(['varatiya.uploads.images.max_count' => 3]);

    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('1.jpg'), photo('2.jpg'), photo('3.jpg')]])
        ->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('4.jpg')]])->assertSessionHasErrors('images');

    expect($this->property->images()->count())->toBe(3);
});

it('requires at least one file', function (): void {
    $this->actingAs($this->owner)->post($this->url, [])->assertSessionHasErrors('images');
});

it('keeps other sellers and guests out of the image endpoints', function (): void {
    $image = PropertyImage::factory()->for($this->property)->create();
    $stranger = PropertyFixtures::seller();

    $this->post($this->url, ['images' => [photo()]])->assertRedirect('/login');
    $this->actingAs($stranger)->post($this->url, ['images' => [photo()]])->assertForbidden();
    $this->actingAs($stranger)->delete("{$this->url}/{$image->id}")->assertForbidden();
    $this->actingAs($stranger)->post("{$this->url}/{$image->id}/cover")->assertForbidden();
    $this->actingAs($stranger)->post("{$this->url}/reorder", ['order' => [$image->id]])->assertForbidden();
    expect(PropertyImage::query()->count())->toBe(1);
});

it('cannot touch an image of another listing through my property url', function (): void {
    $mine = PropertyFixtures::listing($this->owner, 'draft');
    $foreign = PropertyImage::factory()->for(PropertyFixtures::listing(PropertyFixtures::seller(), 'draft'))->create();

    $this->actingAs($this->owner)->delete("/my-properties/{$mine->id}/images/{$foreign->id}")->assertNotFound();
    $this->actingAs($this->owner)->post("/my-properties/{$mine->id}/images/{$foreign->id}/cover")->assertNotFound();
    expect(PropertyImage::query()->count())->toBe(1);
});

it('deletes a photo with its files and promotes the next one to cover', function (): void {
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('1.jpg'), photo('2.jpg')]]);
    [$first, $second] = $this->property->images()->get()->all();

    $this->actingAs($this->owner)->delete("{$this->url}/{$first->id}")->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing([$first->path, $first->thumb_path]);
    Storage::disk('public')->assertExists([$second->path, $second->thumb_path]);
    expect($second->fresh()->is_cover)->toBeTrue()
        ->and(PropertyImage::query()->whereKey($first->id)->exists())->toBeFalse();
});

it('keeps at least one photo on a live listing', function (): void {
    $live = PropertyFixtures::listing($this->owner, 'approved', images: 1);
    $image = $live->images()->firstOrFail();

    $this->actingAs($this->owner)->delete("/my-properties/{$live->id}/images/{$image->id}")->assertSessionHasErrors('images');
    expect($live->images()->count())->toBe(1);
});

it('changes the cover and the order', function (): void {
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo('1.jpg'), photo('2.jpg'), photo('3.jpg')]]);
    [$a, $b, $c] = $this->property->images()->get()->all();

    $this->actingAs($this->owner)->post("{$this->url}/{$c->id}/cover");
    expect($this->property->images()->where('is_cover', true)->pluck('id')->all())->toBe([$c->id]);

    $this->actingAs($this->owner)->post("{$this->url}/reorder", ['order' => [$c->id, $a->id, $b->id]])->assertSessionHasNoErrors();
    expect($this->property->images()->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);

    $this->actingAs($this->owner)->post("{$this->url}/reorder", ['order' => [$c->id, $a->id]])->assertSessionHasErrors('order');
    $foreign = PropertyImage::factory()->for(PropertyFixtures::listing(PropertyFixtures::seller(), 'draft'))->create();
    $this->actingAs($this->owner)->post("{$this->url}/reorder", ['order' => [$c->id, $a->id, $foreign->id]])->assertSessionHasErrors('order');
});

it('locks image changes while the listing is pending', function (): void {
    $pending = PropertyFixtures::listing($this->owner, 'pending', images: 1);

    $this->actingAs($this->owner)->post("/my-properties/{$pending->id}/images", ['images' => [photo()]])->assertForbidden();
});

it('uses a non guessable path', function (): void {
    $this->actingAs($this->owner)->post($this->url, ['images' => [photo()]]);

    $image = $this->property->images()->firstOrFail();
    expect(basename($image->path, '.webp'))->toHaveLength(40);
});
