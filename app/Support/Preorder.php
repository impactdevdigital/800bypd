<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Shop-wide pre-order mode. When on, every item is sold as a pre-order and
 * is prepared within a set number of working days before it is dispatched.
 * Managed from Admin > Checkout Settings.
 */
class Preorder
{
    protected static ?array $cache = null;

    protected static function load(): array
    {
        if (static::$cache === null) {
            try {
                static::$cache = [
                    'enabled' => (bool) Setting::get('preorder_enabled', true),
                    'days' => max(1, (int) Setting::get('preorder_processing_days', 10)),
                ];
            } catch (\Throwable $e) {
                static::$cache = ['enabled' => true, 'days' => 10];
            }
        }

        return static::$cache;
    }

    public static function enabled(): bool
    {
        return static::load()['enabled'];
    }

    public static function days(): int
    {
        return static::load()['days'];
    }

    /** e.g. "10 working days" */
    public static function window(): string
    {
        $days = static::days();

        return $days . ' working ' . ($days === 1 ? 'day' : 'days');
    }

    /** One-line customer notice. */
    public static function notice(): string
    {
        return 'All items are currently on pre-order: your order is processed within ' . static::window() . ' of payment, then dispatched for delivery.';
    }

    public static function flush(): void
    {
        static::$cache = null;
    }
}
