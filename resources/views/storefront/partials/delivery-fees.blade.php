{{-- Delivery fees in one line, e.g. "₦2,500 (Lagos), ₦4,500 (Outside Lagos)". With many zones: "from ₦2,500, depending on your state". --}}
@php
    $feeZones = \App\Support\Delivery::zones();
    $feeSpan = fn ($fee) => '<span class="price-convertible" data-price-ngn="' . e($fee) . '">' . e(\App\Support\Delivery::naira($fee)) . '</span>';
    $feeHtml = count($feeZones) <= 3
        ? collect($feeZones)->map(fn ($z) => $feeSpan($z['fee']) . ' (' . e($z['name']) . ')')->implode(', ')
        : 'from ' . $feeSpan(\App\Support\Delivery::minFee()) . ', depending on your state';
@endphp
{!! $feeHtml !!}
