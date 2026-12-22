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
        Schema::create('property_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name_bn', 120);
            $table->string('name_en', 120);
            $table->string('slug', 150)->unique();
            $table->string('icon', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('property_subcategories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('property_categories')->restrictOnDelete();
            $table->string('name_bn', 120);
            $table->string('name_en', 120);
            $table->string('slug', 150);
            $table->string('icon', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['category_id', 'slug'], 'property_subcategories_category_id_slug_unique');
        });

        Schema::create('property_attribute_definitions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('property_categories')->cascadeOnDelete();
            $table->string('key', 80);
            $table->string('label_bn', 120);
            $table->string('label_en', 120);
            $table->string('type', 20);
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['category_id', 'key'], 'property_attribute_definitions_category_id_key_unique');
            $table->index('key', 'property_attribute_definitions_key_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_attribute_definitions');
        Schema::dropIfExists('property_subcategories');
        Schema::dropIfExists('property_categories');
    }
};
