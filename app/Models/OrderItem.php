<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'bundle_id',
        'product_name',
        'variation_name',
        'bundle_details',
        'price',
        'quantity',
    ];

    public function order() {
        return $this->belongsTo(Order::class);
    }

    public function product() {
        return $this->belongsTo(Product::class);
    }

    public function bundle() {
        return $this->belongsTo(Bundle::class);
    }

    public function getFormattedPriceAttribute() {
        return '₦' . number_format($this->price, 2);
    }

    public function getFormattedTotalAttribute() {
        return '₦' . number_format($this->price * $this->quantity, 2);
    }

    /**
     * Which version of a bundle was ordered (e.g. "6-Piece Puzzles + Small Cards"),
     * as saved with the order, falling back to the bundle's current label.
     */
    public function getVersionLabelAttribute(): ?string
    {
        return $this->variation_name ?: $this->bundle?->badge;
    }

    /**
     * The items inside an ordered bundle, one per line, as saved with the order
     * (falls back to the bundle's current contents for older orders).
     */
    public function getBundleContentsAttribute(): array
    {
        if (!$this->bundle_id) {
            return [];
        }

        if ($this->bundle_details) {
            return preg_split('/,\s+(?=\d+x\s)/', $this->bundle_details);
        }

        return $this->bundle?->items->map(fn ($i) => "{$i->quantity}x {$i->display_name}")->all() ?? [];
    }
}
