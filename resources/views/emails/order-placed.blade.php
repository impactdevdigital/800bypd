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
                @php
                    $isPaid = $paymentConfirmed || $order->payment_status === 'paid';
                    $awaitingCheck = !$isPaid && $order->payment_status === 'pending_verification';
                @endphp
                @if($isPaid)
                    <p style="margin:0 0 16px;padding:14px 16px;background:#dcfce7;border:2px solid #16a34a;border-radius:12px;font-size:15px;line-height:1.5;color:#14532d;">
                        <strong style="font-size:17px;">PAID</strong><br>Payment has been received. This order is ready to process.
                    </p>
                @elseif($awaitingCheck)
                    <p style="margin:0 0 16px;padding:14px 16px;background:#fef3c7;border:2px solid #d97706;border-radius:12px;font-size:15px;line-height:1.5;color:#78350f;">
                        <strong style="font-size:17px;">PAYMENT NOT CONFIRMED YET</strong><br>The customer chose bank transfer and uploaded a receipt. Check the receipt against your bank account and approve the payment in the admin before processing this order.
                    </p>
                @else
                    <p style="margin:0 0 16px;padding:14px 16px;background:#fee2e2;border:2px solid #dc2626;border-radius:12px;font-size:15px;line-height:1.5;color:#7f1d1d;">
                        <strong style="font-size:17px;">NOT PAID YET: DO NOT PROCESS</strong><br>This order has been placed but the customer has not paid yet. You will get a separate "Payment received" email if they complete the payment.
                    </p>
                @endif
                <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">{{ $isPaid ? 'Payment received: ready to process' : ($awaitingCheck ? 'New order: transfer receipt to check' : 'New order placed, awaiting payment') }}</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    {{ $order->customer_name }} ({{ $order->customer_email }}, {{ $order->customer_phone }})<br>
                    {{ $order->shipping_address }}, {{ $order->city }}, {{ $order->state }}<br>
                    Order: {{ $order->order_number }}<br>
                    Payment: {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }} ({{ $paymentLabel }})
                </p>
                @if($order->special_instructions)
                    <p style="margin:0 0 16px;font-size:14px;"><strong>Notes:</strong> {{ $order->special_instructions }}</p>
                @endif
                @include('emails.partials.button', ['url' => route('admin.orders.show', $order->id), 'label' => 'View order in admin'])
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
