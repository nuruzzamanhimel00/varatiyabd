<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The application's own landmark database (SRS 7.7 - 7.10): schools,
     * hospitals, markets, stations and so on, searchable as "near <place>".
     * Every row records its source, verification status and update date.
     * Archiving is a status, not a soft delete.
     */
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table): void {
            $table->id();
            $table->string('name_bn', 190)->nullable();
            $table->string('name_en', 190)->nullable();
            $table->string('slug', 190)->unique();
            $table->string('category', 32);
            $table->text('address')->nullable();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();

            $table->string('source', 24)->default('manual');
            $table->text('source_note')->nullable();
            $table->text('submitter_note')->nullable();
            $table->string('status', 16)->default('pending');
            $table->boolean('is_public')->default(true);
            $table->text('rejection_reason')->nullable();

            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['latitude', 'longitude']);
            $table->index(['status', 'category']);
            $table->index(['status', 'is_public']);
            $table->index('name_en');
            $table->index('name_bn');
            $table->index(['submitted_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
    }
};
