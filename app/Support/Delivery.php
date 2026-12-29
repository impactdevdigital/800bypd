<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Delivery zones, the box add-on price and the minimum order size, in one place.
 *
 * Delivery zones are set in Admin > Checkout Settings. Each zone has a name, an
 * optional note (e.g. the areas it covers), a fee, an optional delivery time and
 * the states it covers. One zone can be marked "everywhere else" to cover every
 * state that no other zone lists. When two zones cover the same state (for
 * example Lagos Mainland and Lagos Island), the customer picks one at checkout.
 */
class Delivery
{
    public const BOX_FEE = 5000.00;
    public const DEFAULT_LAGOS_FEE = 2500;
    public const DEFAULT_NATIONWIDE_FEE = 4500;
    public const MAX_ZONES = 20;

    /** Values read once per request. */
    protected static array $cache = [];

    /** All delivery zones, in the order the admin set. */
    public static function zones(): array
    {
        return static::remember('delivery_zones', function () {
            $zones = Setting::get('delivery_zones');
            $zones = is_array($zones) && $zones ? $zones : static::defaultZones();

            return array_values(array_map([static::class, 'normalize'], $zones));
        });
    }

    public static function zone(?string $id): ?array
    {
        foreach (static::zones() as $zone) {
            if ($zone['id'] === $id) {
                return $zone;
            }
        }

        return null;
    }

    /** Zones a customer in this state can choose from (empty if we don't deliver there). */
    public static function zonesForState(?string $state): array
    {
        $specific = array_values(array_filter(static::zones(), fn ($z) => !$z['everywhere_else'] && in_array($state, $z['states'], true)));

        return $specific ?: array_values(array_filter(static::zones(), fn ($z) => $z['everywhere_else']));
    }

    /** States each zone actually serves (the "everywhere else" zone gets the uncovered ones). */
    public static function statesServedBy(array $zone): array
    {
        if (!$zone['everywhere_else']) {
            return $zone['states'];
        }
        $covered = array_merge(...array_map(fn ($z) => $z['everywhere_else'] ? [] : $z['states'], static::zones()) ?: [[]]);

        return array_values(array_diff(NigerianStates::names(), $covered));
    }

    /** States a customer can pick at checkout: every state when a zone covers "everywhere else", otherwise only the states the zones name. */
    public static function checkoutStates(): array
    {
        if (static::nationwide()) {
            return NigerianStates::names();
        }
        $named = array_merge(...array_map(fn ($z) => $z['states'], static::zones()) ?: [[]]);

        return array_values(array_intersect(NigerianStates::names(), $named)) ?: NigerianStates::names();
    }

    /** WhatsApp link for customers outside the delivery areas, with a greeting already typed. */
    public static function outsideAreaWhatsApp(): string
    {
        return 'https://wa.me/2348164254442?text=' . rawurlencode("Hello 800byPD! I'd like to order from outside " . static::areaNames() . '.');
    }

    /** True when one zone covers "everywhere else", so the shop delivers to every state. */
    public static function nationwide(): bool
    {
        return (bool) array_filter(static::zones(), fn ($z) => $z['everywhere_else']);
    }

    /** The states named in the zones, joined for text: "Lagos", "Lagos and Ogun", "Lagos, Ogun and Oyo". */
    public static function areaNames(): string
    {
        $states = array_values(array_unique(array_merge(...array_map(fn ($z) => $z['states'], static::zones()) ?: [[]]))) ?: ['Lagos'];

        return static::joinList($states);
    }

    /** Short label: "Lagos & nationwide delivery" or "Lagos delivery, other states on request" (title case for top bars). */
    public static function areaLabel(bool $title = false): string
    {
        if (static::nationwide()) {
            return $title ? 'Lagos & Nationwide Delivery' : 'Lagos & nationwide delivery';
        }

        return static::areaNames() . ($title ? ' Delivery · Other States on Request' : ' delivery, other states on request');
    }

    /** For page descriptions (kept short, Google cuts them at about 160 characters): "delivered across Nigeria" or "delivered across Lagos". */
    public static function deliveredPhrase(): string
    {
        return 'delivered across ' . (static::nationwide() ? 'Nigeria' : static::areaNames());
    }

    /** One sentence on where the shop delivers, for the FAQ and terms. */
    public static function areaSentence(): string
    {
        if (static::nationwide()) {
            return 'We deliver within Lagos and to other states across Nigeria.';
        }
        $area = static::areaNames();
        $names = array_column(static::zones(), 'name');
        $detail = $names === [$area] ? '' : ' (' . static::joinList($names) . ')';

        return "We deliver within {$area}{$detail}. Ordering from outside {$area}? Message us on WhatsApp and we'll help you place your order.";
    }

    /** "a", "a and b", "a, b and c" */
    public static function joinList(array $items): string
    {
        return count($items) > 1 ? implode(', ', array_slice($items, 0, -1)) . ' and ' . end($items) : (string) ($items[0] ?? '');
    }

    public static function cheapestZone(): ?array
    {
        $zones = static::zones();
        usort($zones, fn ($a, $b) => $a['fee'] <=> $b['fee']);

        return $zones[0] ?? null;
    }

    public static function minFee(): float
    {
        return (float) (static::cheapestZone()['fee'] ?? 0);
    }

    /** "1-3 working days", "2 working days" or "" when no time is set. */
    public static function daysLabel(array $zone): string
    {
        [$min, $max] = [$zone['min_days'], $zone['max_days']];
        if ($min === null && $max === null) {
            return '';
        }
        if ($min === null || $max === null || $min === $max) {
            $n = $max ?? $min;
            return $n . ' working ' . ($n === 1 ? 'day' : 'days');
        }

        return "{$min}-{$max} working days";
    }

    /** The zones the site starts with: Lagos, and everywhere else in Nigeria. */
    public static function defaultZones(): array
    {
        return [
            ['id' => 'lagos', 'name' => 'Lagos', 'note' => 'Delivery within Lagos', 'fee' => (float) Setting::get('delivery_fee_lagos', self::DEFAULT_LAGOS_FEE), 'states' => ['Lagos']],
            ['id' => 'nationwide', 'name' => 'Outside Lagos', 'note' => 'Delivery by courier to every other state', 'fee' => (float) Setting::get('delivery_fee_nationwide', self::DEFAULT_NATIONWIDE_FEE), 'everywhere_else' => true],
        ];
    }

    public static function normalize(array $z): array
    {
        $num = fn ($v) => ($v === null || $v === '') ? null : max(0, (int) $v);
        $everywhere = (bool) ($z['everywhere_else'] ?? false);

        return [
            'id' => (string) ($z['id'] ?? ''),
            'name' => trim((string) ($z['name'] ?? 'Delivery')),
            'note' => trim((string) ($z['note'] ?? '')),
            'fee' => (float) ($z['fee'] ?? 0),
            'min_days' => $num($z['min_days'] ?? null),
            'max_days' => $num($z['max_days'] ?? null),
            'everywhere_else' => $everywhere,
            'states' => $everywhere ? [] : array_values(array_intersect(NigerianStates::names(), (array) ($z['states'] ?? []))),
        ];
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
