<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Order\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id', 'customer_id', 'order_item_id',
        'rating', 'title', 'comment', 'is_approved', 'approved_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function isVerifiedPurchase(): bool
    {
        return $this->order_item_id !== null;
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }
}
