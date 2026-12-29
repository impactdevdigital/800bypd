<?php

namespace App\Support;

/**
 * Shipping and returns details for Google's product structured data
 * (Merchant listings). Built from the live delivery fees and the refund
 * policy on the Terms page, so it always matches what customers are told.
 */
class SeoShipping
{
    /** Extra properties to merge into a product's Offer. */
    public static function offerProperties(): array
    {
        $shipping = [];
        foreach (Delivery::zones() as $zone) {
            $codes = array_values(array_filter(array_map([NigerianStates::class, 'code'], Delivery::statesServedBy($zone))));
            if ($codes) {
                $shipping[] = self::rate($zone, $codes);
            }
        }

        return [
            'shippingDetails' => $shipping,
            'hasMerchantReturnPolicy' => [
                '@type' => 'MerchantReturnPolicy',
                'applicableCountry' => 'NG',
                // Items are made to order: no change-of-mind returns. Damaged or
                // missing items are replaced (see the refund policy).
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted',
                'merchantReturnLink' => route('legal.terms') . '#refunds',
            ],
        ];
    }

    protected static function rate(array $zone, array $regions): array
    {
        $rate = [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => number_format($zone['fee'], 2, '.', ''), 'currency' => 'NGN'],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'NG', 'addressRegion' => $regions],
        ];

        // Delivery time, when the admin has set one for the zone. The processing (handling) time
        // is only known in pre-order mode, so the delivery time is only shared then.
        if (Preorder::enabled() && ($zone['min_days'] !== null || $zone['max_days'] !== null)) {
            $min = $zone['min_days'] ?? $zone['max_days'];
            $max = $zone['max_days'] ?? $zone['min_days'];
            $rate['deliveryTime'] = [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => Preorder::days(), 'unitCode' => 'DAY'],
                'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => min($min, $max), 'maxValue' => max($min, $max), 'unitCode' => 'DAY'],
            ];
        }

        return $rate;
    }
}
