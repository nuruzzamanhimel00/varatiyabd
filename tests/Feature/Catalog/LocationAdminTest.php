<?php

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\Property;
use App\Models\Upazila;
use App\Models\User;
use App\Services\ReferenceData;

if (! function_exists('adminUser')) {
    function adminUser(): User
    {
        return User::factory()->approved()->admin()->create();
    }
}

it('keeps guests, sellers and buyers out of every location route', function (): void {
    $division = Division::factory()->create();

    $requests = [
        ['get', '/admin/locations'],
        ['post', '/admin/locations'],
        ['put', "/admin/locations/division/{$division->id}"],
        ['delete', "/admin/locations/division/{$division->id}"],
        ['patch', "/admin/locations/division/{$division->id}/toggle"],
        ['patch', "/admin/locations/division/{$division->id}/move"],
    ];

    foreach ($requests as [$method, $uri]) {
        $this->{$method}($uri)->assertRedirect('/admin/login');
    }

    foreach (['seller', 'buyer'] as $role) {
        $user = User::factory()->approved()->{$role}()->create();

        foreach ($requests as [$method, $uri]) {
            $this->actingAs($user)->{$method}($uri)->assertForbidden();
        }
    }

    expect(Division::count())->toBe(1);
});

it('rejects unknown levels with a 404', function (): void {
    $this->actingAs(adminUser())->put('/admin/locations/planet/1', [])->assertNotFound();
    $this->delete('/admin/locations/planet/1')->assertNotFound();
});

it('lists divisions first with pagination metadata', function (): void {
    Division::factory()->count(30)->create();

    $this->actingAs(adminUser())->get('/admin/locations')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/locations/index')
            ->where('level', 'division')
            ->where('parent', null)
            ->where('breadcrumb', [])
            ->where('tabs', [])
            ->has('items.data', 25)
            ->where('items.last_page', 2)
            ->has('items.links')
            ->has('items.data.0', fn ($row) => $row->hasAll(['id', 'slug', 'name_bn', 'name_en', 'is_active', 'sort_order', 'children_count', 'properties_count', 'can_delete'])->etc()));
});

it('drills down from division to district to upazila to area with a breadcrumb', function (): void {
    $division = Division::factory()->create();
    $district = District::factory()->create(['division_id' => $division->id]);
    $city = City::factory()->create(['district_id' => $district->id]);
    $upazila = Upazila::factory()->create(['district_id' => $district->id, 'city_id' => $city->id]);
    Area::factory()->count(2)->create(['upazila_id' => $upazila->id]);
    $this->actingAs(adminUser());

    $this->get("/admin/locations?level=district&parent={$division->id}")
        ->assertInertia(fn ($page) => $page
            ->where('level', 'district')
            ->where('parent.id', $division->id)
            ->has('breadcrumb', 1)
            ->where('items.data.0.id', $district->id)
            ->where('items.data.0.children_count', 2));

    $this->get("/admin/locations?level=upazila&parent={$district->id}")
        ->assertInertia(fn ($page) => $page
            ->where('level', 'upazila')
            ->where('tabs', ['city', 'upazila'])
            ->has('breadcrumb', 2)
            ->where('cities.0.id', $city->id)
            ->where('items.data.0.city_id', $city->id)
            ->where('items.data.0.children_count', 2));

    $this->get("/admin/locations?level=city&parent={$district->id}")
        ->assertInertia(fn ($page) => $page->where('level', 'city')->where('items.data.0.id', $city->id)->where('items.data.0.can_delete', false));

    $this->get("/admin/locations?level=area&parent={$upazila->id}")
        ->assertInertia(fn ($page) => $page
            ->where('level', 'area')
            ->has('breadcrumb', 3)
            ->where('breadcrumb.2.level', 'upazila')
            ->has('items.data', 2)
            ->where('cities.0.id', $city->id));
});

it('only lists children of the chosen parent and falls back to divisions for a bad parent', function (): void {
    $district = District::factory()->create();
    $other = District::factory()->create();
    Upazila::factory()->create(['district_id' => $district->id]);
    Upazila::factory()->create(['district_id' => $other->id]);
    $this->actingAs(adminUser());

    $this->get("/admin/locations?level=upazila&parent={$district->id}")->assertInertia(fn ($page) => $page->has('items.data', 1));
    $this->get('/admin/locations?level=upazila&parent=999999')->assertRedirect('/admin/locations');
    $this->get('/admin/locations?level=upazila')->assertRedirect('/admin/locations');
    $this->get('/admin/locations?level=bogus')->assertInertia(fn ($page) => $page->where('level', 'division'));
});

