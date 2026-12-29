@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 sm:space-y-8">
    <!-- Admin Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-amber-200/60 pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="bg-[#FBBF24] text-[#2D1B4E] font-black px-2.5 py-0.5 rounded-full text-[10px] uppercase">Admin Management Panel</span>
                <span class="text-xs text-slate-500 font-mono">/admin/settings/checkout</span>
            </div>
            <h1 class="font-whimsical font-bold text-2xl sm:text-3xl text-slate-900">Checkout Settings</h1>
            <p class="text-xs text-slate-500">Set the minimum order ("Fill Your Box"), delivery fees and pre-order mode.</p>
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('home') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-2.5 rounded-2xl text-xs transition flex items-center justify-center gap-1.5 w-full sm:w-auto">
                <i class="bi bi-shop text-sm"></i> Public Storefront
            </a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex overflow-x-auto border-b border-slate-200 gap-2 text-xs font-bold whitespace-nowrap pb-0.5 scrollbar-none">
        <a href="{{ route('admin.dashboard') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-speedometer2"></i> Dashboard Overview
        </a>
        <a href="{{ route('admin.verifications') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-receipt"></i> Orders & Receipts
        </a>
        <a href="{{ route('admin.products.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-journal-bookmark-fill"></i> Products
        </a>
        <a href="{{ route('admin.categories.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-tags-fill"></i> Category Management
        </a>
        <a href="{{ route('admin.bundles.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-box2-heart-fill"></i> Product Bundles
        </a>
        <a href="{{ route('admin.settings.checkout') }}" class="px-4 sm:px-5 py-3 border-b-2 border-[#7C3AED] text-[#312E81] font-black flex items-center gap-2 bg-purple-50/50 rounded-t-2xl flex-shrink-0">
            <i class="bi bi-sliders text-[#7C3AED]"></i> Checkout Settings
        </a>
        @if(Auth::user()->isSuperAdmin())
            <a href="{{ route('admin.users.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
                <i class="bi bi-shield-lock-fill"></i> Staff Logins
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl text-xs flex items-center gap-2">
            <i class="bi bi-check-circle-fill text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Settings Form -->
        <div class="lg:col-span-7">
            <form action="{{ route('admin.settings.checkout.update') }}" method="POST" class="bg-white p-6 sm:p-8 rounded-3xl border border-purple-200/80 shadow-sm space-y-6">
                @csrf

                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#7C3AED] bg-purple-50 px-2.5 py-1 rounded-md mb-2 inline-block">Order Rules</span>
                    <h3 class="font-whimsical text-xl font-bold text-[#312E81] mb-1">Minimum Order Quantity ("Fill Your Box")</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Control how many items a customer must have in their cart before checkout becomes available. Customers cannot checkout until their box reaches this count.
                    </p>
                </div>

                <div class="p-5 bg-purple-50/50 rounded-2xl border border-purple-100 space-y-4">
                    <div>
                        <label class="block text-slate-800 text-xs font-bold mb-2">
                            Minimum Required Items per Order:
                        </label>
                        <div class="flex items-center gap-3">
                            <input 
                                type="number" 
                                id="minOrderInput"
                                name="checkout_min_order_quantity" 
                                value="{{ old('checkout_min_order_quantity', $minOrderQty) }}" 
                                min="1" 
                                max="100" 
                                required
                                oninput="updateLivePreview(this.value)"
                                class="w-32 border border-slate-300 px-4 py-3 rounded-xl font-extrabold text-base text-center text-[#312E81] focus:ring-2 focus:ring-[#7C3AED] focus:outline-none bg-white shadow-sm"
                            >
                            <span class="text-xs text-slate-600 font-semibold">items minimum</span>
                        </div>
                        @error('checkout_min_order_quantity')
                            <p class="text-rose-600 text-[11px] mt-1.5 font-bold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="text-[11px] text-slate-500 space-y-1">
                        <p class="flex items-center gap-1.5 font-medium"><i class="bi bi-info-circle text-[#7C3AED]"></i> Applies to the <strong>total number of eligible items</strong> in the cart, not the total monetary value.</p>
                        <p class="flex items-center gap-1.5 font-medium"><i class="bi bi-check-all text-emerald-600"></i> Individual products inside a bundle automatically count toward this minimum (e.g., a 5-item bundle counts as 5 items), and so do the items in a set (e.g., a 3-puzzle set counts as 3).</p>
                    </div>
                </div>

                <div class="p-5 bg-emerald-50/60 rounded-2xl border border-emerald-100 space-y-4">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-md mb-2 inline-block">Delivery</span>
                        <h3 class="font-whimsical text-lg font-bold text-[#312E81] mb-1">Delivery zones and fees</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">At checkout, the customer picks their state and sees the zones that cover it, with the fee and delivery time. If two zones cover the same state (for example Lagos Mainland and Lagos Island), the customer chooses one. Fees also show on product pages, in the cart, in the FAQ and to Google. Orders already placed keep the fee they were charged.</p>
                    </div>
                    @if($errors->has('zones') || $errors->has('zones.*'))
                        <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-xl px-4 py-3 text-[12px] font-bold space-y-1">
                            @foreach(array_unique(array_merge($errors->get('zones'), \Illuminate\Support\Arr::flatten($errors->get('zones.*')))) as $msg)
                                <p>{{ $msg }}</p>
                            @endforeach
                        </div>
                    @endif
                    <div id="zoneRows" class="space-y-3">
                        @foreach(array_values(old('zones', $zones)) as $i => $zone)
                            @include('admin.settings.partials.zone-row', ['i' => $i, 'zone' => \App\Support\Delivery::normalize((array) $zone)])
                        @endforeach
                    </div>
                    <button type="button" onclick="addZoneRow()" class="bg-white border border-emerald-300 hover:bg-emerald-50 text-emerald-800 font-bold px-4 py-2.5 rounded-xl text-xs inline-flex items-center gap-1.5"><i class="bi bi-plus-lg"></i> Add a delivery zone</button>
                    <template id="zoneRowTemplate">@include('admin.settings.partials.zone-row', ['i' => '__I__', 'zone' => null])</template>
                </div>

                <div class="p-5 bg-amber-50/60 rounded-2xl border border-amber-100 space-y-4">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700 bg-amber-100 px-2.5 py-1 rounded-md mb-2 inline-block">Pre-orders</span>
                        <h3 class="font-whimsical text-lg font-bold text-[#312E81] mb-1">Sell everything as pre-order</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">When switched on, every product shows a "Pre-order" label, the cart and checkout explain the processing time, and new orders are marked as pre-orders.</p>
                    </div>
                    <label class="flex items-center gap-3 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="hidden" name="preorder_enabled" value="0">
                        <input type="checkbox" name="preorder_enabled" value="1" {{ old('preorder_enabled', $preorderEnabled) ? 'checked' : '' }} class="w-4 h-4 accent-[#7C3AED]">
                        Pre-order mode is on
                    </label>
                    <div>
                        <label class="block text-slate-800 text-xs font-bold mb-2">Processing time (working days):</label>
                        <input type="number" name="preorder_processing_days" value="{{ old('preorder_processing_days', $preorderDays) }}" min="1" max="90" required class="w-32 border border-slate-300 px-4 py-3 rounded-xl font-extrabold text-base text-center text-[#312E81] focus:ring-2 focus:ring-[#7C3AED] focus:outline-none bg-white shadow-sm">
                        @error('preorder_processing_days')
                            <p class="text-rose-600 text-[11px] mt-1.5 font-bold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="p-5 bg-sky-50/60 rounded-2xl border border-sky-100 space-y-4">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-700 bg-sky-100 px-2.5 py-1 rounded-md mb-2 inline-block">Currencies</span>
                        <h3 class="font-whimsical text-lg font-bold text-[#312E81] mb-1">Show prices in other currencies</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Visitors abroad can switch the site to US Dollars, British Pounds or Euros to see approximate prices. Customers always pay in naira; their bank converts the amount. Update the rates from time to time so the estimates stay close.</p>
                    </div>
                    <label class="flex items-center gap-3 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="hidden" name="currency_display_enabled" value="0">
                        <input type="checkbox" name="currency_display_enabled" value="1" {{ old('currency_display_enabled', $currencyEnabled) ? 'checked' : '' }} class="w-4 h-4 accent-[#7C3AED]">
                        Show the currency switcher on the site
                    </label>
                    <div class="grid sm:grid-cols-3 gap-4">
                        @foreach(\App\Support\Currency::DEFAULT_RATES as $code => $default)
                            <div>
                                <label class="block text-slate-800 text-xs font-bold mb-2">₦ per 1 {{ \App\Support\Currency::SYMBOLS[$code] }} ({{ $code }}):</label>
                                <input type="number" name="currency_rates[{{ $code }}]" value="{{ old('currency_rates.' . $code, (int) round($currencyRates[$code])) }}" min="1" max="100000" step="1" required class="w-36 border border-slate-300 px-4 py-3 rounded-xl font-extrabold text-base text-center text-[#312E81] focus:ring-2 focus:ring-[#7C3AED] focus:outline-none bg-white shadow-sm">
                                @error('currency_rates.' . $code)<p class="text-rose-600 text-[11px] mt-1.5 font-bold">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end pt-2">
                    <button type="submit" class="bg-[#312E81] hover:bg-indigo-950 text-[#FACC15] font-extrabold px-7 py-3.5 rounded-2xl shadow-md transition flex items-center gap-2 text-xs">
                        <i class="bi bi-check-circle-fill"></i> Save Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Live Customer Experience Preview -->
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-white p-6 rounded-3xl border border-purple-200/80 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h4 class="font-whimsical font-bold text-[#312E81] text-sm flex items-center gap-2">
                        <i class="bi bi-eye-fill text-[#7C3AED]"></i> Live Customer Preview
                    </h4>
                    <span class="text-[10px] text-slate-400 font-mono">Interactive</span>
                </div>

                <p class="text-[11px] text-slate-500">
                    Here is how the <strong>"Fill Your Box"</strong> experience looks to shoppers when the minimum is set to <span id="previewMinText" class="font-bold text-[#7C3AED]">{{ $minOrderQty }}</span>:
                </p>

                <!-- State A: Incomplete Box -->
                <div class="p-4 rounded-2xl bg-amber-50/80 border border-amber-200/80 space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-extrabold text-amber-900 flex items-center gap-1.5">
                            <i class="bi bi-box-seam text-amber-600"></i> Fill Your Box
                        </span>
                        <span class="font-bold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full text-[10px]">
                            <span id="previewPartialCount">2</span> / <span class="previewMinVar">{{ $minOrderQty }}</span> items added
                        </span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="w-full bg-amber-200/60 rounded-full h-2.5 overflow-hidden">
                        <div id="previewProgressBar" class="bg-amber-500 h-2.5 rounded-full transition-all duration-300" style="width: {{ min(100, round((2 / max(1, $minOrderQty)) * 100)) }}%"></div>
                    </div>

                    <p id="previewPromptMessage" class="text-[11px] text-amber-800 font-medium">
                        Add <span id="previewRemaining" class="font-bold">{{ max(1, $minOrderQty - 2) }}</span> more item to complete your box.
                    </p>
                    <span class="inline-block bg-slate-200 text-slate-500 text-[10px] font-bold px-3 py-1 rounded-xl cursor-not-allowed">
                        <i class="bi bi-lock-fill mr-1"></i> Checkout Disabled
                    </span>
                </div>

                <!-- State B: Full Box -->
                <div class="p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200/80 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-extrabold text-emerald-900 flex items-center gap-1.5">
                            <i class="bi bi-check-circle-fill text-emerald-600"></i> Your box is full!
                        </span>
                        <span class="font-bold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-full text-[10px]">
                            <span class="previewMinVar">{{ $minOrderQty }}</span> / <span class="previewMinVar">{{ $minOrderQty }}</span> items
                        </span>
                    </div>

                    <div class="w-full bg-emerald-200/60 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-emerald-500 h-2.5 rounded-full w-full"></div>
                    </div>

                    <p class="text-[11px] text-emerald-800 font-medium">
                        Your box is full! You can checkout now or add more items.
                    </p>
                    <span class="inline-block bg-[#312E81] text-[#FACC15] text-[10px] font-bold px-3 py-1.5 rounded-xl shadow-sm">
                        Proceed to Checkout <i class="bi bi-arrow-right"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateLivePreview(minVal) {
    const min = parseInt(minVal) || 1;
    document.getElementById('previewMinText').textContent = min;
    
    document.querySelectorAll('.previewMinVar').forEach(el => {
        el.textContent = min;
    });

    const current = Math.max(1, min - 1);
    document.getElementById('previewPartialCount').textContent = current;
    
    const remaining = Math.max(1, min - current);
    document.getElementById('previewRemaining').textContent = remaining;

    const percent = Math.min(100, Math.round((current / min) * 100));
    document.getElementById('previewProgressBar').style.width = percent + '%';
    document.getElementById('previewPromptMessage').innerHTML = `Add <strong>${remaining}</strong> more item${remaining > 1 ? 's' : ''} to complete your box.`;
}
</script>
<script>
    let zoneCounter = {{ count(old('zones', $zones)) + 1 }};
    function addZoneRow() {
        const html = document.getElementById('zoneRowTemplate').innerHTML.replaceAll('__I__', 'n' + (zoneCounter++));
        document.getElementById('zoneRows').insertAdjacentHTML('beforeend', html);
    }
    function removeZoneRow(btn) {
        if (document.querySelectorAll('#zoneRows .zone-row').length <= 1) { alert('You need at least one delivery zone.'); return; }
        if (confirm('Remove this delivery zone? It is only removed when you save.')) btn.closest('.zone-row').remove();
    }
    function toggleZoneStates(box) {
        box.closest('.zone-row').querySelector('.zone-states').classList.toggle('hidden', box.checked);
    }
    function countZoneStates(box) {
        const row = box.closest('.zone-row');
        const names = [...row.querySelectorAll('.zone-states input:checked')].map((i) => i.value);
        row.querySelector('.zone-state-count').textContent = names.length ? names.join(', ') : 'none chosen yet';
    }
</script>
@endsection
