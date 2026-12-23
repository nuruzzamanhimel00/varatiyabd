<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin-editable information pages. A `static` row overrides the text of a
     * built-in page (terms, privacy, ...); a `custom` row is a new page served
     * at /p/{slug}. Content is structured plain text (never HTML), stored as
     * JSON in the shape {sections: [{heading, paragraphs, items, steps}], faqs: [{question, answer}]}.
     */
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('kind', 10)->default('custom');
            $table->string('status', 12)->default('draft');
            $table->timestamp('published_at')->nullable();

            $table->string('title_bn', 190)->nullable();
            $table->string('title_en', 190)->nullable();
            $table->text('lead_bn')->nullable();
            $table->text('lead_en')->nullable();
            $table->json('content_bn')->nullable();
            $table->json('content_en')->nullable();

            $table->string('seo_title_bn', 190)->nullable();
            $table->string('seo_title_en', 190)->nullable();
            $table->string('seo_description_bn', 320)->nullable();
            $table->string('seo_description_en', 320)->nullable();
            $table->string('og_image_path', 190)->nullable();

            $table->boolean('show_in_footer')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_legal_draft')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['show_in_footer', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_pages');
    }
};
