<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_batch_id')->constrained('inventory_batches')->restrictOnDelete();

            $table->enum('type', ['stock_in', 'sale_allocation', 'restock', 'adjustment', 'loss']);
            $table->integer('quantity'); // positive for in, negative for out

            // BR-07: every adjustment/loss requires a reason code
            $table->string('reason_code')->nullable();
            $table->text('note')->nullable();

            // Polymorphic reference to the order/return that caused this movement
            $table->nullableMorphs('reference');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_batch_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
