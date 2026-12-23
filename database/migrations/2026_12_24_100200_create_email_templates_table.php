<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin overrides of the built-in email wording (SRS 14.3), one row per
 * notification type. A blank subject/body means the translation files apply.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 60)->unique();
            $table->string('subject_bn', 200)->nullable();
            $table->string('subject_en', 200)->nullable();
            $table->text('body_bn')->nullable();
            $table->text('body_en')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
