<?php

use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\User;
use App\Services\ReferenceData;

if (! function_exists('adminUser')) {
    function adminUser(): User
    {
        return User::factory()->approved()->admin()->create();
    }
}

it('keeps guests, sellers and buyers out of every category route', function (): void {
    $category = PropertyCategory::factory()->create();
    $sub = PropertySubcategory::factory()->create(['category_id' => $category->id]);
    $attribute = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id]);

    $requests = [
        ['get', '/admin/property-categories'],
        ['get', "/admin/property-categories/{$category->id}"],
        ['post', '/admin/property-categories'],
        ['put', "/admin/property-categories/{$category->id}"],
        ['delete', "/admin/property-categories/{$category->id}"],
        ['patch', "/admin/property-categories/{$category->id}/toggle"],
        ['patch', "/admin/property-categories/{$category->id}/move"],
        ['post', "/admin/property-categories/{$category->id}/subcategories"],
        ['put', "/admin/property-categories/{$category->id}/subcategories/{$sub->id}"],
        ['delete', "/admin/property-categories/{$category->id}/subcategories/{$sub->id}"],
        ['post', "/admin/property-categories/{$category->id}/attributes"],
        ['delete', "/admin/property-categories/{$category->id}/attributes/{$attribute->id}"],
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

    expect(PropertyCategory::count())->toBe(1);
});

it('sends admins who are not approved to the status screen', function (): void {
    $admin = User::factory()->suspended()->admin()->create();

    $this->actingAs($admin)->get('/admin/property-categories')->assertRedirect('/account/status');
});

it('lists categories with counts, ordered, and paginates', function (): void {
    $first = PropertyCategory::factory()->create(['sort_order' => 2]);
    $second = PropertyCategory::factory()->create(['sort_order' => 1]);
    PropertySubcategory::factory()->count(2)->create(['category_id' => $first->id]);

    $this->actingAs(adminUser())->get('/admin/property-categories')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/categories/index')
            ->has('categories.data', 2)
            ->where('categories.data.0.id', $second->id)
            ->where('categories.data.1.subcategories_count', 2)
            ->has('categories.links'));

    PropertyCategory::factory()->count(25)->create();

    $this->actingAs(adminUser())->get('/admin/property-categories')
        ->assertInertia(fn ($page) => $page->has('categories.data', 20)->where('categories.last_page', 2));
});

it('shows a category with its subcategories and attributes including inactive ones', function (): void {
    $category = PropertyCategory::factory()->create();
    PropertySubcategory::factory()->create(['category_id' => $category->id]);
    PropertySubcategory::factory()->inactive()->create(['category_id' => $category->id]);
    PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'type' => 'text']);
    PropertyCategory::factory()->create();

    $this->actingAs(adminUser())->get("/admin/property-categories/{$category->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/categories/show')
            ->where('category.id', $category->id)
            ->has('subcategories', 2)
            ->has('attributes', 1));
});

it('renders the same admin pages in English', function (): void {
    $this->actingAs(adminUser())->get('/en/admin/property-categories')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/categories/index')->where('locale', 'en'));
});

it('creates a category with an auto slug, next sort order, audit log and fresh cache', function (): void {
    $admin = adminUser();
    PropertyCategory::factory()->create(['sort_order' => 4]);
    $reference = app(ReferenceData::class);
    expect($reference->categories())->toHaveCount(1);

    $response = $this->actingAs($admin)->post('/admin/property-categories', [
        'name_bn' => 'গ্যারেজ',
        'name_en' => 'Garage Space',
        'icon' => 'Car',
    ]);

    $category = PropertyCategory::query()->where('name_en', 'Garage Space')->firstOrFail();

    $response->assertRedirect("/admin/property-categories/{$category->id}")->assertSessionHas('success');
    expect($category->slug)->toBe('garage-space')
        ->and($category->sort_order)->toBe(5)
        ->and($category->is_active)->toBeTrue()
        ->and($reference->categories())->toHaveCount(2)
        ->and(ActivityLog::where('action', 'category.created')->where('user_id', $admin->id)->count())->toBe(1);
});

it('adds a numeric suffix when the generated slug already exists', function (): void {
    PropertyCategory::factory()->create(['slug' => 'garage']);

    $this->actingAs(adminUser())->post('/admin/property-categories', ['name_bn' => 'গ্যারেজ', 'name_en' => 'Garage']);

    expect(PropertyCategory::where('name_en', 'Garage')->value('slug'))->toBe('garage-2');
});

