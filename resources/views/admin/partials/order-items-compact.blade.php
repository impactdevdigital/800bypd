<div class="mt-1.5 space-y-1">
    @foreach($order->items as $itm)
        <div class="text-[11px] text-slate-700 leading-snug">
            <span class="font-bold text-[#312E81]">{{ $itm->quantity }}x</span> {{ $itm->product_name }}
            @if($itm->bundle_id)
                <span class="block mt-0.5"><span class="inline-flex items-center gap-1 bg-[#7C3AED] text-white px-1.5 py-0.5 rounded font-extrabold text-[10px]"><i class="bi bi-tag-fill"></i> {{ $itm->version_label ?: 'Bundle' }}</span></span>
            @elseif($itm->variation_name)
                <span class="bg-purple-100 text-[#7C3AED] px-1.5 rounded font-bold text-[10px]">{{ $itm->variation_name }}</span>
            @endif
        </div>
    @endforeach
</div>
