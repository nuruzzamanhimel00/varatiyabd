<?php

use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Models\ActivityLog;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
});

function placeCsv(string $body, string $header = 'name_bn,name_en,category,latitude,longitude,address,source_note'): UploadedFile
{
    return UploadedFile::fake()->createWithContent('places.csv', "{$header}\n{$body}");
}

/**
 * Run the dry run and return the token of the stored preview.
 */
function placePreviewToken(mixed $test, UploadedFile $file): string
{
    $token = null;

    $test->actingAs($test->admin)->post('/admin/places/import/preview', ['file' => $file])
        ->assertInertia(function (AssertableInertia $page) use (&$token): void {
            $page->component('admin/places/import')->where('preview.token', function (string $value) use (&$token): bool {
                $token = $value;

                return true;
            });
        });

    return (string) $token;
}

it('previews rows without saving anything', function (): void {
    $csv = <<<'CSV'
ঢাকা মেডিকেল কলেজ,Dhaka Medical College,hospital,23.7256,90.3978,"Secretariat Road, Dhaka",OSM way 123
,Square Hospital,hospital,23.7530,90.3810,,
,Bad Row,spaceport,23.7,90.4,,
,Far Away,hospital,51.5,-0.1,,
,,hospital,23.7,90.4,,
CSV;

    $this->actingAs($this->admin)->post('/admin/places/import/preview', ['file' => placeCsv($csv)])
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/places/import')
            ->where('preview.summary', ['total' => 5, 'ready' => 2, 'duplicate' => 0, 'invalid' => 3])
            ->where('preview.rows.0.state', 'ready')
            ->where('preview.rows.0.line', 2)
            ->where('preview.rows.2.state', 'invalid')
            ->has('preview.rows.2.errors', 1)
            ->where('preview.rows.3.state', 'invalid')
            ->where('preview.rows.4.state', 'invalid'));

    expect(Place::query()->count())->toBe(0)
        ->and(ActivityLog::query()->where('action', 'place.import_previewed')->count())->toBe(1);
});

it('reports duplicates of stored places and of earlier rows', function (): void {
    Place::factory()->at(23.7256, 90.3978)->create(['name_en' => 'Dhaka Medical College', 'name_bn' => null]);

    $csv = <<<'CSV'
,dhaka medical college,hospital,23.7257,90.3979,,
,Square Hospital,hospital,23.7530,90.3810,,
,Square  Hospital,hospital,23.7531,90.3811,,
CSV;

    $this->actingAs($this->admin)->post('/admin/places/import/preview', ['file' => placeCsv($csv)])
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('preview.summary', ['total' => 3, 'ready' => 1, 'duplicate' => 2, 'invalid' => 0])
            ->where('preview.rows.0.duplicate_of', 'Dhaka Medical College')
            ->where('preview.rows.2.duplicate_of', 'Square Hospital'));
});

it('imports ready rows as pending and skips the rest', function (): void {
    $csv = <<<'CSV'
,Square Hospital,hospital,23.7530,90.3810,Panthapath,Typed by hand
,Bad Row,spaceport,23.7,90.4,,
,Birdem,Clinic,23.7390,90.3950,,
CSV;

    $token = placePreviewToken($this, placeCsv($csv));

    $this->actingAs($this->admin)->post('/admin/places/import', ['token' => $token])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $places = Place::query()->orderBy('id')->get();

    expect($places)->toHaveCount(2)
        ->and($places->pluck('status')->unique()->all())->toBe([PlaceStatus::Pending])
        ->and($places->pluck('source')->unique()->all())->toBe([PlaceSource::Import])
        ->and($places[0]->source_note)->toBe('Typed by hand')
        ->and($places[1]->category->value)->toBe('clinic')
        ->and($places[0]->verified_at)->toBeNull()
        ->and(Place::query()->publiclyVisible()->count())->toBe(0);

    $log = ActivityLog::query()->where('action', 'place.imported')->firstOrFail();
    expect($log->properties)->toEqual(['created' => 2, 'verified' => false, 'skipped' => 1]);
});