it('validates category input', function (): void {
    PropertyCategory::factory()->create(['slug' => 'taken']);

    $this->actingAs(adminUser())->post('/admin/property-categories', [])
        ->assertSessionHasErrors(['name_bn', 'name_en']);

    $this->post('/admin/property-categories', ['name_bn' => 'ক', 'name_en' => 'A', 'slug' => 'taken'])
        ->assertSessionHasErrors('slug');
    $this->post('/admin/property-categories', ['name_bn' => 'ক', 'name_en' => 'A', 'slug' => 'Bad Slug'])
        ->assertSessionHasErrors('slug');
    $this->post('/admin/property-categories', ['name_bn' => 'ক', 'name_en' => 'A', 'icon' => '<script>'])
        ->assertSessionHasErrors('icon');
    $this->post('/admin/property-categories', ['name_bn' => str_repeat('ক', 121), 'name_en' => 'A'])
        ->assertSessionHasErrors('name_bn');

    expect(PropertyCategory::count())->toBe(1);
});

it('updates names without touching the slug unless one is sent', function (): void {
    $category = PropertyCategory::factory()->create(['slug' => 'keep-me', 'name_en' => 'Old']);
    $admin = adminUser();

    $this->actingAs($admin)->put("/admin/property-categories/{$category->id}", ['name_bn' => 'নতুন', 'name_en' => 'New'])
        ->assertSessionHas('success');

    expect($category->fresh()->slug)->toBe('keep-me')->and($category->fresh()->name_en)->toBe('New');

    $this->put("/admin/property-categories/{$category->id}", ['name_bn' => 'নতুন', 'name_en' => 'New', 'slug' => 'renamed'])
        ->assertSessionHasNoErrors();

    expect($category->fresh()->slug)->toBe('renamed')
        ->and(ActivityLog::where('action', 'category.updated')->count())->toBe(2);
});

it('lets a category keep its own slug and refuses another category slug on update', function (): void {
    $category = PropertyCategory::factory()->create(['slug' => 'mine']);
    PropertyCategory::factory()->create(['slug' => 'theirs']);

    $this->actingAs(adminUser())
        ->put("/admin/property-categories/{$category->id}", ['name_bn' => 'ক', 'name_en' => 'A', 'slug' => 'mine'])
        ->assertSessionHasNoErrors();
    $this->put("/admin/property-categories/{$category->id}", ['name_bn' => 'ক', 'name_en' => 'A', 'slug' => 'theirs'])
        ->assertSessionHasErrors('slug');
});

it('refuses to delete a category that has subcategories or listings', function (): void {
    $withSub = PropertyCategory::factory()->create();
    PropertySubcategory::factory()->create(['category_id' => $withSub->id]);
    $withListing = PropertyCategory::factory()->create();
    Property::factory()->create(['category_id' => $withListing->id]);

    $this->actingAs(adminUser())->delete("/admin/property-categories/{$withSub->id}")->assertSessionHas('error');
    $this->delete("/admin/property-categories/{$withListing->id}")->assertSessionHas('error');

    expect(PropertyCategory::count())->toBe(2)
        ->and(ActivityLog::where('action', 'category.deleted')->count())->toBe(0);
});

it('deletes an unused category together with its unused attribute definitions', function (): void {
    $category = PropertyCategory::factory()->create();
    PropertyAttributeDefinition::factory()->create(['category_id' => $category->id]);
    $admin = adminUser();
    expect(app(ReferenceData::class)->categories())->toHaveCount(1);

    $this->actingAs($admin)->delete("/admin/property-categories/{$category->id}")
        ->assertRedirect('/admin/property-categories')
        ->assertSessionHas('success');

    expect(PropertyCategory::count())->toBe(0)
        ->and(PropertyAttributeDefinition::count())->toBe(0)
        ->and(app(ReferenceData::class)->categories())->toBe([])
        ->and(ActivityLog::where('action', 'category.deleted')->count())->toBe(1);
});

it('refuses to delete a category whose attributes hold listing values', function (): void {
    $category = PropertyCategory::factory()->create();
    $definition = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id]);
    PropertyAttribute::factory()->create(['definition_id' => $definition->id, 'property_id' => Property::factory()]);

    $this->actingAs(adminUser())->delete("/admin/property-categories/{$category->id}")->assertSessionHas('error');

    expect(PropertyCategory::whereKey($category->id)->exists())->toBeTrue();
});

