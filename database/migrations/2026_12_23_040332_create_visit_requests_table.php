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
        Schema::create('visit_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->date('preferred_date');
            $table->string('preferred_time', 5);
            $table->string('message', 1000)->nullable();
            $table->string('buyer_phone', 20)->nullable();
            $table->string('status', 20)->default('pending');
            $table->date('suggested_date')->nullable();
            $table->string('suggested_time', 5)->nullable();
            $table->string('seller_note', 500)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'status'], 'visit_requests_buyer_id_status_index');
            $table->index(['seller_id', 'status'], 'visit_requests_seller_id_status_index');
            $table->index(['property_id', 'buyer_id'], 'visit_requests_property_id_buyer_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visit_requests');
    }
};
