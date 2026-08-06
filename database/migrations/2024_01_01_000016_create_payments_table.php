<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();

            $table->string('gateway'); // razorpay, stripe, cod
            $table->string('gateway_order_id')->nullable();  // gateway's own order/intent id
            $table->string('gateway_payment_id')->nullable(); // set once payment completes
            $table->string('gateway_signature')->nullable();  // for signature verification

            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('INR');

            $table->enum('status', ['initiated', 'pending', 'paid', 'failed', 'refunded'])->default('initiated');

            // Full gateway response kept for audit/debugging (Section 24 audit logging)
            $table->json('raw_response')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index('gateway_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
