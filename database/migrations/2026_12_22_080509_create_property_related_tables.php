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
        Schema::create('property_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('thumb_path');
            $table->string('webp_path')->nullable();
            $table->string('alt_text')->nullable();
            $table->boolean('is_cover')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'sort_order'], 'property_images_property_id_sort_order_index');
        });

        Schema::create('property_attributes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('definition_id')->constrained('property_attribute_definitions')->cascadeOnDelete();
            $table->text('value');
            $table->timestamps();

            $table->unique(['property_id', 'definition_id'], 'property_attributes_property_id_definition_id_unique');
        });

        Schema::create('property_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->timestamp('created_at')->nullable();

            $table->index(['property_id', 'created_at'], 'property_status_histories_property_id_created_at_index');
        });

        Schema::create('property_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visitor_hash', 64)->nullable();
            $table->timestamp('viewed_at');

            $table->index(['property_id', 'viewed_at'], 'property_views_property_id_viewed_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_views');
        Schema::dropIfExists('property_status_histories');
        Schema::dropIfExists('property_attributes');
        Schema::dropIfExists('property_images');
    }
};
