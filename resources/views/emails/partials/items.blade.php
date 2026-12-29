<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-top:1px solid #e5e7eb;">
    @foreach($order->items as $item)
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;">
                {{ $item->quantity }} x {{ $item->product_name }}
                @if($item->bundle_id && $item->version_label)
                    <br><span style="display:inline-block;margin-top:4px;padding:2px 8px;background:#ede9fe;color:#5b21b6;border-radius:6px;font-size:12px;font-weight:bold;">Version: {{ $item->version_label }}</span>
                @elseif($item->variation_name)
                    <br><span style="color:#64748b;font-size:12px;">{{ $item->variation_name }}</span>
                @endif
                @if($item->bundle_contents)
                    <br><span style="color:#64748b;font-size:12px;line-height:1.6;">Includes: {{ implode(' · ', $item->bundle_contents) }}</span>
                @endif
            </td>
            <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;text-align:right;white-space:nowrap;">₦{{ number_format($item->price * $item->quantity, 2) }}</td>
        </tr>
    @endforeach
    <tr><td style="padding:8px 0;color:#64748b;">Subtotal</td><td style="padding:8px 0;text-align:right;">₦{{ number_format($order->subtotal, 2) }}</td></tr>
    <tr><td style="padding:4px 0;color:#64748b;">Delivery</td><td style="padding:4px 0;text-align:right;">₦{{ number_format($order->shipping_fee, 2) }}</td></tr>
    <tr><td style="padding:10px 0;font-weight:bold;font-size:16px;">Total</td><td style="padding:10px 0;text-align:right;font-weight:bold;font-size:16px;">₦{{ number_format($order->total_amount, 2) }}</td></tr>
</table>
