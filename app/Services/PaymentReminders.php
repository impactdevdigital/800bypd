<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Emails customers whose online (Paystack) payment was never completed:
 * the first reminder about an hour after the order, the second a day after.
 *
 * An order is skipped when it was cancelled, when the customer has placed a
 * newer order since (that one gets the reminders instead), or when Paystack
 * says it was actually paid (then it is marked paid, as the webhook would have).
 */
class PaymentReminders
{
    public const FIRST_AFTER_MINUTES = 60;
    public const SECOND_AFTER_HOURS = 24;
    public const GIVE_UP_AFTER_DAYS = 3;

    /** @return array{sent:int, recovered:int, skipped:int} */
    public static function run(): array
    {
        $result = ['sent' => 0, 'recovered' => 0, 'skipped' => 0];

        $orders = Order::whereIn('payment_status', ['unpaid', 'failed'])
            ->where('payment_method', '!=', 'bank_transfer')
            ->where('order_status', '!=', 'cancelled')
            ->where('payment_reminders_sent', '<', 2)
            ->where('created_at', '<=', now()->subMinutes(self::FIRST_AFTER_MINUTES))
            ->where('created_at', '>=', now()->subDays(self::GIVE_UP_AFTER_DAYS))
            ->orderBy('id')
            ->get();

        foreach ($orders as $order) {
            $sent = (int) $order->payment_reminders_sent;
            $due = $sent === 0
                || ($order->created_at->lte(now()->subHours(self::SECOND_AFTER_HOURS))
                    && optional($order->last_payment_reminder_at)->lte(now()->subHours(12)));
            if (!$due) {
                continue;
            }

            if (Order::where('customer_email', $order->customer_email)->where('id', '>', $order->id)->exists()) {
                $order->update(['payment_reminders_sent' => 2]);
                $result['skipped']++;
                continue;
            }

            if (self::paidAtPaystack($order)) {
                $result['recovered']++;
                continue;
            }

            // Claim this reminder so two overlapping runs can never both send it.
            $claimed = Order::whereKey($order->id)
                ->where('payment_reminders_sent', $sent)
                ->update(['payment_reminders_sent' => $sent + 1, 'last_payment_reminder_at' => now()]);

            if ($claimed === 1) {
                OrderNotifier::paymentReminder($order->fresh(), $sent + 1);
                $result['sent']++;
            }
        }

        return $result;
    }

    /** Checks the latest Paystack attempt; marks the order paid if it went through. */
    protected static function paidAtPaystack(Order $order): bool
    {
        $secretKey = config('services.paystack.secret_key');
        $reference = $order->payment_reference;
        if (empty($secretKey) || str_contains($secretKey, 'sample_key') || empty($reference)) {
            return false;
        }

        try {
            $baseUrl = rtrim(config('services.paystack.payment_url', 'https://api.paystack.co'), '/');
            $response = Http::timeout(15)->withToken($secretKey)->get("{$baseUrl}/transaction/verify/" . rawurlencode($reference));
            $data = $response->json('data') ?? [];

            if (!$response->successful() || strtolower($data['status'] ?? '') !== 'success' || strtoupper($data['currency'] ?? '') !== 'NGN') {
                return false;
            }

            $expected = (int) round($order->total_amount * 100);
            $amount = (int) ($data['amount'] ?? 0);
            $matches = $amount === $expected
                || (int) ($data['requested_amount'] ?? 0) === $expected
                || ($amount - (int) ($data['fees'] ?? 0)) === $expected;

            if (!$matches) {
                Log::critical("Payment reminders: Paystack amount mismatch for order {$order->order_number}", ['expected_kobo' => $expected, 'paid_kobo' => $amount]);
                return false;
            }

            OrderNotifier::markPaid($order, ['payment_reference' => $data['reference'] ?? $reference]);
            Log::info("Payment reminders: order {$order->order_number} was paid at Paystack; marked as paid.");

            return true;
        } catch (\Throwable $e) {
            Log::warning("Payment reminders: could not check Paystack for order {$order->order_number}: " . $e->getMessage());
            return false;
        }
    }
}