it('creates a division with an auto slug, next order, audit log and fresh cache', function (): void {
    $admin = adminUser();
    Division::factory()->create(['sort_order' => 3]);
    expect(app(ReferenceData::class)->divisions())->toHaveCount(1);

    $this->actingAs($admin)->post('/admin/locations', ['level' => 'division', 'name_bn' => 'রংপুর', 'name_en' => 'Rangpur Division'])
        ->assertRedirect('/admin/locations')
        ->assertSessionHas('success');

    $division = Division::query()->where('name_en', 'Rangpur Division')->firstOrFail();

    expect($division->slug)->toBe('rangpur-division')
        ->and($division->sort_order)->toBe(4)
        ->and($division->is_active)->toBeTrue()
        ->and(app(ReferenceData::class)->divisions())->toHaveCount(2)
        ->and(ActivityLog::where('action', 'location.created')->where('user_id', $admin->id)->count())->toBe(1);
});

it('creates rows at every level under the right parent', function (): void {
    $division = Division::factory()->create();
    $district = District::factory()->create(['division_id' => $division->id]);
    $this->actingAs(adminUser());

    $this->post('/admin/locations', ['level' => 'district', 'parent_id' => $division->id, 'name_bn' => 'জেলা', 'name_en' => 'Test District'])
        ->assertRedirect("/admin/locations?level=district&parent={$division->id}");
    $this->post('/admin/locations', ['level' => 'city', 'parent_id' => $district->id, 'name_bn' => 'শহর', 'name_en' => 'Test City', 'latitude' => '23.8103', 'longitude' => '90.4125']);
    $city = City::where('name_en', 'Test City')->firstOrFail();
    $this->post('/admin/locations', ['level' => 'upazila', 'parent_id' => $district->id, 'name_bn' => 'থানা', 'name_en' => 'Test Thana', 'city_id' => $city->id]);
    $upazila = Upazila::where('name_en', 'Test Thana')->firstOrFail();
    $this->post('/admin/locations', ['level' => 'area', 'parent_id' => $upazila->id, 'name_bn' => 'পাড়া', 'name_en' => 'Test Area', 'city_id' => $city->id, 'latitude' => '23.7', 'longitude' => '90.4']);

    $area = Area::where('name_en', 'Test Area')->firstOrFail();

    expect(District::where('name_en', 'Test District')->value('division_id'))->toBe($division->id)
        ->and($city->district_id)->toBe($district->id)
        ->and($city->latitude)->toBe(23.8103)
        ->and($upazila->district_id)->toBe($district->id)
        ->and($upazila->city_id)->toBe($city->id)
        ->and($area->upazila_id)->toBe($upazila->id)
        ->and($area->city_id)->toBe($city->id)
        ->and($area->longitude)->toBe(90.4)
        ->and(app(ReferenceData::class)->areas($upazila->id))->toHaveCount(1);
});

it('keeps slugs unique per parent only', function (): void {
    $first = District::factory()->create();
    $second = District::factory()->create();
    $upazila = fn (District $district) => ['level' => 'upazila', 'parent_id' => $district->id, 'name_bn' => 'সদর', 'name_en' => 'Sadar'];
    $this->actingAs(adminUser());

    $this->post('/admin/locations', $upazila($first));
    $this->post('/admin/locations', $upazila($first));
    $this->post('/admin/locations', $upazila($second));

    expect(Upazila::where('district_id', $first->id)->pluck('slug')->sort()->values()->all())->toBe(['sadar', 'sadar-2'])
        ->and(Upazila::where('district_id', $second->id)->value('slug'))->toBe('sadar');

    $this->post('/admin/locations', [...$upazila($first), 'slug' => 'sadar'])->assertSessionHasErrors('slug');
    $this->post('/admin/locations', [...$upazila($second), 'name_en' => 'Other', 'slug' => 'sadar'])->assertSessionHasErrors('slug');
    $this->post('/admin/locations', [...$upazila(District::factory()->create()), 'slug' => 'sadar'])->assertSessionHasNoErrors();
});

