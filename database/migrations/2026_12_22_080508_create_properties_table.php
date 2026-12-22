<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained('property_categories')->restrictOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('property_subcategories')->nullOnDelete();

            $table->string('title', 160);
            $table->string('slug', 190)->unique();
            $table->text('description');
            $table->unsignedInteger('size_sqft')->nullable();

            $table->unsignedInteger('monthly_rent');
            $table->unsignedInteger('advance_rent')->nullable();
            $table->unsignedInteger('security_deposit')->nullable();
            $table->unsignedInteger('service_charge')->nullable();
            $table->unsignedInteger('utility_bill')->nullable();
            $table->unsignedInteger('other_charges')->nullable();
            $table->string('rent_type', 20)->default('monthly');
            $table->date('available_from')->nullable();
            $table->string('status', 30)->default('draft');

            $table->foreignId('division_id')->constrained()->restrictOnDelete();
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('road_address')->nullable();
            $table->text('full_address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->string('contact_phone', 20)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->boolean('show_phone')->default(true);

            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedTinyInteger('balcony')->nullable();
            $table->unsignedSmallInteger('floor_number')->nullable();
            $table->unsignedSmallInteger('total_floors')->nullable();
            $table->string('furnishing', 20)->nullable();
            $table->string('tenant_type', 20)->nullable();
            $table->boolean('has_parking')->default(false);
            $table->boolean('has_lift')->default(false);

            $table->timestamp('published_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('rented_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedInteger('views_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'expires_at'], 'properties_status_expires_at_index');
            $table->index(['latitude', 'longitude'], 'properties_latitude_longitude_index');
            $table->index(['category_id', 'status'], 'properties_category_id_status_index');
            $table->index(['district_id', 'area_id'], 'properties_district_id_area_id_index');
            $table->index('monthly_rent', 'properties_monthly_rent_index');
            $table->index('user_id', 'properties_user_id_index');
            $table->index('published_at', 'properties_published_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
