@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
<div class="max-w-6xl mx-auto">
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h1 class="font-fun text-[30px] sm:text-[42px] font-semibold text-ink leading-tight">Checkout & Order Placement</h1>
            <p class="text-[15px] text-slate-500">Complete your shipping details and select your preferred payment method.</p>
            @include('storefront.partials.preorder-notice', ['class' => 'mt-3'])
        </div>

        @guest
            <div class="bg-lilac text-ink px-4 py-3 rounded-2xl text-[13px] flex items-center gap-2 w-full md:w-auto">
                <i class="bi bi-info-circle-fill text-grape text-base flex-shrink-0"></i>
                <span>Have an account? <a href="{{ route('login') }}" class="font-bold underline">Log in</a> to auto-fill details!</span>
            </div>
        @else
            <div class="bg-lilac text-ink px-4 py-3 rounded-2xl text-[13px] font-bold flex items-center gap-2 w-full md:w-auto">
                <i class="bi bi-person-check-fill text-grape text-base flex-shrink-0"></i>
                <span>Logged in as {{ auth()->user()->name }}</span>
            </div>
        @endguest
    </div>

    <form action="{{ route('checkout.process') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8">

            <div class="lg:col-span-8 space-y-5">
                <!-- Step 1 -->
                <div class="bg-white p-5 sm:p-7 rounded-[24px] shadow-soft">
                    <h3 class="font-fun font-semibold text-ink text-[20px] mb-5 flex items-center gap-3">
                        <span class="w-8 h-8 bg-ink text-sun rounded-full text-[13px] flex items-center justify-center font-sans font-bold">1</span>
                        Customer & Delivery Address
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="field-label">Full Name *</label>
                            <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()->name ?? '') }}" placeholder="e.g. Adebayo Johnson" class="field">
                        </div>
                        <div>
                            <label class="field-label">Email Address *</label>
                            <input type="email" name="customer_email" required value="{{ old('customer_email', auth()->user()->email ?? '') }}" placeholder="e.g. adebayo@example.com" class="field">
                        </div>
                        <div class="md:col-span-2">
                            <label class="field-label">Phone Number (Required for Courier Delivery) *</label>
                            <input type="text" name="customer_phone" required value="{{ old('customer_phone', auth()->user()->phone ?? '') }}" placeholder="e.g. 08164254442" class="field">
                        </div>
                        <div class="md:col-span-2">
                            <label class="field-label">Delivery Address *</label>
                            <textarea name="shipping_address" rows="2" required placeholder="House number, street name, landmark..." class="field">{{ old('shipping_address', $user->address ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="field-label">City / Town *</label>
                            <input type="text" name="city" required value="{{ old('city', $user->city ?? '') }}" placeholder="e.g. Ikeja, Lekki" class="field">
                        </div>
                        <div>
                            <label class="field-label">State *</label>
                            <select name="state" id="stateSelect" required onchange="showZonesForState(this.value)" class="field">
                                <option value="">Choose your state</option>
                                @foreach($states as $stateName)
                                    <option value="{{ $stateName }}" {{ $selectedState === $stateName ? 'selected' : '' }}>{{ $stateName }}</option>
                                @endforeach
                            </select>
                            @error('state')<p class="text-rose-600 text-[12px] mt-1 font-bold">Please choose your state from the list.</p>@enderror
                        </div>
                        @unless(\App\Support\Delivery::nationwide())
                            <div class="md:col-span-2 flex items-start gap-3 text-[13px] text-slate-700 bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3">
                                <i class="bi bi-whatsapp text-[#25D366] text-[18px] leading-none mt-0.5"></i>
                                <p>We deliver within {{ \App\Support\Delivery::areaNames() }} at the moment. <strong class="text-ink">Ordering from outside {{ \App\Support\Delivery::areaNames() }}?</strong> We'd still love to help: <a href="{{ \App\Support\Delivery::outsideAreaWhatsApp() }}" target="_blank" rel="noopener" class="font-bold text-emerald-700 underline">message us on WhatsApp</a> and we'll help you place your order.</p>
                            </div>
                        @endunless
                        <div class="md:col-span-2">
                            <label class="field-label">Special Delivery Instructions / Notes (Optional)</label>
                            <textarea name="special_instructions" rows="2" placeholder="e.g. Please deliver after 2 PM or leave with security gate..." class="field">{{ old('special_instructions') }}</textarea>
                        </div>
                        @auth
                            <label class="md:col-span-2 flex items-center gap-2.5 text-[13px] font-semibold text-slate-700 cursor-pointer">
                                <input type="hidden" name="save_address" value="0">
                                <input type="checkbox" name="save_address" value="1" {{ old('save_address', '1') ? 'checked' : '' }} class="w-4 h-4 accent-[#7C3AED]">
                                Save this address to my account for next time
                            </label>
                        @endauth
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="bg-white p-5 sm:p-7 rounded-[24px] shadow-soft">
                    <h3 class="font-fun font-semibold text-ink text-[20px] mb-5 flex items-center gap-3">
                        <span class="w-8 h-8 bg-ink text-sun rounded-full text-[13px] flex items-center justify-center font-sans font-bold">2</span>
                        Shipping & Delivery Option
                    </h3>
                    <p id="zonePrompt" class="{{ $zoneChosen ? 'hidden' : '' }} text-[13px] text-slate-500 bg-lilac/60 rounded-2xl px-4 py-3 mb-3"><i class="bi bi-geo-alt-fill text-grape mr-1"></i> <span id="zonePromptText">{{ $selectedState ? 'Choose your delivery area below to see your delivery fee.' : 'Choose your state above to see the delivery options and fee.' }}</span></p>
                    <p id="zoneNone" class="hidden text-[13px] text-amber-900 bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3"><i class="bi bi-info-circle-fill mr-1"></i> Ordering from outside our delivery areas? Please <a href="https://wa.me/2348164254442" target="_blank" rel="noopener" class="font-bold underline">message us on WhatsApp</a> and we'll help you place your order.</p>
                    <div id="zoneOptions" class="grid sm:grid-cols-2 gap-3 text-[13px]">
                        @foreach($zones as $zone)
                            @php $zoneStates = \App\Support\Delivery::statesServedBy($zone); $days = \App\Support\Delivery::daysLabel($zone); @endphp
                            <label data-zone-states='@json($zoneStates)' class="zone-option hidden flex items-start justify-between gap-3 p-4 border-2 border-ink/10 rounded-2xl cursor-pointer hover:border-grape/50 transition has-[:checked]:border-grape has-[:checked]:bg-lilac">
                                <div class="flex items-start gap-3">
                                    <input type="radio" name="delivery_zone" value="{{ $zone['id'] }}" data-fee="{{ (int) $zone['fee'] }}" {{ old('delivery_zone') === $zone['id'] ? 'checked' : '' }} required onchange="updateShippingFee({{ (int) $zone['fee'] }})" class="mt-1 accent-[#7C3AED]">
                                    <div>
                                        <p class="font-bold text-ink text-[14px]">{{ $zone['name'] }}</p>
                                        @if($zone['note'])<p class="text-[12px] text-slate-500 mt-0.5">{{ $zone['note'] }}</p>@endif
                                        <p class="text-[12px] text-slate-500 mt-0.5">{{ $days ? 'Delivery in ' . $days : '' }}{{ $days && \App\Support\Preorder::enabled() ? ', after the ' . \App\Support\Preorder::window() . ' pre-order processing' : (\App\Support\Preorder::enabled() ? 'Delivered after the ' . \App\Support\Preorder::window() . ' pre-order processing' : '') }}</p>
                                    </div>
                                </div>
                                <span class="font-bold text-ink price-convertible flex-shrink-0" data-price-ngn="{{ $zone['fee'] }}">{{ \App\Support\Delivery::naira($zone['fee']) }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('delivery_zone')<p class="text-rose-600 text-[12px] mt-2 font-bold">{{ $message }}</p>@enderror
                    <label class="mt-4 flex items-start justify-between gap-3 p-4 border-2 border-ink/10 rounded-2xl cursor-pointer hover:border-grape/50 transition has-[:checked]:border-grape has-[:checked]:bg-lilac text-[13px]">
                        <div class="flex items-start gap-3">
                            <input type="checkbox" name="add_box" value="1" {{ old('add_box') ? 'checked' : '' }} onchange="updateBoxFee(this.checked)" class="mt-1 accent-[#7C3AED]">
                            <div>
                                <p class="font-bold text-ink text-[14px]"><i class="bi bi-box2-heart-fill text-amber-500"></i> Add a Box <span class="font-semibold text-slate-400 text-[12px]">(Optional)</span></p>
                                <p class="text-[12px] text-slate-500 mt-0.5">Have your order packed in an 800byPD box</p>
                            </div>
                        </div>
                        <span class="font-bold text-ink price-convertible flex-shrink-0" data-price-ngn="{{ $boxFee }}">₦{{ number_format($boxFee) }}</span>
                    </label>
                </div>

                <!-- Step 3 -->
                <div class="bg-white p-5 sm:p-7 rounded-[24px] shadow-soft">
                    <h3 class="font-fun font-semibold text-ink text-[20px] mb-5 flex items-center gap-3">
                        <span class="w-8 h-8 bg-ink text-sun rounded-full text-[13px] flex items-center justify-center font-sans font-bold">3</span>
                        Select Payment Gateway / Method
                    </h3>
                    <div class="space-y-3 text-[13px]">
                        <label class="flex items-center justify-between gap-3 p-4 border-2 border-ink/10 rounded-2xl cursor-pointer hover:border-grape/50 transition has-[:checked]:border-grape has-[:checked]:bg-lilac">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="paystack" checked onclick="toggleBankTransferUpload(false)" class="accent-[#7C3AED]">
                                <div>
                                    <p class="font-bold text-ink text-[14px]">Paystack (Instant Online Payment)</p>
                                    <p class="text-[12px] text-slate-500 mt-0.5">Pay online by card, bank transfer or USSD</p>
                                </div>
                            </div>
                            <span class="w-10 h-10 rounded-xl bg-white flex items-center justify-center flex-shrink-0"><i class="bi bi-lightning-charge-fill text-amber-500 text-lg"></i></span>
                        </label>
                        <label class="flex items-center justify-between gap-3 p-4 border-2 border-ink/10 rounded-2xl cursor-pointer hover:border-grape/50 transition has-[:checked]:border-grape has-[:checked]:bg-lilac">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="card" onclick="toggleBankTransferUpload(false)" class="accent-[#7C3AED]">
                                <div>
                                    <p class="font-bold text-ink text-[14px]">Debit / Credit Card (Visa, Mastercard, Verve)</p>
                                    <p class="text-[12px] text-slate-500 mt-0.5">Secure 3D Card authentication</p>
                                </div>
                            </div>
                            <span class="w-10 h-10 rounded-xl bg-white flex items-center justify-center flex-shrink-0"><i class="bi bi-credit-card-fill text-grape text-lg"></i></span>
                        </label>
                        <label class="flex items-center justify-between gap-3 p-4 border-2 border-ink/10 rounded-2xl cursor-pointer hover:border-grape/50 transition has-[:checked]:border-grape has-[:checked]:bg-lilac">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="bank_transfer" onclick="toggleBankTransferUpload(true)" class="accent-[#7C3AED]">
                                <div>
                                    <p class="font-bold text-ink text-[14px]">Direct GTBank Transfer (With Receipt Upload)</p>
                                    <p class="text-[12px] text-slate-500 mt-0.5">Transfer directly to GTBank & upload proof of payment</p>
                                </div>
                            </div>
                            <span class="w-10 h-10 rounded-xl bg-white flex items-center justify-center flex-shrink-0"><i class="bi bi-bank text-grape text-lg"></i></span>
                        </label>
                    </div>

                    <p id="paystackFeeNote" class="mt-3 flex items-start gap-2 text-[12px] text-slate-500 leading-relaxed"><i class="bi bi-info-circle text-grape mt-px"></i><span>Online payments through Paystack may include a small processing fee, shown on the Paystack payment page before you pay.</span></p>

                    <div id="bank_transfer_section" class="hidden mt-4 p-5 bg-peach rounded-2xl space-y-4 text-[13px]">
                        <div>
                            <p class="font-bold text-ink mb-2"><i class="bi bi-bank mr-1"></i> Bank Account for Transfer:</p>
                            <div class="grid sm:grid-cols-3 gap-2">
                                <div class="bg-white rounded-xl px-3 py-2.5"><span class="block text-[11px] text-slate-400 font-semibold">Bank Name</span><strong class="text-ink">{{ config('services.bank.name') }}</strong></div>
                                <div class="bg-white rounded-xl px-3 py-2.5"><span class="block text-[11px] text-slate-400 font-semibold">Account Number</span><strong class="font-mono text-[15px] text-ink">{{ config('services.bank.account_number') }}</strong></div>
                                <div class="bg-white rounded-xl px-3 py-2.5"><span class="block text-[11px] text-slate-400 font-semibold">Account Name</span><strong class="text-ink">{{ config('services.bank.account_name') }}</strong></div>
                            </div>
                        </div>
                        <div>
                            <label class="field-label">Upload Payment Receipt Screenshot *</label>
                            <input type="file" name="receipt" accept="image/*,.pdf" class="w-full text-[13px] bg-white p-2.5 rounded-xl file:mr-3 file:h-9 file:px-4 file:rounded-full file:border-0 file:bg-ink file:text-white file:font-bold file:text-[12px]">
                            <span class="text-[12px] text-slate-500 mt-1.5 block">Supported file formats: JPG, PNG, PDF (Max size 4MB)</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-4">
                <div class="bg-white p-6 rounded-[24px] shadow-soft space-y-5 lg:sticky lg:top-28">
                    <div class="flex items-center justify-between">
                        <h3 class="font-fun font-semibold text-ink text-[22px]">Your Box</h3>
                        <span class="bg-mint text-emerald-800 text-[11px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1">
                            <i class="bi bi-check-circle-fill text-emerald-600"></i> {{ $box['total_items'] ?? count($cart) }} Items (Full)
                        </span>
                    </div>

                    <div class="space-y-3 max-h-64 overflow-y-auto pr-1">
                        @foreach($cart as $item)
                            @php
                                $sumImg = $item['image'] ?? null;
                                if ($sumImg && !str_starts_with($sumImg, 'http') && !str_starts_with($sumImg, '/')) { $sumImg = asset('storage/' . $sumImg); }
                                $sumImg = $sumImg ?: asset('images/products/placeholder.svg');
                            @endphp
                            <div class="flex items-center gap-3">
                                <div class="relative w-14 h-14 rounded-xl bg-lilac p-1 flex items-center justify-center flex-shrink-0">
                                    <img src="{{ $sumImg }}" alt="" class="max-h-full max-w-full object-contain rounded" onerror="this.onerror=null; this.src='{{ asset('images/products/placeholder.svg') }}';">
                                    <span class="absolute -top-1.5 -right-1.5 bg-ink text-white text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center">{{ $item['quantity'] }}</span>
                                </div>
                                <div class="min-w-0 flex-1 text-[12px]">
                                    <span class="font-bold text-ink block leading-tight line-clamp-2">{{ $item['name'] }}</span>
                                    @if(!empty($item['variation_name']))
                                        <span class="text-[11px] text-grape">{{ $item['variation_name'] }} • </span>
                                    @endif
                                    <span class="text-slate-400 text-[11px]">Qty: {{ $item['quantity'] }}</span>
                                </div>
                                <span class="font-extrabold text-ink text-[13px] flex-shrink-0 price-convertible" data-price-ngn="{{ $item['price'] * $item['quantity'] }}">₦{{ number_format($item['price'] * $item['quantity'], 2) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-2.5 text-[14px] border-t border-ink/10 pt-4">
                        <div class="flex justify-between text-slate-600">
                            <span>Items Subtotal</span>
                            <span class="font-bold text-ink price-convertible" data-price-ngn="{{ $subtotal }}">₦{{ number_format($subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Delivery Fee</span>
                            <span id="shippingFeePending" class="{{ $zoneChosen ? 'hidden' : '' }} text-[12px] font-semibold text-slate-400">{{ $selectedState ? 'Choose your delivery area' : 'Choose your state' }}</span>
                            <span id="shippingFeeDisplay" class="{{ $zoneChosen ? '' : 'hidden' }} font-bold text-ink price-convertible" data-price-ngn="{{ $shippingFee }}">₦{{ number_format($shippingFee) }}</span>
                        </div>
                        <div id="boxFeeRow" class="{{ old('add_box') ? '' : 'hidden' }} flex justify-between text-slate-600">
                            <span>Box</span>
                            <span class="font-bold text-ink price-convertible" data-price-ngn="{{ $boxFee }}">₦{{ number_format($boxFee, 2) }}</span>
                        </div>
                        <div class="flex justify-between items-baseline text-ink border-t border-ink/10 pt-3">
                            <span class="font-bold">Total Payable</span>
                            <span id="totalPayableDisplay" class="price-convertible font-fun font-semibold text-[26px]" data-price-ngn="{{ $subtotal + $shippingFee }}">₦{{ number_format($subtotal + $shippingFee, 2) }}</span>
                        </div>
                        <p class="currency-note hidden text-[11px] text-slate-500 text-right">Approximate amount. You pay in naira (₦).</p>
                    </div>

                    <button type="submit" class="w-full bg-ink hover:bg-inkdeep text-white font-bold h-[52px] rounded-full text-[14px] flex items-center justify-center gap-2 shadow-lift transition">
                        Place Order & Proceed <i class="bi bi-arrow-right"></i>
                    </button>

                    <p class="text-[12px] text-slate-500 text-center leading-relaxed">By placing your order, you agree to our <a href="{{ route('legal.terms') }}" target="_blank" class="text-grape font-bold hover:underline">Terms &amp; Conditions</a> and <a href="{{ route('legal.privacy') }}" target="_blank" class="text-grape font-bold hover:underline">Privacy Policy</a>.</p>

                    <div class="flex items-center justify-center gap-4 text-[11px] text-slate-400 font-semibold">
                        <span class="flex items-center gap-1"><i class="bi bi-shield-lock-fill text-emerald-500"></i> Paystack SSL Secured</span>
                        <span class="flex items-center gap-1"><i class="bi bi-credit-card-fill text-sun"></i> Cards, Direct Transfer &amp; USSD</span>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    let currentSubtotal = {{ $subtotal }};
    let currentShipping = {{ (int) $shippingFee }};
    let currentBoxFee = {{ old('add_box') ? (float) $boxFee : 0 }};
    const BOX_FEE = {{ $boxFee }};
    function toggleBankTransferUpload(show) {
        document.getElementById('bank_transfer_section').classList.toggle('hidden', !show);
        document.getElementById('paystackFeeNote').classList.toggle('hidden', show);
    }

    function updateShippingFee(fee) {
        currentShipping = fee;
        document.getElementById('shippingFeeDisplay').setAttribute('data-price-ngn', fee);
        document.getElementById('shippingFeeDisplay').classList.remove('hidden');
        document.getElementById('shippingFeePending').classList.add('hidden');
        document.getElementById('zonePrompt').classList.add('hidden');
        refreshTotal();
    }

    // Show only the delivery zones that serve the chosen state. The customer picks one (unless there's only one).
    function showZonesForState(state) {
        const options = [...document.querySelectorAll('.zone-option')];
        let visible = [];
        options.forEach((opt) => {
            const show = !!state && JSON.parse(opt.dataset.zoneStates).includes(state);
            opt.classList.toggle('hidden', !show);
            const radio = opt.querySelector('input');
            radio.disabled = !show;
            if (!show) radio.checked = false;
            if (show) visible.push(radio);
        });
        document.getElementById('zoneNone').classList.toggle('hidden', !state || visible.length > 0);
        const chosen = visible.find((r) => r.checked) || (visible.length === 1 ? visible[0] : null);
        const hasFee = !!chosen;
        document.getElementById('zonePrompt').classList.toggle('hidden', hasFee || (!!state && !visible.length));
        document.getElementById('zonePromptText').textContent = state ? 'Choose your delivery area below to see your delivery fee.' : 'Choose your state above to see the delivery options and fee.';
        document.getElementById('shippingFeePending').textContent = state ? 'Choose your delivery area' : 'Choose your state';
        if (chosen) { chosen.checked = true; currentShipping = parseInt(chosen.dataset.fee, 10); } else { currentShipping = 0; }
        document.getElementById('shippingFeeDisplay').classList.toggle('hidden', !hasFee);
        document.getElementById('shippingFeePending').classList.toggle('hidden', hasFee);
        document.getElementById('shippingFeeDisplay').setAttribute('data-price-ngn', currentShipping);
        refreshTotal();
    }
    document.addEventListener('DOMContentLoaded', () => showZonesForState(document.getElementById('stateSelect').value));

    function updateBoxFee(checked) {
        currentBoxFee = checked ? BOX_FEE : 0;
        document.getElementById('boxFeeRow').classList.toggle('hidden', !checked);
        refreshTotal();
    }

    function refreshTotal() {
        document.getElementById('totalPayableDisplay').setAttribute('data-price-ngn', currentSubtotal + currentShipping + currentBoxFee);

        changeCurrency(currentCurrency());
    }
</script>
@endsection