it('toggles a category, logs it, and hides it from reference data', function (): void {
    $category = PropertyCategory::factory()->create();
    $admin = adminUser();
    expect(app(ReferenceData::class)->categories())->toHaveCount(1);

    $this->actingAs($admin)->patch("/admin/property-categories/{$category->id}/toggle", ['is_active' => false])
        ->assertSessionHas('success');

    expect($category->fresh()->is_active)->toBeFalse()
        ->and(app(ReferenceData::class)->categories())->toBe([])
        ->and(ActivityLog::where('action', 'category.deactivated')->count())->toBe(1);

    $this->patch("/admin/property-categories/{$category->id}/toggle", ['is_active' => true]);

    expect($category->fresh()->is_active)->toBeTrue()
        ->and(ActivityLog::where('action', 'category.activated')->count())->toBe(1);

    $this->patch("/admin/property-categories/{$category->id}/toggle", [])->assertSessionHasErrors('is_active');
});

it('reorders categories up and down, even when sort orders tie', function (): void {
    [$a, $b, $c] = PropertyCategory::factory()->count(3)->create(['sort_order' => 0]);
    $order = fn (): array => PropertyCategory::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
    $admin = adminUser();

    $this->actingAs($admin)->patch("/admin/property-categories/{$c->id}/move", ['direction' => 'up']);
    expect($order())->toBe([$a->id, $c->id, $b->id]);

    $this->patch("/admin/property-categories/{$a->id}/move", ['direction' => 'down']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->patch("/admin/property-categories/{$c->id}/move", ['direction' => 'up']);
    expect($order())->toBe([$c->id, $a->id, $b->id]);

    $this->patch("/admin/property-categories/{$c->id}/move", ['direction' => 'sideways'])->assertSessionHasErrors('direction');
});

it('manages subcategories nested under a category', function (): void {
    $category = PropertyCategory::factory()->create();
    $other = PropertyCategory::factory()->create();
    $admin = adminUser();
    $base = "/admin/property-categories/{$category->id}/subcategories";

    $this->actingAs($admin)->post($base, ['name_bn' => 'দোকান', 'name_en' => 'Shop'])->assertSessionHas('success');
    $this->post($base, ['name_bn' => 'দোকান ২', 'name_en' => 'Shop 2', 'slug' => 'shop-two']);
    $this->post("/admin/property-categories/{$other->id}/subcategories", ['name_bn' => 'দোকান', 'name_en' => 'Shop']);

    $shop = PropertySubcategory::where('category_id', $category->id)->where('name_en', 'Shop')->firstOrFail();
    $shopTwo = PropertySubcategory::where('slug', 'shop-two')->firstOrFail();

    expect($shop->slug)->toBe('shop')
        ->and($shop->sort_order)->toBe(1)
        ->and($shopTwo->sort_order)->toBe(2)
        ->and(PropertySubcategory::where('slug', 'shop')->count())->toBe(2);

    $this->post($base, ['name_bn' => 'ক', 'name_en' => 'X', 'slug' => 'shop'])->assertSessionHasErrors('slug');
    $this->post($base, [])->assertSessionHasErrors(['name_bn', 'name_en']);

    $this->put("{$base}/{$shop->id}", ['name_bn' => 'শোরুম', 'name_en' => 'Showroom'])->assertSessionHas('success');
    expect($shop->fresh()->name_en)->toBe('Showroom')->and($shop->fresh()->slug)->toBe('shop');

    $this->patch("{$base}/{$shopTwo->id}/move", ['direction' => 'up']);
    expect($shopTwo->fresh()->sort_order)->toBe(1)->and($shop->fresh()->sort_order)->toBe(2);

    $this->patch("{$base}/{$shop->id}/toggle", ['is_active' => false]);
    expect($shop->fresh()->is_active)->toBeFalse()
        ->and(collect(collect(app(ReferenceData::class)->categories())->firstWhere('id', $category->id)['subcategories'])->pluck('id')->all())->toBe([$shopTwo->id]);

    $this->delete("{$base}/{$shop->id}")->assertSessionHas('success');
    expect(PropertySubcategory::whereKey($shop->id)->exists())->toBeFalse()
        ->and(ActivityLog::whereIn('action', ['subcategory.created', 'subcategory.updated', 'subcategory.reordered', 'subcategory.deactivated', 'subcategory.deleted'])->count())->toBeGreaterThanOrEqual(7);
});

it('refuses to delete a subcategory used by a listing and rejects foreign subcategories', function (): void {
    $category = PropertyCategory::factory()->create();
    $other = PropertyCategory::factory()->create();
    $used = PropertySubcategory::factory()->create(['category_id' => $category->id]);
    Property::factory()->create(['category_id' => $category->id, 'subcategory_id' => $used->id]);
    $admin = adminUser();

    $this->actingAs($admin)->delete("/admin/property-categories/{$category->id}/subcategories/{$used->id}")
        ->assertSessionHas('error');
    expect(PropertySubcategory::whereKey($used->id)->exists())->toBeTrue();

    $this->delete("/admin/property-categories/{$other->id}/subcategories/{$used->id}")->assertNotFound();
    $this->put("/admin/property-categories/{$other->id}/subcategories/{$used->id}", ['name_bn' => 'ক', 'name_en' => 'A'])->assertNotFound();
    $this->patch("/admin/property-categories/{$other->id}/subcategories/{$used->id}/toggle", ['is_active' => false])->assertNotFound();
    $this->patch("/admin/property-categories/{$other->id}/subcategories/{$used->id}/move", ['direction' => 'up'])->assertNotFound();
});

it('creates attribute definitions of every supported type', function (): void {
    $category = PropertyCategory::factory()->create();
    $admin = adminUser();
    $base = "/admin/property-categories/{$category->id}/attributes";

    $this->actingAs($admin)->post($base, ['key' => 'generator', 'label_bn' => 'জেনারেটর', 'label_en' => 'Generator', 'type' => 'boolean', 'is_filterable' => true])
        ->assertSessionHasNoErrors();
    $this->post($base, ['key' => 'seat_count', 'label_bn' => 'সিট', 'label_en' => 'Seats', 'type' => 'number', 'is_required' => true]);
    $this->post($base, ['key' => 'notes', 'label_bn' => 'মন্তব্য', 'label_en' => 'Notes', 'type' => 'text']);
    $this->post($base, [
        'key' => 'facing', 'label_bn' => 'দিক', 'label_en' => 'Facing', 'type' => 'select',
        'options' => [
            ['value' => 'east', 'label_bn' => 'পূর্ব', 'label_en' => 'East'],
            ['value' => 'west', 'label_bn' => 'পশ্চিম', 'label_en' => 'West'],
        ],
    ])->assertSessionHasNoErrors();

    $facing = PropertyAttributeDefinition::where('key', 'facing')->firstOrFail();

    expect(PropertyAttributeDefinition::where('category_id', $category->id)->count())->toBe(4)
        ->and($facing->options)->toBe([
            ['value' => 'east', 'label_bn' => 'পূর্ব', 'label_en' => 'East'],
            ['value' => 'west', 'label_bn' => 'পশ্চিম', 'label_en' => 'West'],
        ])
        ->and($facing->sort_order)->toBe(4)
        ->and(PropertyAttributeDefinition::where('key', 'generator')->first()?->is_filterable)->toBeTrue()
        ->and(PropertyAttributeDefinition::where('key', 'seat_count')->first()?->is_required)->toBeTrue()
        ->and(PropertyAttributeDefinition::where('key', 'notes')->first()?->options)->toBeNull()
        ->and(ActivityLog::where('action', 'attribute.created')->count())->toBe(4)
        ->and(app(ReferenceData::class)->categories()[0]['attributes'])->toHaveCount(4);
});

it('validates attribute definitions', function (): void {
    $category = PropertyCategory::factory()->create();
    PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'key' => 'existing']);
    $otherCategory = PropertyCategory::factory()->create();
    $base = "/admin/property-categories/{$category->id}/attributes";
    $valid = ['key' => 'new_key', 'label_bn' => 'ক', 'label_en' => 'A', 'type' => 'text'];

    $this->actingAs(adminUser())->post($base, [])->assertSessionHasErrors(['key', 'label_bn', 'label_en', 'type']);
    $this->post($base, [...$valid, 'type' => 'integer'])->assertSessionHasErrors('type');
    $this->post($base, [...$valid, 'type' => 'date'])->assertSessionHasErrors('type');
    $this->post($base, [...$valid, 'key' => 'Bad Key'])->assertSessionHasErrors('key');
    $this->post($base, [...$valid, 'key' => 'existing'])->assertSessionHasErrors('key');
    $this->post($base, [...$valid, 'type' => 'select'])->assertSessionHasErrors('options');
    $this->post($base, [...$valid, 'type' => 'select', 'options' => [['value' => 'a', 'label_bn' => 'ক']]])
        ->assertSessionHasErrors(['options.0.label_en']);
    $this->post($base, [...$valid, 'type' => 'select', 'options' => [
        ['value' => 'a', 'label_bn' => 'ক', 'label_en' => 'A'],
        ['value' => 'a', 'label_bn' => 'খ', 'label_en' => 'B'],
    ]])->assertSessionHasErrors(['options.0.value', 'options.1.value']);
    $this->post($base, [...$valid, 'options' => [['value' => 'a', 'label_bn' => 'ক', 'label_en' => 'A']]])
        ->assertSessionHasErrors();

    foreach (['bedrooms', 'bathrooms', 'furnishing', 'has_parking', 'has_lift', 'floor_number', 'size_sqft', 'monthly_rent', 'advance_rent'] as $reserved) {
        $this->post($base, [...$valid, 'key' => $reserved])->assertSessionHasErrors('key');
    }

    $this->post("/admin/property-categories/{$otherCategory->id}/attributes", [...$valid, 'key' => 'existing'])
        ->assertSessionHasNoErrors();

    expect(PropertyAttributeDefinition::count())->toBe(2);
});

