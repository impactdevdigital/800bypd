<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bundle extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'original_price',
        'image',
        'badge',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function items()
    {
        return $this->hasMany(BundleItem::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'bundle_items')
                    ->withPivot('product_variant_id', 'quantity')
                    ->withTimestamps();
    }

    /**
     * Total number of individual items in this bundle.
     * E.g. 2 puzzles + 1 book + 1 flashcard + 1 colouring book = 5 items.
     * This directly contributes to the "Fill Your Box" item counter.
     */
    public function getTotalItemsCountAttribute(): int
    {
        // A set counts as all its items (the 3-puzzle set is 3 items)
        return (int) $this->items->sum(fn ($item) => $item->item_count);
    }

    public function getFormattedPriceAttribute(): string
    {
        return '₦' . number_format($this->price, 2);
    }

    public function getFormattedOriginalPriceAttribute(): ?string
    {
        return $this->original_price ? '₦' . number_format($this->original_price, 2) : null;
    }

    public function getSavingsPercentageAttribute(): ?int
    {
        if ($this->original_price && $this->original_price > $this->price) {
            return (int) round((($this->original_price - $this->price) / $this->original_price) * 100);
        }
        return null;
    }

    public function getImageUrlAttribute(): string
    {
        if (empty($this->image)) {
            return asset('images/products/placeholder.svg');
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        $cleanPath = ltrim($this->image, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        } elseif (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, 7);
        }

        if (file_exists(public_path('storage/' . $cleanPath)) || file_exists(storage_path('app/public/' . $cleanPath))) {
            return asset('storage/' . $cleanPath);
        }

        $basename = basename($cleanPath);
        if (file_exists(public_path('images/products/' . $basename))) {
            return asset('images/products/' . $basename);
        }

        return asset('storage/' . $cleanPath);
    }
}
