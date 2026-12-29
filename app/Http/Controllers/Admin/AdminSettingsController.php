<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Currency;
use App\Support\Delivery;
use App\Support\NigerianStates;
use App\Support\Preorder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminSettingsController extends Controller
{
    /**
     * Display the checkout settings page: minimum order, delivery zones, pre-orders and currencies.
     */
    public function checkout()
    {
        $minOrderQty = Setting::get('checkout_min_order_quantity', 3);
        $preorderEnabled = Preorder::enabled();
        $preorderDays = Preorder::days();
        $zones = Delivery::zones();
        $currencyEnabled = Currency::enabled();
        $currencyRates = Currency::rates();

        return view('admin.settings.checkout', compact('minOrderQty', 'preorderEnabled', 'preorderDays', 'zones', 'currencyEnabled', 'currencyRates'));
    }

    /**
     * Update checkout settings.
     */
    public function updateCheckout(Request $request)
    {
        $validated = $request->validate([
            'checkout_min_order_quantity' => 'required|integer|min:1|max:100',
            'preorder_enabled' => 'nullable|boolean',
            'preorder_processing_days' => 'required|integer|min:1|max:90',
            'zones' => 'required|array|min:1|max:' . Delivery::MAX_ZONES,
            'zones.*.id' => 'nullable|string|max:40',
            'zones.*.name' => 'required|string|max:60',
            'zones.*.note' => 'nullable|string|max:120',
            'zones.*.fee' => 'required|integer|min:0|max:1000000',
            'zones.*.min_days' => 'nullable|integer|min:0|max:60',
            'zones.*.max_days' => 'nullable|integer|min:0|max:60',
            'zones.*.everywhere_else' => 'nullable|boolean',
            'zones.*.states' => 'nullable|array',
            'zones.*.states.*' => ['string', Rule::in(NigerianStates::names())],
            'currency_display_enabled' => 'nullable|boolean',
            'currency_rates' => 'required|array',
            'currency_rates.*' => 'required|numeric|min:1|max:100000',
        ], [
            'checkout_min_order_quantity.required' => 'Minimum Order Quantity is required.',
            'checkout_min_order_quantity.integer' => 'Minimum Order Quantity must be a valid whole number.',
            'checkout_min_order_quantity.min' => 'Minimum Order Quantity must be at least 1 item.',
            'zones.required' => 'Add at least one delivery zone.',
            'zones.*.name.required' => 'Every delivery zone needs a name.',
            'zones.*.fee.required' => 'Every delivery zone needs a fee (use 0 for free delivery).',
            'zones.*.fee.*' => 'Delivery fees must be whole naira amounts between 0 and 1,000,000.',
            'zones.*.min_days.*' => 'Delivery times must be between 0 and 60 working days.',
            'zones.*.max_days.*' => 'Delivery times must be between 0 and 60 working days.',
        ]);

        // Check the zones make sense together.
        $zones = [];
        $usedIds = [];
        $everywhere = 0;
        $zoneErrors = [];
        foreach (array_values($validated['zones']) as $row) {
            $zone = Delivery::normalize($row);
            if ($zone['min_days'] !== null && $zone['max_days'] !== null && $zone['min_days'] > $zone['max_days']) {
                [$zone['min_days'], $zone['max_days']] = [$zone['max_days'], $zone['min_days']];
            }
            if ($zone['everywhere_else']) {
                $everywhere++;
            } elseif (!$zone['states']) {
                $zoneErrors[] = "Choose at least one state for \"{$zone['name']}\", or tick \"everywhere else\".";
            }
            // Keep each zone's id stable so a customer mid-checkout keeps their choice.
            if ($zone['id'] === '' || isset($usedIds[$zone['id']]) || !preg_match('/^[a-z0-9-]+$/', $zone['id'])) {
                $zone['id'] = Str::slug(Str::limit($zone['name'], 24, '')) . '-' . Str::lower(Str::random(4));
            }
            $usedIds[$zone['id']] = true;
            $zones[] = $zone;
        }
        if ($everywhere > 1) {
            $zoneErrors[] = 'Only one zone can cover "everywhere else".';
        }
        if ($zoneErrors) {
            return back()->withInput()->withErrors(['zones' => $zoneErrors]);
        }

        Setting::set('checkout_min_order_quantity', $validated['checkout_min_order_quantity'], 'checkout', 'integer');

        Setting::set('preorder_enabled', $request->boolean('preorder_enabled'), 'checkout', 'boolean');
        Setting::set('preorder_processing_days', $validated['preorder_processing_days'], 'checkout', 'integer');
        Preorder::flush();

        Setting::set('delivery_zones', $zones, 'checkout', 'json');
        Delivery::flush();

        $rates = [];
        foreach (array_keys(Currency::DEFAULT_RATES) as $code) {
            $rates[$code] = (float) ($validated['currency_rates'][$code] ?? Currency::DEFAULT_RATES[$code]);
        }
        Setting::set('currency_display_enabled', $request->boolean('currency_display_enabled'), 'checkout', 'boolean');
        Setting::set('currency_rates', $rates, 'checkout', 'json');
        Currency::flush();

        // States no zone covers (only possible when there is no "everywhere else" zone).
        $uncovered = $everywhere ? [] : array_diff(NigerianStates::names(), array_merge(...array_column($zones, 'states')));
        $summary = collect($zones)->map(fn ($z) => $z['name'] . ' ' . Delivery::naira($z['fee']))->implode(', ');

        return redirect()->route('admin.settings.checkout')
            ->with('success', "Checkout settings saved. Minimum order: {$validated['checkout_min_order_quantity']} items. Delivery: {$summary}."
                . ($uncovered ? ' Note: customers in ' . count($uncovered) . ' states cannot order online because no zone covers them.' : ''));
    }
}
