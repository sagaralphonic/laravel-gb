<?php

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description',
        'care_instructions', 'light_requirement', 'watering_frequency',
        'is_pet_safe', 'climate_zone', 'plant_type', 'base_price',
        'is_seasonal', 'season_start', 'season_end', 'is_active',
        'meta_title', 'meta_description',
    ];

    protected $casts = [
        'is_pet_safe' => 'boolean',
        'is_seasonal' => 'boolean',
        'is_active' => 'boolean',
        'base_price' => 'decimal:2',
        'season_start' => 'date',
        'season_end' => 'date',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function averageRating(): float
    {
        return round((float) $this->reviews()->approved()->avg('rating'), 1);
    }

    public function reviewCount(): int
    {
        return $this->reviews()->approved()->count();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * BR-08: seasonal products auto-hide outside their season window.
     */
    public function scopeAvailableNow($query)
    {
        return $query->active()->where(function ($q) {
            $q->where('is_seasonal', false)
                ->orWhere(function ($q2) {
                    $today = Carbon::today();
                    $q2->where('is_seasonal', true)
                        ->whereDate('season_start', '<=', $today)
                        ->whereDate('season_end', '>=', $today);
                });
        });
    }

    public function isInSeason(): bool
    {
        if (! $this->is_seasonal) {
            return true;
        }

        $today = Carbon::today();

        return $this->season_start?->lte($today) && $this->season_end?->gte($today);
    }
}
