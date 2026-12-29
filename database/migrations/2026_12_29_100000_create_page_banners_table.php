<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What an admin changed on the banner of a public page. A page without a row shows the
     * built-in text and drawing. Text is plain text (never HTML), as `{bn, en}`.
     */
    public function up(): void
    {
        Schema::create('page_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 30)->unique();
            $table->boolean('is_visible')->default(true);
            $table->json('title')->nullable();
            $table->json('subtitle')->nullable();
            $table->string('art', 30)->nullable();
            $table->string('image', 80)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_banners');
    }
};
