<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional scoping of an attribute definition to some subcategories of its
     * category. A definition without rows here applies to the whole category,
     * so every existing definition keeps working unchanged.
     */
    public function up(): void
    {
        Schema::create('property_attribute_definition_subcategory', function (Blueprint $table): void {
            $table->foreignId('definition_id')->constrained('property_attribute_definitions')->cascadeOnDelete();
            $table->foreignId('subcategory_id')->constrained('property_subcategories')->cascadeOnDelete();

            $table->primary(['definition_id', 'subcategory_id']);
        });

        $this->scopeMessAndHostelAttributes();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_attribute_definition_subcategory');
    }

    /**
     * The seat/meal fields were seeded for the whole residential category;
     * limit them to the mess and hostel subcategories (no-op when absent).
     */
    private function scopeMessAndHostelAttributes(): void
    {
        $residentialId = DB::table('property_categories')->where('slug', 'residential')->value('id');

        if ($residentialId === null) {
            return;
        }

        $subcategoryIds = DB::table('property_subcategories')
            ->where('category_id', $residentialId)
            ->whereIn('slug', ['mess', 'hostel'])
            ->pluck('id');

        $definitionIds = DB::table('property_attribute_definitions')
            ->where('category_id', $residentialId)
            ->whereIn('key', ['seat_count', 'meals_included'])
            ->pluck('id');

        foreach ($definitionIds as $definitionId) {
            foreach ($subcategoryIds as $subcategoryId) {
                DB::table('property_attribute_definition_subcategory')->insertOrIgnore([
                    'definition_id' => $definitionId,
                    'subcategory_id' => $subcategoryId,
                ]);
            }
        }
    }
};
