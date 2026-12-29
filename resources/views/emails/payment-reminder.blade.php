<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f5f3ff;font-family:Arial,Helvetica,sans-serif;color:#1e1b4b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;">
    <tr>
        <td style="background:#312e81;padding:20px 24px;color:#facc15;font-size:20px;font-weight:bold;">800byPD</td>
    </tr>
    <tr>
        <td style="padding:24px;">
            <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">
                {{ $reminderNumber > 1 ? 'Your order is still waiting, ' . $order->customer_name : 'You are almost done, ' . $order->customer_name . '!' }}
            </p>
            <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                We have saved your order <strong>{{ $order->order_number }}</strong>, but your payment was not completed.
                Tap the button below to pay securely with Paystack and confirm your order.
            </p>

            @include('emails.partials.button', ['url' => route('checkout.retry', $order->order_number), 'label' => 'Complete my payment (₦' . number_format($order->total_amount) . ')'])

            @if($order->is_preorder)
                <p style="margin:0 0 16px;padding:12px 14px;background:#ffedd5;border-radius:10px;font-size:13px;line-height:1.5;">
                    <strong>Pre-order:</strong> your order is processed within {{ $order->preorder_processing_days ?? 10 }} working days of payment, then dispatched for delivery.
                </p>
            @endif

            @include('emails.partials.items')

            <p style="margin:20px 0 0;font-size:13px;color:#64748b;line-height:1.5;">
                Would you rather pay by direct bank transfer, or need help? Reply to this email or message us on WhatsApp at +234 816 425 4442.
                If you have already paid or no longer want this order, you can ignore this email.
            </p>
        </td>
    </tr>
</table>
</body>
</html>
