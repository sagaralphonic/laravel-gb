<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();

            $table->string('label')->nullable(); // e.g. Home, Office
            $table->string('contact_name');
            $table->string('contact_phone');

            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('landmark')->nullable();

            // City field kept explicit now so it plugs straight into
            // future multi-city delivery-zone routing (Section 20)
            $table->string('city');
            $table->string('state');
            $table->string('postal_code');
            $table->string('country')->default('India');

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'is_default']);
            $table->index('postal_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
