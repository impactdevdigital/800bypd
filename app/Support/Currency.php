<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Approximate prices in other currencies, for visitors abroad.
 * Customers always pay in naira; the rates are set in Admin > Checkout Settings.
 */
class Currency
{
    /** Naira per 1 unit of each currency (starting values, the admin keeps them current). */
    public const DEFAULT_RATES = ['USD' => 1540, 'GBP' => 1960, 'EUR' => 1670];

    public const SYMBOLS = ['NGN' => '₦', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];

    public const NAMES = ['NGN' => 'Naira (₦)', 'USD' => 'US Dollars ($)', 'GBP' => 'British Pounds (£)', 'EUR' => 'Euros (€)'];

    protected static ?array $rates = null;

    public static function enabled(): bool
    {
        return (bool) Setting::get('currency_display_enabled', true);
    }

    /** @return array<string, float> naira per unit */
    public static function rates(): array
    {
        if (static::$rates === null) {
            $saved = Setting::get('currency_rates');
            $saved = is_array($saved) ? $saved : [];
            static::$rates = [];
            foreach (self::DEFAULT_RATES as $code => $default) {
                $rate = (float) ($saved[$code] ?? $default);
                static::$rates[$code] = $rate > 0 ? $rate : (float) $default;
            }
        }

        return static::$rates;
    }

    /** Multipliers from naira, for the browser: price_in_currency = naira * multiplier. */
    public static function multipliers(): array
    {
        $m = ['NGN' => 1];
        foreach (static::rates() as $code => $nairaPerUnit) {
            $m[$code] = 1 / $nairaPerUnit;
        }

        return $m;
    }

    public static function flush(): void
    {
        static::$rates = null;
    }
}
