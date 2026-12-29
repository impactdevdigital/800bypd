<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f5f3ff;font-family:Arial,Helvetica,sans-serif;color:#1e1b4b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;">
    <tr>
        <td style="background:#312e81;padding:20px 24px;color:#facc15;font-size:20px;font-weight:bold;">800byPD</td>
    </tr>
    <tr>
        <td style="padding:24px;">
            @if($status === 'dispatched')
                <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Your order is on its way, {{ $order->customer_name }}!</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    Good news: your order <strong>{{ $order->order_number }}</strong> has been dispatched for delivery to {{ $order->city }}, {{ $order->state }}.
                    The courier may call you on <strong>{{ $order->customer_phone }}</strong> to arrange delivery, so please keep your phone close.
                </p>
            @elseif($status === 'delivered')
                <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Your order has been delivered!</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    Your order <strong>{{ $order->order_number }}</strong> has been delivered. We hope your little ones enjoy it!
                </p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    <strong>We would love to hear what you and your children think!</strong> Tap below to share your feedback with us on WhatsApp, or simply reply to this email. With your permission, we may share your kind words on our website.
                </p>
                @include('emails.partials.button', ['url' => 'https://wa.me/2348164254442?text=' . rawurlencode('Hello 800byPD! Here is my feedback on order ' . $order->order_number . ': '), 'label' => 'Share your feedback'])
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    If anything is damaged or missing, please contact us within 48 hours of delivery with your order number and photos, and we will put it right.
                </p>
            @elseif($status === 'transfer_rejected')
                <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">We could not confirm your bank transfer</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    Hi {{ $order->customer_name }}, we were not able to match the bank transfer receipt for order <strong>{{ $order->order_number }}</strong> to a payment, so the order has been cancelled.
                    If you believe this is a mistake, please reply to this email or message us on WhatsApp with your payment details and we will look into it.
                </p>
            @else
                <p style="margin:0 0 12px;font-size:16px;font-weight:bold;">Your order has been cancelled</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                    Hi {{ $order->customer_name }}, your order <strong>{{ $order->order_number }}</strong> has been cancelled.
                    @if($order->payment_status === 'paid') If you paid for this order, we will contact you about your refund. @endif
                </p>
            @endif

            @if($note)
                <p style="margin:0 0 16px;padding:12px 14px;background:#ede9fe;border-radius:10px;font-size:14px;line-height:1.5;">
                    <strong>{{ $status === 'dispatched' ? 'Delivery details' : 'Note from 800byPD' }}:</strong><br>{!! nl2br(e($note)) !!}
                </p>
            @endif

            @if($status === 'delivered')
                <p style="margin:0 0 16px;font-size:13px;"><a href="{{ route('checkout.success', $order->order_number) }}" style="color:#6d28d9;font-weight:bold;">View your order</a></p>
            @else
                @include('emails.partials.button', ['url' => route('checkout.success', $order->order_number), 'label' => 'View your order'])
            @endif

            @include('emails.partials.items')

            <p style="margin:20px 0 0;font-size:13px;color:#64748b;line-height:1.5;">Questions? Reply to this email or message us on WhatsApp at +234 816 425 4442.</p>
        </td>
    </tr>
</table>
</body>
</html>
