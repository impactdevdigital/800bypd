<!DOCTYPE html>
<html>
@php
    $paymentConfirmed = $paymentConfirmed ?? false;
    $paymentLabel = [
        'unpaid' => 'awaiting payment',
        'pending_verification' => 'transfer receipt awaiting check',
        'paid' => 'paid',
        'failed' => 'failed',
    ][$order->payment_status] ?? str_replace('_', ' ', $order->payment_status);
@endphp
<body style="margin:0;padding:24px;background:#f5f3ff;font-family:Arial,Helvetica,sans-serif;color:#1e1b4b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;">
    <tr>
        <td style="background:#312e81;padding:20px 24px;color:#facc15;font-size:20px;font-weight:bold;">800byPD</td>
    </tr>
    <tr>
        <td style="padding:24px;">
            @if($forAdmin)
                <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">{{ $paymentConfirmed ? 'Payment received: ready to process' : 'New order received' }}</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    {{ $order->customer_name }} ({{ $order->customer_email }}, {{ $order->customer_phone }})<br>
                    {{ $order->shipping_address }}, {{ $order->city }}, {{ $order->state }}<br>
                    Order: {{ $order->order_number }}<br>
                    Payment: {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }} ({{ $paymentLabel }})
                </p>
                @if($order->special_instructions)
                    <p style="margin:0 0 16px;font-size:14px;"><strong>Notes:</strong> {{ $order->special_instructions }}</p>
                @endif
            @else
                @if($paymentConfirmed)
                    <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Payment confirmed, thank you {{ $order->customer_name }}!</p>
                    <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                        We have received your payment of <strong>₦{{ number_format($order->total_amount, 2) }}</strong> for order <strong>{{ $order->order_number }}</strong>. Your order is now being processed.
                    </p>
                @else
                    <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Thank you for your order, {{ $order->customer_name }}!</p>
                    <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                        We have received your order <strong>{{ $order->order_number }}</strong>.
                        @if($order->payment_method === 'bank_transfer')
                            We will check your bank transfer receipt and email you as soon as your payment is confirmed.
                        @elseif($order->payment_status !== 'paid')
                            We will email you again as soon as your payment is confirmed.
                        @endif
                    </p>
                    @if($order->payment_method !== 'bank_transfer' && in_array($order->payment_status, ['unpaid', 'failed']))
                        <p style="margin:0 0 12px;font-size:14px;line-height:1.5;">If you did not finish paying, you can complete your payment here:</p>
                        @include('emails.partials.button', ['url' => route('checkout.retry', $order->order_number), 'label' => 'Complete my payment'])
                    @endif
                @endif
            @endif

            @if($order->is_preorder)
                <p style="margin:0 0 16px;padding:12px 14px;background:#ffedd5;border-radius:10px;font-size:13px;line-height:1.5;">
                    <strong>Pre-order:</strong> this order is processed within {{ $order->preorder_processing_days ?? 10 }} working days of payment, then dispatched for delivery.
                </p>
            @endif

            @include('emails.partials.items')

            @unless($forAdmin)
                <p style="margin:20px 0 0;font-size:13px;color:#64748b;line-height:1.5;">Questions? Reply to this email or message us on WhatsApp at +234 816 425 4442.</p>
            @endunless
        </td>
    </tr>
</table>
</body>
</html>
