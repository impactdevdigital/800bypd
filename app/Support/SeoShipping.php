<?php

namespace App\Support;

/**
 * Shipping and returns details for Google's product structured data
 * (Merchant listings). Built from the live delivery fees and the refund
 * policy on the Terms page, so it always matches what customers are told.
 */
class SeoShipping
{
    /** ISO 3166-2 codes of Nigeria's states and the FCT, apart from Lagos (LA). */
    protected const OUTSIDE_LAGOS = [
        'AB', 'AD', 'AK', 'AN', 'BA', 'BE', 'BO', 'BY', 'CR', 'DE', 'EB', 'ED',
        'EK', 'EN', 'FC', 'GO', 'IM', 'JI', 'KD', 'KE', 'KN', 'KO', 'KT', 'KW',
        'NA', 'NI', 'OG', 'ON', 'OS', 'OY', 'PL', 'RI', 'SO', 'TA', 'YO', 'ZA',
    ];

    /** Extra properties to merge into a product's Offer. */
    public static function offerProperties(): array
    {
        return [
            'shippingDetails' => [
                self::rate(Delivery::lagosFee(), ['LA']),
                self::rate(Delivery::nationwideFee(), self::OUTSIDE_LAGOS),
            ],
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

    protected static function rate(float $fee, array $regions): array
    {
        return [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => number_format($fee, 2, '.', ''), 'currency' => 'NGN'],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'NG', 'addressRegion' => $regions],
        ];
    }
}
