<?php

namespace App\Services;

use App\Mail\OrderPlaced;
use App\Mail\OrderStatusUpdated;
use App\Mail\PaymentConfirmed;
use App\Mail\PaymentReminder;
use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Order emails and the single place where an order becomes "paid".
 * Mail problems are logged and never stop an order or a payment.
 */
class OrderNotifier
{
    /** Receipt to the customer and a new-order alert to the shop. */
    public static function orderPlaced(Order $order): void
    {
        static::sendBoth($order, fn (bool $forAdmin) => new OrderPlaced($order, $forAdmin));
    }

    /**
     * Mark an order as paid and send the payment-confirmed emails.
     *
     * The update only applies while the order is not yet paid, so when the
     * Paystack redirect and webhook (or two admin clicks) arrive together,
     * only one of them wins and the emails go out exactly once.
     * Returns true if this call is the one that marked it paid.
     */
    public static function markPaid(Order $order, array $extra = []): bool
    {
        $changed = Order::whereKey($order->getKey())
            ->where('payment_status', '!=', 'paid')
            ->update(array_merge([
                'payment_status' => 'paid',
                'order_status' => 'processing',
                'updated_at' => now(),
            ], $extra));

        $order->refresh();

        if ($changed === 1) {
            static::sendBoth($order, fn (bool $forAdmin) => new PaymentConfirmed($order, $forAdmin));
            return true;
        }

        return false;
    }

    /** Customer email when an order is dispatched, delivered or cancelled. */
    public static function statusChanged(Order $order, string $status, ?string $note = null): void
    {
        $order->loadMissing('items');
        static::send([$order->customer_email], new OrderStatusUpdated($order, $status, $note ?: null), $order);
    }

    /** Customer reminder for an online order that was never paid. */
    public static function paymentReminder(Order $order, int $reminderNumber): void
    {
        $order->loadMissing('items');
        static::send([$order->customer_email], new PaymentReminder($order, $reminderNumber), $order);
    }

    protected static function sendBoth(Order $order, \Closure $make): void
    {
        $order->loadMissing('items');

        static::send([$order->customer_email], $make(false), $order);

        $shop = array_filter(array_map('trim', explode(',', (string) config('services.orders.notify_email'))));
        if ($shop) {
            static::send($shop, $make(true), $order);
        }
    }

    protected static function send(array $to, Mailable $mail, Order $order): void
    {
        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Order email failed', [
                'order' => $order->order_number,
                'mail' => class_basename($mail),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
