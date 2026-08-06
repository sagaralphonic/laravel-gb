<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();

            $table->string('batch_code')->unique();
            $table->unsignedInteger('quantity_received');
            $table->unsignedInteger('quantity_available'); // decremented on order allocation

            // BR-02: FIFO allocation depends on received_at
            $table->timestamp('received_at');
            $table->date('expiry_estimate_at')->nullable();

            $table->enum('health_status', ['healthy', 'needs_care', 'not_sellable'])->default('healthy');
            $table->string('source')->nullable(); // supplier/nursery name

            $table->decimal('cost_price', 10, 2)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // FIFO queries filter by variant + health + order by received_at
            $table->index(
                ['product_variant_id', 'health_status', 'received_at'],
                'batches_variant_health_received_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_batches');
    }
};
