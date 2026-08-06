<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();

            // Links back to the specific delivered order item that makes
            // this a "verified purchase" — null would mean unverified,
            // though Phase 1 only allows verified reviews (see ReviewService).
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();

            $table->unsignedTinyInteger('rating'); // 1–5
            $table->string('title')->nullable();
            $table->text('comment')->nullable();

            // Moderation queue — reviews don't show publicly until approved.
            $table->boolean('is_approved')->default(false);
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // One review per customer per product — they can edit it,
            // not spam multiple reviews for the same product.
            $table->unique(['product_id', 'customer_id']);
            $table->index(['product_id', 'is_approved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
