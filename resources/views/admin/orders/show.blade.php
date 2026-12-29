@extends('layouts.app')

@section('title', 'Order ' . $order->order_number)

@php
    $phoneDigits = preg_replace('/\D+/', '', (string) $order->customer_phone);
    $intlPhone = str_starts_with($phoneDigits, '0') ? '234' . substr($phoneDigits, 1) : $phoneDigits;
    $deliveryLabel = [
        'lagos_flat' => 'Lagos delivery',
        'nationwide_courier' => 'Nationwide courier (outside Lagos)',
    ][$order->shipping_method] ?? ($order->delivery_zone ?: str_replace('_', ' ', (string) $order->shipping_method));
    $paymentLabel = [
        'unpaid' => 'Not paid',
        'pending_verification' => 'Transfer receipt waiting for check',
        'paid' => 'Paid',
        'failed' => 'Payment failed / not completed',
    ][$order->payment_status] ?? ucfirst(str_replace('_', ' ', $order->payment_status));
    $methodLabel = [
        'paystack' => 'Paystack (online)',
        'card' => 'Card (Paystack)',
        'bank_transfer' => 'Direct bank transfer',
    ][$order->payment_method] ?? ucfirst(str_replace('_', ' ', $order->payment_method));
    $receipt = $order->bank_transfer_receipt;
    $receiptIsImage = $receipt && preg_match('/\.(jpe?g|png|gif|webp)$/i', $receipt);
@endphp

