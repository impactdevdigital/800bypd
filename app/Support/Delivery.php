<?php

namespace App\Support;

use App\Models\Setting;

/** Delivery fees, the box add-on price and the minimum order size, in one place. */
class Delivery
{
    public const LAGOS = 'lagos_flat';
    public const NATIONWIDE = 'nationwide_courier';

    public const LAGOS_FEE = 2500.00;
    public const NATIONWIDE_FEE = 4500.00;
    public const BOX_FEE = 5000.00;

    public static function feeFor(?string $method): float
    {
        return $method === self::NATIONWIDE ? self::NATIONWIDE_FEE : self::LAGOS_FEE;
    }

    /** Minimum number of items per order ("fill your box"), set in Admin > Settings. */
    public static function minItems(): int
    {
        return (int) Setting::get('checkout_min_order_quantity', 3);
    }

    public static function naira(float $amount): string
    {
        return '₦' . number_format($amount);
    }
}