it('validates location input', function (): void {
    $division = Division::factory()->create();
    $district = District::factory()->create();
    $otherDistrictCity = City::factory()->create();
    $this->actingAs(adminUser());

    $this->post('/admin/locations', [])->assertSessionHasErrors('level');
    $this->post('/admin/locations', ['level' => 'galaxy'])->assertSessionHasErrors('level');
    $this->post('/admin/locations', ['level' => 'division'])->assertSessionHasErrors(['name_bn', 'name_en']);
    $this->post('/admin/locations', ['level' => 'district', 'name_bn' => 'ক', 'name_en' => 'A'])->assertSessionHasErrors('parent_id');
    $this->post('/admin/locations', ['level' => 'district', 'parent_id' => 99999, 'name_bn' => 'ক', 'name_en' => 'A'])->assertSessionHasErrors('parent_id');
    $this->post('/admin/locations', ['level' => 'district', 'parent_id' => $division->id, 'name_bn' => 'ক', 'name_en' => 'A', 'slug' => 'Not OK'])->assertSessionHasErrors('slug');
    $this->post('/admin/locations', ['level' => 'city', 'parent_id' => $district->id, 'name_bn' => 'ক', 'name_en' => 'A', 'latitude' => '40', 'longitude' => '90'])->assertSessionHasErrors('latitude');
    $this->post('/admin/locations', ['level' => 'city', 'parent_id' => $district->id, 'name_bn' => 'ক', 'name_en' => 'A', 'latitude' => '23', 'longitude' => '10'])->assertSessionHasErrors('longitude');
    $this->post('/admin/locations', ['level' => 'city', 'parent_id' => $district->id, 'name_bn' => 'ক', 'name_en' => 'A', 'latitude' => '23'])->assertSessionHasErrors('longitude');
    $this->post('/admin/locations', ['level' => 'city', 'parent_id' => $district->id, 'name_bn' => 'ক', 'name_en' => 'A', 'latitude' => 'north', 'longitude' => '90'])->assertSessionHasErrors('latitude');
    $this->post('/admin/locations', ['level' => 'upazila', 'parent_id' => $district->id, 'name_bn' => 'ক', 'name_en' => 'A', 'city_id' => $otherDistrictCity->id])->assertSessionHasErrors('city_id');

    expect(District::count())->toBe(2)->and(Division::count())->toBe(3)->and(Upazila::count())->toBe(0);
});

it('updates names and optional fields without touching the slug unless sent', function (): void {
    $district = District::factory()->create();
    $upazila = Upazila::factory()->create(['district_id' => $district->id, 'slug' => 'keep', 'name_en' => 'Old']);
    $city = City::factory()->create(['district_id' => $district->id]);
    $this->actingAs(adminUser());

    $this->put("/admin/locations/upazila/{$upazila->id}", ['name_bn' => 'নতুন', 'name_en' => 'New', 'city_id' => $city->id])
        ->assertRedirect("/admin/locations?level=upazila&parent={$district->id}")
        ->assertSessionHas('success');

    expect($upazila->fresh()->slug)->toBe('keep')
        ->and($upazila->fresh()->name_en)->toBe('New')
        ->and($upazila->fresh()->city_id)->toBe($city->id);

    $this->put("/admin/locations/upazila/{$upazila->id}", ['name_bn' => 'নতুন', 'name_en' => 'New', 'slug' => 'renamed'])->assertSessionHasNoErrors();
    expect($upazila->fresh()->slug)->toBe('renamed')->and($upazila->fresh()->city_id)->toBe($city->id);

    $this->put("/admin/locations/upazila/{$upazila->id}", ['name_bn' => 'ক', 'name_en' => 'A', 'city_id' => City::factory()->create()->id])->assertSessionHasErrors('city_id');
    $this->put('/admin/locations/upazila/999999', ['name_bn' => 'ক', 'name_en' => 'A'])->assertNotFound();
    expect(ActivityLog::where('action', 'location.updated')->count())->toBe(2);
});

it('updates city coordinates and clears them again', function (): void {
    $city = City::factory()->create(['latitude' => 23.8, 'longitude' => 90.4]);
    $this->actingAs(adminUser());

    $this->put("/admin/locations/city/{$city->id}", ['name_bn' => $city->name_bn, 'name_en' => $city->name_en, 'latitude' => '22.35', 'longitude' => '91.78'])->assertSessionHasNoErrors();
    expect($city->fresh()->latitude)->toBe(22.35);

    $this->put("/admin/locations/city/{$city->id}", ['name_bn' => $city->name_bn, 'name_en' => $city->name_en, 'latitude' => null, 'longitude' => null])->assertSessionHasNoErrors();
    expect($city->fresh()->latitude)->toBeNull();
});