@section('content')
<style>
    @media print {
        header, footer, #whatsappFloat, #floatingCartBar, .no-print { display: none !important; }
        main { padding: 0 !important; max-width: none !important; }
        .print-card { box-shadow: none !important; border: 1px solid #ddd !important; break-inside: avoid; }
        body { background: #fff !important; }
    }
</style>

<div class="max-w-5xl mx-auto space-y-5">
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.verifications') }}" class="text-[13px] font-bold text-[#312E81] hover:text-[#7C3AED] inline-flex items-center gap-1.5">
            <i class="bi bi-arrow-left"></i> Back to all orders
        </a>
        <button type="button" onclick="window.print()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-2 rounded-2xl text-xs inline-flex items-center gap-1.5">
            <i class="bi bi-printer"></i> Print packing slip
        </button>
    </div>

    <!-- Header -->
    <div class="print-card bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <h1 class="font-mono font-black text-xl sm:text-2xl text-[#312E81]">{{ $order->order_number }}</h1>
                @if($order->is_preorder)
                    <span class="text-[10px] font-extrabold uppercase bg-amber-100 text-amber-800 px-2 py-0.5 rounded-md">Pre-order</span>
                @endif
                @if($order->is_test)
                    <span class="text-[10px] font-extrabold uppercase bg-slate-200 text-slate-700 px-2 py-0.5 rounded-md">Test order</span>
                @endif
            </div>
            <p class="text-xs text-slate-500">Placed {{ $order->created_at->format('l, j M Y \a\t g:i A') }}</p>
            @if($order->is_preorder)
                <p class="text-xs text-amber-800 mt-1"><i class="bi bi-hourglass-split"></i> Process within {{ $order->preorder_processing_days ?? 10 }} working days of payment.</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span class="font-bold px-3 py-1 rounded-full text-[11px] {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">{{ strtoupper($paymentLabel) }}</span>
            <div class="no-print">@include('admin.partials.order-status-select', ['order' => $order])</div>
            <span class="hidden print:inline font-bold text-[11px]">STATUS: {{ strtoupper($order->order_status) }}</span>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <!-- Items -->
        <div class="lg:col-span-2 print-card bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm">
            <h2 class="font-whimsical font-bold text-lg text-slate-900 mb-4 flex items-center gap-2">
                <i class="bi bi-box-seam-fill text-[#7C3AED]"></i> What to pack
            </h2>

            <div class="space-y-3">
                @foreach($order->items as $item)
                    <div class="rounded-2xl border {{ $item->bundle_id ? 'border-amber-200 bg-amber-50/50' : 'border-slate-200' }} p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="bg-[#312E81] text-white text-[12px] font-black px-2 py-0.5 rounded-lg">{{ $item->quantity }}x</span>
                                    <span class="font-bold text-slate-900 text-[15px]">{{ $item->product_name }}</span>
                                    @if($item->bundle_id)
                                        <span class="bg-amber-200 text-amber-900 px-2 py-0.5 rounded font-black text-[10px]">BUNDLE</span>
                                    @endif
                                </div>

                                @if($item->bundle_id && $item->version_label)
                                    <p class="mt-2 inline-flex items-center gap-1.5 bg-[#7C3AED] text-white text-[13px] font-extrabold px-3 py-1.5 rounded-xl">
                                        <i class="bi bi-tag-fill"></i> Version: {{ $item->version_label }}
                                    </p>
                                @elseif($item->variation_name)
                                    <p class="mt-1.5"><span class="bg-purple-100 text-[#7C3AED] px-2 py-0.5 rounded-lg font-bold text-[12px]">{{ $item->variation_name }}</span></p>
                                @endif

                                @if($item->bundle_contents)
                                    <div class="mt-3">
                                        <p class="text-[11px] font-black uppercase tracking-wider text-slate-500 mb-1">Inside this bundle</p>
                                        <ul class="space-y-1">
                                            @foreach($item->bundle_contents as $line)
                                                <li class="text-[13px] text-slate-800 flex items-start gap-2"><i class="bi bi-check2-square text-[#7C3AED] mt-0.5"></i> <span>{{ $line }}</span></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="font-black text-slate-900 text-sm whitespace-nowrap">₦{{ number_format($item->price * $item->quantity, 2) }}</div>
                                @if($item->quantity > 1)
                                    <div class="text-[11px] text-slate-500 whitespace-nowrap">₦{{ number_format($item->price, 2) }} each</div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4 space-y-1.5 text-[13px]">
                <div class="flex justify-between text-slate-600"><span>Subtotal</span><span>₦{{ number_format($order->subtotal, 2) }}</span></div>
                @if((float) $order->discount_amount > 0)
                    <div class="flex justify-between text-slate-600"><span>Discount</span><span>-₦{{ number_format($order->discount_amount, 2) }}</span></div>
                @endif
                <div class="flex justify-between text-slate-600"><span>Delivery ({{ $deliveryLabel }})</span><span>₦{{ number_format($order->shipping_fee, 2) }}</span></div>
                <div class="flex justify-between font-black text-slate-900 text-base pt-1"><span>Total</span><span>₦{{ number_format($order->total_amount, 2) }}</span></div>
            </div>
        </div>

        <!-- Customer, delivery, payment -->
        <div class="space-y-5">
            <div class="print-card bg-white border border-slate-200 rounded-3xl p-5 shadow-sm">
                <h2 class="font-whimsical font-bold text-base text-slate-900 mb-3 flex items-center gap-2"><i class="bi bi-person-fill text-[#7C3AED]"></i> Customer</h2>
                <p class="font-bold text-slate-900 text-[15px]">{{ $order->customer_name }}</p>
                <p class="text-[13px] mt-1"><a href="tel:+{{ $intlPhone }}" class="text-[#312E81] font-semibold hover:underline"><i class="bi bi-telephone-fill mr-1"></i>{{ $order->customer_phone }}</a></p>
                <p class="text-[13px] mt-1 break-all"><a href="mailto:{{ $order->customer_email }}" class="text-[#312E81] font-semibold hover:underline"><i class="bi bi-envelope-fill mr-1"></i>{{ $order->customer_email }}</a></p>
                <a href="https://wa.me/{{ $intlPhone }}?text={{ rawurlencode('Hello ' . $order->customer_name . ', this is 800byPD about your order ' . $order->order_number . '.') }}" target="_blank" rel="noopener" class="no-print mt-3 inline-flex items-center gap-1.5 bg-[#25D366] hover:bg-emerald-600 text-white font-bold px-3 py-1.5 rounded-xl text-xs">
                    <i class="bi bi-whatsapp"></i> WhatsApp customer
                </a>
                @if($order->user)
                    <p class="text-[11px] text-slate-500 mt-2">Has a customer account</p>
                @endif
            </div>

            <div class="print-card bg-white border border-slate-200 rounded-3xl p-5 shadow-sm">
                <h2 class="font-whimsical font-bold text-base text-slate-900 mb-3 flex items-center gap-2"><i class="bi bi-truck text-[#7C3AED]"></i> Delivery</h2>
                <p class="text-[13px] text-slate-800 leading-relaxed">{{ $order->shipping_address }}<br>{{ $order->city }}, {{ $order->state }}</p>
                <p class="text-[12px] text-slate-500 mt-2">{{ $deliveryLabel }}</p>
                @if($order->special_instructions)
                    <p class="mt-3 text-[13px] text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2"><i class="bi bi-sticky-fill mr-1"></i>{{ $order->special_instructions }}</p>
                @endif
            </div>

            <div class="print-card no-print bg-white border border-slate-200 rounded-3xl p-5 shadow-sm">
                <h2 class="font-whimsical font-bold text-base text-slate-900 mb-3 flex items-center gap-2"><i class="bi bi-credit-card-fill text-[#7C3AED]"></i> Payment</h2>
                <dl class="text-[13px] space-y-1.5">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Method</dt><dd class="font-semibold text-slate-800 text-right">{{ $methodLabel }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-slate-800 text-right">{{ $paymentLabel }}</dd></div>
                    @if($order->payment_reference)
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Reference</dt><dd class="font-mono text-[11px] text-slate-800 text-right break-all">{{ $order->payment_reference }}</dd></div>
                    @endif
                    @if($order->last_payment_reminder_at)
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Payment reminders</dt><dd class="font-semibold text-slate-800 text-right">{{ min(2, (int) $order->payment_reminders_sent) }} sent, last {{ $order->last_payment_reminder_at->format('j M, g:i A') }}</dd></div>
                    @endif
                </dl>

                @if($receipt)
                    <div class="mt-4">
                        <p class="text-[11px] font-black uppercase tracking-wider text-slate-500 mb-1.5">Transfer receipt</p>
                        @if($receiptIsImage)
                            <a href="{{ asset('storage/' . $receipt) }}" target="_blank"><img src="{{ asset('storage/' . $receipt) }}" alt="Bank transfer receipt" class="rounded-xl border border-slate-200 max-h-64 object-contain"></a>
                        @else
                            <a href="{{ asset('storage/' . $receipt) }}" target="_blank" class="text-[#312E81] font-bold text-[13px] hover:underline"><i class="bi bi-file-earmark-text"></i> Open receipt</a>
                        @endif
                    </div>
                @endif

                @if($order->payment_method === 'bank_transfer' && $order->payment_status === 'pending_verification')
                    <div class="mt-4 flex gap-2">
                        <form action="{{ route('admin.verifications.approve', $order->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3 py-1.5 rounded-xl text-xs"><i class="bi bi-check-lg"></i> Approve payment</button>
                        </form>
                        <form action="{{ route('admin.verifications.reject', $order->id) }}" method="POST" onsubmit="return confirm('Reject this bank transfer? The order will be cancelled and the customer emailed.')">
                            @csrf
                            <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-3 py-1.5 rounded-xl text-xs"><i class="bi bi-x-lg"></i> Reject</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@include('admin.partials.order-status-script')
@endsection
