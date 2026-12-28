<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartSession extends Model
{
    protected $fillable = [
        'session_hash', 'user_id', 'items', 'item_count', 'subtotal', 'fingerprint',
        'order_id', 'converted_at', 'last_activity_at',
    ];

    protected $casts = [
        'items' => 'array',
        'converted_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
