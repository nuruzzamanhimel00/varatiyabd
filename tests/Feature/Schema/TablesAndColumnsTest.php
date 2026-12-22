<?php

use Illuminate\Support\Facades\Schema;

it('creates the expected columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();

    foreach ($columns as $column) {
        expect(Schema::hasColumn($table, $column))->toBeTrue("{$table}.{$column} is missing");
    }
})->with([
    'users' => ['users', [
        'phone', 'phone_verified_at', 'status', 'locale', 'bio', 'address', 'avatar_path',
        'admin_verified_at', 'approved_at', 'approved_by', 'status_reason',
    ]],
    'user_roles' => ['user_roles', ['user_id', 'role']],
    'divisions' => ['divisions', ['name_bn', 'name_en', 'slug', 'is_active', 'sort_order']],
    'districts' => ['districts', ['division_id', 'name_bn', 'name_en', 'slug', 'is_active', 'sort_order']],
    'cities' => ['cities', ['district_id', 'name_bn', 'name_en', 'slug', 'latitude', 'longitude', 'is_active', 'sort_order']],
    'upazilas' => ['upazilas', ['district_id', 'city_id', 'name_bn', 'name_en', 'slug', 'is_active', 'sort_order']],
    'areas' => ['areas', ['upazila_id', 'city_id', 'name_bn', 'name_en', 'slug', 'latitude', 'longitude', 'is_active', 'sort_order']],
    'property_categories' => ['property_categories', ['name_bn', 'name_en', 'slug', 'icon', 'is_active', 'sort_order']],
    'property_subcategories' => ['property_subcategories', ['category_id', 'name_bn', 'name_en', 'slug', 'icon', 'is_active', 'sort_order']],
    'property_attribute_definitions' => ['property_attribute_definitions', [
        'category_id', 'key', 'label_bn', 'label_en', 'type', 'options', 'is_required', 'is_filterable', 'sort_order', 'is_active',
    ]],
    'properties' => ['properties', [
        'user_id', 'category_id', 'subcategory_id', 'title', 'slug', 'description', 'size_sqft',
        'monthly_rent', 'advance_rent', 'security_deposit', 'service_charge', 'utility_bill', 'other_charges',
        'rent_type', 'available_from', 'status', 'division_id', 'district_id', 'city_id', 'upazila_id', 'area_id',
        'road_address', 'full_address', 'latitude', 'longitude', 'contact_phone', 'whatsapp_number', 'show_phone',
        'bedrooms', 'bathrooms', 'balcony', 'floor_number', 'total_floors', 'furnishing', 'tenant_type',
        'has_parking', 'has_lift', 'published_at', 'approved_at', 'approved_by', 'expires_at', 'rented_at',
        'rejection_reason', 'views_count', 'deleted_at',
    ]],
    'property_images' => ['property_images', [
        'property_id', 'path', 'thumb_path', 'webp_path', 'alt_text', 'is_cover', 'sort_order', 'width', 'height',
    ]],
    'property_attributes' => ['property_attributes', ['property_id', 'definition_id', 'value']],
    'property_status_histories' => ['property_status_histories', [
        'property_id', 'from_status', 'to_status', 'changed_by', 'note', 'is_internal', 'created_at',
    ]],
    'property_views' => ['property_views', ['property_id', 'user_id', 'visitor_hash', 'viewed_at']],
    'favourites' => ['favourites', ['user_id', 'property_id']],
    'inquiries' => ['inquiries', [
        'property_id', 'buyer_id', 'seller_id', 'contact_type', 'message', 'status', 'contacted_at', 'viewed_at',
    ]],
    'property_reports' => ['property_reports', [
        'property_id', 'reporter_id', 'reason', 'details', 'status', 'handled_by', 'resolved_at', 'resolution_note',
    ]],
    'activity_logs' => ['activity_logs', [
        'user_id', 'action', 'subject_type', 'subject_id', 'properties', 'ip_address', 'user_agent', 'created_at',
    ]],
    'notifications' => ['notifications', ['id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'read_at']],
]);

it('keeps money columns as integers and never decimals', function () {
    foreach (['monthly_rent', 'advance_rent', 'security_deposit', 'service_charge', 'utility_bill', 'other_charges'] as $column) {
        expect(Schema::getColumnType('properties', $column))->toBeIn(['integer', 'int', 'bigint']);
    }
});

it('names the property indexes explicitly', function () {
    $indexes = collect(Schema::getIndexes('properties'))->pluck('name')->all();

    expect($indexes)->toContain(
        'properties_status_expires_at_index',
        'properties_latitude_longitude_index',
        'properties_category_id_status_index',
        'properties_district_id_area_id_index',
        'properties_monthly_rent_index',
        'properties_user_id_index',
        'properties_published_at_index',
    );
});

it('rolls every migration back and forward again', function () {
    // The test database is migrated in one batch, so this reverts every migration.
    $this->artisan('migrate:rollback')->assertSuccessful();

    expect(Schema::hasTable('properties'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'phone'))->toBeFalse();

    $this->artisan('migrate')->assertSuccessful();

    expect(Schema::hasTable('properties'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'phone'))->toBeTrue();
});
