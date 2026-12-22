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
        Schema::create('favourites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'property_id'], 'favourites_user_id_property_id_unique');
        });

        Schema::create('inquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('contact_type', 20);
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();

            $table->index(['seller_id', 'status'], 'inquiries_seller_id_status_index');
            $table->index('buyer_id', 'inquiries_buyer_id_index');
            $table->index('property_id', 'inquiries_property_id_index');
        });

        Schema::create('property_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'property_reports_status_created_at_index');
            $table->index(['property_id', 'status'], 'property_reports_property_id_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_reports');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('favourites');
    }
};