it('updates, toggles, reorders and deletes attribute definitions', function (): void {
    $category = PropertyCategory::factory()->create();
    $other = PropertyCategory::factory()->create();
    $first = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'key' => 'first', 'type' => 'select', 'options' => [['value' => 'a', 'label_bn' => 'ক', 'label_en' => 'A']], 'sort_order' => 1]);
    $second = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'key' => 'second', 'type' => 'text', 'sort_order' => 2]);
    $base = "/admin/property-categories/{$category->id}/attributes";

    $this->actingAs(adminUser())->put("{$base}/{$first->id}", ['label_bn' => 'নতুন', 'label_en' => 'Renamed', 'type' => 'text'])
        ->assertSessionHasNoErrors();
    expect($first->fresh()->label_en)->toBe('Renamed')->and($first->fresh()->type)->toBe('text')->and($first->fresh()->options)->toBeNull();

    $this->put("{$base}/{$first->id}", ['key' => 'changed', 'label_bn' => 'ক', 'label_en' => 'A', 'type' => 'text'])
        ->assertSessionHasErrors('key');
    expect($first->fresh()->key)->toBe('first');

    $this->patch("{$base}/{$second->id}/move", ['direction' => 'up']);
    expect($second->fresh()->sort_order)->toBe(1)->and($first->fresh()->sort_order)->toBe(2);

    $this->patch("{$base}/{$second->id}/toggle", ['is_active' => false]);
    expect($second->fresh()->is_active)->toBeFalse();

    $this->delete("/admin/property-categories/{$other->id}/attributes/{$second->id}")->assertNotFound();

    $this->delete("{$base}/{$second->id}")->assertSessionHas('success');
    expect(PropertyAttributeDefinition::whereKey($second->id)->exists())->toBeFalse();
});