it('refuses to delete locations that still contain something or are used by listings', function (): void {
    $district = District::factory()->create();
    $city = City::factory()->create(['district_id' => $district->id]);
    $upazila = Upazila::factory()->create(['district_id' => $district->id, 'city_id' => $city->id]);
    $area = Area::factory()->create(['upazila_id' => $upazila->id]);
    $listing = Property::factory()->create(['district_id' => $district->id, 'upazila_id' => $upazila->id, 'area_id' => $area->id]);
    $this->actingAs(adminUser());

    foreach ([
        ['division', $district->division_id],
        ['district', $district->id],
        ['city', $city->id],
        ['upazila', $upazila->id],
        ['area', $area->id],
    ] as [$level, $id]) {
        $this->delete("/admin/locations/{$level}/{$id}")->assertSessionHas('error');
    }

    expect(Division::whereKey($district->division_id)->exists())->toBeTrue()
        ->and(District::whereKey($district->id)->exists())->toBeTrue()
        ->and(City::whereKey($city->id)->exists())->toBeTrue()
        ->and(Upazila::whereKey($upazila->id)->exists())->toBeTrue()
        ->and(Area::whereKey($area->id)->exists())->toBeTrue()
        ->and(ActivityLog::where('action', 'location.deleted')->count())->toBe(0);

    $listing->forceDelete();

    $this->delete("/admin/locations/area/{$area->id}")->assertSessionHas('success');
    expect(Area::whereKey($area->id)->exists())->toBeFalse();
});

it('blocks deleting a location used only by a soft-deleted listing', function (): void {
    $listing = Property::factory()->create();
    $listing->delete();
    $this->actingAs(adminUser());

    $this->delete("/admin/locations/area/{$listing->area_id}")->assertSessionHas('error');

    expect(Area::whereKey($listing->area_id)->exists())->toBeTrue();
});

it('deletes an unused leaf and refreshes the cached lists', function (): void {
    $upazila = Upazila::factory()->create();
    $area = Area::factory()->create(['upazila_id' => $upazila->id]);
    expect(app(ReferenceData::class)->areas($upazila->id))->toHaveCount(1);
    $admin = adminUser();

    $this->actingAs($admin)->delete("/admin/locations/area/{$area->id}")
        ->assertRedirect("/admin/locations?level=area&parent={$upazila->id}");

    expect(Area::count())->toBe(0)
        ->and(app(ReferenceData::class)->areas($upazila->id))->toBe([])
        ->and(ActivityLog::where('action', 'location.deleted')->where('user_id', $admin->id)->count())->toBe(1);
});

it('toggles a location and hides it from reference data', function (): void {
    $division = Division::factory()->create();
    $district = District::factory()->create(['division_id' => $division->id]);
    expect(app(ReferenceData::class)->districts($division->id))->toHaveCount(1);
    $this->actingAs(adminUser());

    $this->patch("/admin/locations/district/{$district->id}/toggle", ['is_active' => false])->assertSessionHas('success');

    expect($district->fresh()->is_active)->toBeFalse()
        ->and(app(ReferenceData::class)->districts($division->id))->toBe([])
        ->and(ActivityLog::where('action', 'location.deactivated')->count())->toBe(1);

    $this->patch("/admin/locations/district/{$district->id}/toggle", ['is_active' => true]);
    expect(app(ReferenceData::class)->districts($division->id))->toHaveCount(1);

    $this->patch("/admin/locations/district/{$district->id}/toggle", [])->assertSessionHasErrors('is_active');
});

it('reorders rows inside their parent only, even when sort orders tie', function (): void {
    $district = District::factory()->create();
    $otherDistrict = District::factory()->create();
    [$a, $b, $c] = Upazila::factory()->count(3)->create(['district_id' => $district->id, 'sort_order' => 0]);
    $outsider = Upazila::factory()->create(['district_id' => $otherDistrict->id, 'sort_order' => 0]);
    $order = fn (): array => Upazila::query()->where('district_id', $district->id)->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
    $this->actingAs(adminUser());

    $this->patch("/admin/locations/upazila/{$c->id}/move", ['direction' => 'up']);
    expect($order())->toBe([$a->id, $c->id, $b->id])
        ->and($outsider->fresh()->sort_order)->toBe(0);

    $this->patch("/admin/locations/upazila/{$a->id}/move", ['direction' => 'down']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->patch("/admin/locations/upazila/{$c->id}/move", ['direction' => 'up']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->patch("/admin/locations/upazila/{$c->id}/move", ['direction' => 'left'])->assertSessionHasErrors('direction');
    expect(ActivityLog::where('action', 'location.reordered')->count())->toBe(2);
});

it('moves divisions among all divisions', function (): void {
    [$a, $b] = Division::factory()->count(2)->create(['sort_order' => 0]);
    $this->actingAs(adminUser())->patch("/admin/locations/division/{$b->id}/move", ['direction' => 'up']);

    expect(Division::query()->orderBy('sort_order')->pluck('id')->all())->toBe([$b->id, $a->id]);
});

it('serves the same admin location page in English', function (): void {
    $this->actingAs(adminUser())->get('/en/admin/locations')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/locations/index')->where('locale', 'en'));
});
