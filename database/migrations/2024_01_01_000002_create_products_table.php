<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->longText('care_instructions')->nullable();

            // Plant-specific attributes (FR-17)
            $table->enum('light_requirement', ['low', 'medium', 'bright_indirect', 'full_sun'])->nullable();
            $table->enum('watering_frequency', ['low', 'medium', 'high'])->nullable();
            $table->boolean('is_pet_safe')->default(false);
            $table->string('climate_zone')->nullable();
            $table->string('plant_type')->nullable(); // indoor, outdoor, succulent, flowering, etc.

            // Base pricing (variants override this — see product_variants)
            $table->decimal('base_price', 10, 2);

            // Seasonal availability (BR-08)
            $table->boolean('is_seasonal')->default(false);
            $table->date('season_start')->nullable();
            $table->date('season_end')->nullable();

            $table->boolean('is_active')->default(true);

            // SEO (Section 26)
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();

            $table->timestamps();
            $table->softDeletes(); // FR-31: no hard deletes

            $table->index(['is_active', 'category_id']);
            $table->index(['is_seasonal', 'season_start', 'season_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
