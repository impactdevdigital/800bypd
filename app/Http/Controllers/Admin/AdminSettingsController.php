<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class AdminSettingsController extends Controller
{
    /**
     * Display the checkout settings page (Minimum Order Quantity / Fill Your Box settings).
     */
    public function checkout()
    {
        $minOrderQty = Setting::get('checkout_min_order_quantity', 3);
        $preorderEnabled = \App\Support\Preorder::enabled();
        $preorderDays = \App\Support\Preorder::days();
        $lagosFee = (int) \App\Support\Delivery::lagosFee();
        $nationwideFee = (int) \App\Support\Delivery::nationwideFee();

        return view('admin.settings.checkout', compact('minOrderQty', 'preorderEnabled', 'preorderDays', 'lagosFee', 'nationwideFee'));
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
            'delivery_fee_lagos' => 'required|integer|min:0|max:1000000',
            'delivery_fee_nationwide' => 'required|integer|min:0|max:1000000',
        ], [
            'checkout_min_order_quantity.required' => 'Minimum Order Quantity is required.',
            'checkout_min_order_quantity.integer' => 'Minimum Order Quantity must be a valid whole number.',
            'checkout_min_order_quantity.min' => 'Minimum Order Quantity must be at least 1 item.',
        ]);

        Setting::set(
            'checkout_min_order_quantity',
            $validated['checkout_min_order_quantity'],
            'checkout',
            'integer'
        );

        Setting::set('preorder_enabled', $request->boolean('preorder_enabled'), 'checkout', 'boolean');
        Setting::set('preorder_processing_days', $validated['preorder_processing_days'], 'checkout', 'integer');
        \App\Support\Preorder::flush();

        Setting::set('delivery_fee_lagos', $validated['delivery_fee_lagos'], 'checkout', 'integer');
        Setting::set('delivery_fee_nationwide', $validated['delivery_fee_nationwide'], 'checkout', 'integer');
        \App\Support\Delivery::flush();

        return redirect()->route('admin.settings.checkout')
            ->with('success', "Checkout settings saved. Minimum order: {$validated['checkout_min_order_quantity']} items. Delivery: ₦" . number_format($validated['delivery_fee_lagos']) . ' in Lagos, ₦' . number_format($validated['delivery_fee_nationwide']) . ' outside Lagos.');
    }
}
