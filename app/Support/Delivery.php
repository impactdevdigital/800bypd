<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Delivery fees, the box add-on price and the minimum order size, in one place.
 * The delivery fees and minimum are set in Admin > Checkout Settings.
 */
class Delivery
{
    public const LAGOS = 'lagos_flat';
    public const NATIONWIDE = 'nationwide_courier';

    public const DEFAULT_LAGOS_FEE = 2500;
    public const DEFAULT_NATIONWIDE_FEE = 4500;
    public const BOX_FEE = 5000.00;

    /** Values read once per request. */
    protected static array $cache = [];

    public static function lagosFee(): float
    {
        return static::remember('delivery_fee_lagos', fn () => (float) Setting::get('delivery_fee_lagos', self::DEFAULT_LAGOS_FEE));
    }

    public static function nationwideFee(): float
    {
        return static::remember('delivery_fee_nationwide', fn () => (float) Setting::get('delivery_fee_nationwide', self::DEFAULT_NATIONWIDE_FEE));
    }

    public static function feeFor(?string $method): float
    {
        return $method === self::NATIONWIDE ? static::nationwideFee() : static::lagosFee();
    }

    /** Minimum number of items per order ("fill your box"). */
    public static function minItems(): int
    {
        return static::remember('checkout_min_order_quantity', fn () => (int) Setting::get('checkout_min_order_quantity', 3));
    }

    public static function naira(float $amount): string
    {
        return '₦' . number_format($amount);
    }

    public static function flush(): void
    {
        static::$cache = [];
    }

    protected static function remember(string $key, \Closure $load)
    {
        return static::$cache[$key] ??= $load();
    }
}
