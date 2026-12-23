<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Delivery log of outgoing notification email (SRS 14.5). Stores the subject
 * and type only, never the body or any link, so reset/verification tokens
 * never reach the database. `notification_id` makes retries update one row.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('notification_id')->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient', 190);
            $table->string('type', 60);
            $table->string('subject', 255)->nullable();
            $table->string('locale', 5)->nullable();
            $table->string('status', 10);
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'email_logs_status_created_at_index');
            $table->index('type', 'email_logs_type_index');
            $table->index('recipient', 'email_logs_recipient_index');
            $table->index('created_at', 'email_logs_created_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
