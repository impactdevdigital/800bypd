<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderVerificationController extends Controller
{
    public function index() {
        $pendingTransfers = Order::with('items')
            ->where('payment_method', 'bank_transfer')
            ->where('payment_status', 'pending_verification')
            ->latest()
            ->paginate(15);

        $allOrders = Order::with('items')->latest()->paginate(15);

        return view('admin.verifications', compact('pendingTransfers', 'allOrders'));
    }

    /** Everything about one order on a single page, ready to pack from. */
    public function show($id) {
        $order = Order::with(['items.bundle.items.product', 'items.bundle.items.variant', 'items.product', 'user'])->findOrFail($id);

        return view('admin.orders.show', compact('order'));
    }

    public function approve($id) {
        $order = Order::findOrFail($id);

        if (! \App\Services\OrderNotifier::markPaid($order)) {
            return back()->with('success', "Order {$order->order_number} was already marked as Paid.");
        }

        return back()->with('success', "Order {$order->order_number} bank transfer verified and marked as Paid! The customer has been emailed a payment confirmation.");
    }

    public function reject($id) {
        $order = Order::findOrFail($id);
        $order->update([
            'payment_status' => 'failed',
            'order_status' => 'cancelled',
        ]);

        \App\Services\OrderNotifier::statusChanged($order, 'transfer_rejected');

        return back()->with('error', "Order {$order->order_number} bank transfer rejected. The customer has been emailed.");
    }

    public function updateStatus(Request $request, $id) {
        $request->validate([
            'order_status' => 'required|in:pending,processing,dispatched,delivered,cancelled',
            'note' => 'nullable|string|max:500',
        ]);

        $order = Order::findOrFail($id);
        $previous = $order->order_status;
        $order->update([
            'order_status' => $request->order_status,
        ]);

        // Customers are emailed when their order is dispatched, delivered or cancelled.
        $emailed = false;
        if ($previous !== $request->order_status && in_array($request->order_status, ['dispatched', 'delivered', 'cancelled'], true)) {
            \App\Services\OrderNotifier::statusChanged($order, $request->order_status, $request->input('note'));
            $emailed = true;
        }

        return back()->with('success', "Order {$order->order_number} status updated to " . ucfirst($request->order_status) . '.' . ($emailed ? ' The customer has been emailed.' : ''));
    }
}