it('refuses to delete an attribute definition that has listing values', function (): void {
    $category = PropertyCategory::factory()->create();
    $definition = PropertyAttributeDefinition::factory()->create(['category_id' => $category->id]);
    PropertyAttribute::factory()->create(['definition_id' => $definition->id, 'property_id' => Property::factory()]);

    $this->actingAs(adminUser())->delete("/admin/property-categories/{$category->id}/attributes/{$definition->id}")
        ->assertSessionHas('error');

    expect(PropertyAttributeDefinition::whereKey($definition->id)->exists())->toBeTrue();
});

it('keeps English admins in English after a write', function (): void {
    $this->actingAs(adminUser())->get('/en/admin/property-categories')->assertOk();

    $response = $this->post('/admin/property-categories', ['name_bn' => 'গ্যারেজ', 'name_en' => 'Garage']);

    $category = PropertyCategory::where('name_en', 'Garage')->firstOrFail();

    $response->assertRedirect("/en/admin/property-categories/{$category->id}");
    expect(session('success'))->toBe('Category created.');
});

it('writes flash messages in Bangla by default', function (): void {
    $this->actingAs(adminUser())->post('/admin/property-categories', ['name_bn' => 'গ্যারেজ', 'name_en' => 'Garage']);

    expect(session('success'))->toBe('বিভাগ তৈরি হয়েছে।');
});