it('marks imported places verified only with a licence confirmation, stored in the source note', function (): void {
    $token = placePreviewToken($this, placeCsv(',Square Hospital,hospital,23.7530,90.3810,,ODbL extract'));

    $this->actingAs($this->admin)->post('/admin/places/import', ['token' => $token, 'mark_verified' => true])
        ->assertSessionHasErrors('confirm_licensed');
    expect(Place::query()->count())->toBe(0);

    $this->actingAs($this->admin)->post('/admin/places/import', ['token' => $token, 'mark_verified' => true, 'confirm_licensed' => true])
        ->assertSessionHasNoErrors();

    $place = Place::query()->firstOrFail();

    expect($place->status)->toBe(PlaceStatus::Verified)
        ->and($place->verified_by)->toBe($this->admin->id)
        ->and($place->source_note)->toContain('ODbL extract')
        ->and($place->source_note)->toContain("Licence confirmed by admin #{$this->admin->id}")
        ->and(Place::query()->publiclyVisible()->count())->toBe(1);
});

it('uses a preview only once and only for the admin who uploaded it', function (): void {
    $token = placePreviewToken($this, placeCsv(',Square Hospital,hospital,23.7530,90.3810,,'));

    $other = User::factory()->admin()->create();
    $this->actingAs($other)->post('/admin/places/import', ['token' => $token])->assertSessionHasErrors('token');
    expect(Place::query()->count())->toBe(0);

    $this->actingAs($this->admin)->post('/admin/places/import', ['token' => $token])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post('/admin/places/import', ['token' => $token])->assertSessionHasErrors('token');
    expect(Place::query()->count())->toBe(1);
});

it('refuses unusable files', function (UploadedFile $file, string $field): void {
    $this->actingAs($this->admin)->post('/admin/places/import/preview', ['file' => $file])->assertSessionHasErrors($field);
})->with([
    'no file' => [fn () => UploadedFile::fake()->createWithContent('empty.csv', ''), 'file'],
    'header only' => [fn () => UploadedFile::fake()->createWithContent('places.csv', "name_en,category,latitude,longitude\n"), 'file'],
    'missing columns' => [fn () => UploadedFile::fake()->createWithContent('places.csv', "name_en,category\nX,school\n"), 'file'],
    'wrong type' => [fn () => UploadedFile::fake()->create('places.pdf', 10, 'application/pdf'), 'file'],
    'binary garbage' => [fn () => UploadedFile::fake()->createWithContent('places.csv', "name_en,category,latitude,longitude\n\xFF\xFE,school,23.7,90.4\n"), 'file'],
]);

it('limits the file size and the number of rows', function (): void {
    $this->actingAs($this->admin)->post('/admin/places/import/preview', ['file' => UploadedFile::fake()->create('big.csv', 600, 'text/csv')])
        ->assertSessionHasErrors('file');

    config(['places.import.max_rows' => 3]);
    $rows = implode("\n", array_map(fn (int $number): string => ",Place {$number},school,23.7,90.4,,", range(1, 4)));

    $this->actingAs($this->admin)->post('/admin/places/import/preview', ['file' => placeCsv($rows)])->assertSessionHasErrors('file');

    $rows = implode("\n", array_map(fn (int $number): string => ",Place {$number},school,23.7,90.4,,", range(1, 3)));
    $this->actingAs($this->admin)->post('/admin/places/import/preview', ['file' => placeCsv($rows)])->assertSessionHasNoErrors();
});

it('accepts a byte order mark, blank lines and extra columns', function (): void {
    $file = UploadedFile::fake()->createWithContent('places.csv', "\xEF\xBB\xBFname_en,category,latitude,longitude,notes\n\nSquare Hospital,hospital,23.753,90.381,ignore me\n");

    $this->actingAs($this->admin)->post('/admin/places/import/preview', ['file' => $file])
        ->assertInertia(fn (AssertableInertia $page) => $page->where('preview.summary.ready', 1));
});
