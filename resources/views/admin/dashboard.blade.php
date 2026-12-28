@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 sm:space-y-8">
    <!-- Admin Header & Actions -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-amber-200/60 pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="bg-[#FBBF24] text-[#2D1B4E] font-black px-2.5 py-0.5 rounded-full text-[10px] uppercase">Admin Management Panel</span>
                <span class="text-xs text-slate-500 font-mono">/admin</span>
            </div>
            <h1 class="font-whimsical font-bold text-2xl sm:text-3xl text-slate-900">Dashboard</h1>
            <p class="text-xs text-slate-500">Sales, visitors, abandoned carts, best sellers and the latest orders.</p>
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('admin.products.create') }}" class="bg-[#2D1B4E] hover:bg-purple-900 text-[#FBBF24] font-extrabold px-4 py-2.5 rounded-2xl text-xs flex items-center justify-center gap-2 shadow-md transition w-full sm:w-auto">
                <i class="bi bi-plus-circle-fill text-sm"></i> Add New Product
            </a>
            <a href="{{ route('admin.verifications') }}" class="bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold px-4 py-2.5 rounded-2xl text-xs transition flex items-center justify-center gap-1.5 w-full sm:w-auto">
                <i class="bi bi-receipt text-sm"></i> Orders & Receipts
                @if($pendingVerifications > 0)
                    <span class="bg-rose-600 text-white font-black px-1.5 py-0.5 rounded-full text-[10px]">{{ $pendingVerifications }}</span>
                @endif
            </a>
            <a href="{{ route('home') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-2.5 rounded-2xl text-xs transition flex items-center justify-center gap-1.5 w-full sm:w-auto">
                <i class="bi bi-shop text-sm"></i> Public Storefront
            </a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex overflow-x-auto border-b border-slate-200 gap-2 text-xs font-bold whitespace-nowrap pb-0.5 scrollbar-none">
        <a href="{{ route('admin.dashboard') }}" class="px-4 sm:px-5 py-3 border-b-2 border-[#7C3AED] text-[#312E81] font-black flex items-center gap-2 bg-purple-50/50 rounded-t-2xl flex-shrink-0">
            <i class="bi bi-speedometer2 text-[#7C3AED]"></i> Dashboard Overview
        </a>
        <a href="{{ route('admin.verifications') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-receipt"></i> Orders & Payment Receipts
            @if($pendingVerifications > 0)
                <span class="bg-amber-500 text-white font-black px-1.5 py-0.2 rounded-full text-[9px]">{{ $pendingVerifications }}</span>
            @endif
        </a>
        <a href="{{ route('admin.products.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-journal-bookmark-fill"></i> Product Catalog Management
        </a>
        <a href="{{ route('admin.categories.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-tags-fill"></i> Category Management
        </a>
        <a href="{{ route('admin.bundles.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-box2-heart-fill"></i> Product Bundles
        </a>
        <a href="{{ route('admin.settings.checkout') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
            <i class="bi bi-sliders"></i> Checkout Settings
        </a>
        @if(Auth::user()->isSuperAdmin())
            <a href="{{ route('admin.users.index') }}" class="px-4 sm:px-5 py-3 border-b-2 border-transparent text-slate-500 hover:text-slate-900 flex items-center gap-2 flex-shrink-0">
                <i class="bi bi-shield-lock-fill"></i> Admin & Staff Logins
            </a>
        @endif
    </div>

    @php
        $naira = fn ($v) => '₦' . number_format((float) $v, 0);
        $card = 'bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm';
        $tile = 'bg-white p-5 rounded-3xl border border-slate-200 shadow-sm';
        $change = function ($pct) {
            if ($pct === null) return '<span class="text-slate-400">no earlier data</span>';
            $up = $pct >= 0;
            return '<span class="' . ($up ? 'text-emerald-700' : 'text-rose-700') . '"><i class="bi bi-arrow-' . ($up ? 'up' : 'down') . '-right"></i> ' . abs($pct) . '% vs previous period</span>';
        };
        $funnelTop = max(1, $funnel[0]['count']);
    @endphp

    <!-- Period filter -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="font-bold text-slate-900 text-lg">Store performance</h2>
            <p class="text-xs text-slate-500">
                Money figures count <strong>paid orders only</strong>.
                @if($testOrderCount > 0) {{ $testOrderCount }} Paystack test-mode {{ \Illuminate\Support\Str::plural('order', $testOrderCount) }} {{ $testOrderCount === 1 ? 'is' : 'are' }} left out. @endif
                Times are Lagos time.
            </p>
        </div>
        <div class="flex flex-wrap gap-1.5 bg-slate-100 p-1 rounded-2xl text-xs font-bold" role="group" aria-label="Date range">
            @foreach($ranges as $key => $label)
                <a href="{{ route('admin.dashboard', ['range' => $key]) }}"
                   class="px-3 py-1.5 rounded-xl transition {{ $range === (string) $key ? 'bg-white text-ink shadow-sm' : 'text-slate-500 hover:text-slate-800' }}"
                   @if($range === (string) $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <!-- Sales tiles -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="{{ $tile }}">
            <div class="text-xs font-bold text-slate-500 mb-1">Revenue (paid)</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ $naira($sales['revenue']) }}</div>
            <div class="text-[11px] font-semibold mt-1">{!! $change($sales['revenue_change']) !!}</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-xs font-bold text-slate-500 mb-1">Paid orders</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ number_format($sales['paid_orders']) }}</div>
            <div class="text-[11px] font-semibold mt-1">{!! $change($sales['orders_change']) !!}</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-xs font-bold text-slate-500 mb-1">Average order value</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ $naira($sales['avg_order']) }}</div>
            <div class="text-[11px] font-semibold text-slate-500 mt-1">{{ number_format($sales['customers']) }} paying {{ \Illuminate\Support\Str::plural('customer', $sales['customers']) }}</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-xs font-bold text-slate-500 mb-1">All-time revenue</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ $naira($sales['all_time_revenue']) }}</div>
            <div class="text-[11px] font-semibold text-slate-500 mt-1">{{ number_format($sales['all_time_orders']) }} paid orders · {{ $activeProducts }} products live</div>
        </div>
        <a href="{{ route('admin.verifications') }}" class="{{ $tile }} hover:ring-2 hover:ring-amber-300 transition">
            <div class="text-xs font-bold text-slate-500 mb-1"><i class="bi bi-hourglass-split text-amber-600"></i> Awaiting your approval</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ number_format($pendingVerifications) }}</div>
            <div class="text-[11px] font-semibold text-slate-500 mt-1">bank transfers worth {{ $naira($pendingVerificationValue) }}</div>
        </a>
        <div class="{{ $tile }}">
            <div class="text-xs font-bold text-slate-500 mb-1"><i class="bi bi-cart-x text-rose-600"></i> Abandoned carts</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ number_format($abandonedCarts['count']) }}</div>
            <div class="text-[11px] font-semibold text-slate-500 mt-1">{{ $naira($abandonedCarts['value']) }} left in carts @if($cartAbandonmentRate !== null)· {{ $cartAbandonmentRate }}% of carts started @endif</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-xs font-bold text-slate-500 mb-1"><i class="bi bi-credit-card-2-back text-rose-600"></i> Unpaid checkouts</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ number_format($abandonedCheckouts['count']) }}</div>
            <div class="text-[11px] font-semibold text-slate-500 mt-1">{{ $naira($abandonedCheckouts['value']) }} in card orders not completed</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-xs font-bold text-slate-500 mb-1"><i class="bi bi-lightning-charge text-emerald-600"></i> Shopping right now</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-whimsical">{{ number_format($abandonedCarts['active_now']) }}</div>
            <div class="text-[11px] font-semibold text-slate-500 mt-1">carts active in the last hour</div>
        </div>
    </div>

    <!-- Sales charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base">Revenue {{ $series['monthly'] ? 'per month' : 'per day' }}</h3>
            <p class="text-xs text-slate-500 mb-3">Paid orders, {{ strtolower($rangeLabel) }}</p>
            <div class="relative w-full h-60"><canvas id="revenueChart" aria-label="Revenue chart"></canvas></div>
        </div>
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base">Paid orders {{ $series['monthly'] ? 'per month' : 'per day' }}</h3>
            <p class="text-xs text-slate-500 mb-3">Number of paid orders, {{ strtolower($rangeLabel) }}</p>
            <div class="relative w-full h-60"><canvas id="ordersChart" aria-label="Orders chart"></canvas></div>
        </div>
    </div>

    <!-- Traffic -->
    <div class="{{ $card }} space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <h3 class="font-bold text-slate-900 text-lg">Visitors</h3>
                <p class="text-xs text-slate-500">
                    Counted on the site itself, with no cookies and no IP addresses stored. Bots and logged-in staff are left out.
                    @if($traffic['tracking_since']) Tracking since {{ $traffic['tracking_since']->format('j M Y') }}. @else Tracking starts with the next visit. @endif
                </p>
            </div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-lilac/60 p-4">
                <div class="text-xs font-bold text-slate-500">Visitors</div>
                <div class="text-2xl font-extrabold text-slate-900 font-whimsical">{{ number_format($traffic['visitors']) }}</div>
                <div class="text-[11px] font-semibold">{!! $change($traffic['visitors_change']) !!}</div>
            </div>
            <div class="rounded-2xl bg-lilac/60 p-4">
                <div class="text-xs font-bold text-slate-500">Page views</div>
                <div class="text-2xl font-extrabold text-slate-900 font-whimsical">{{ number_format($traffic['page_views']) }}</div>
                <div class="text-[11px] font-semibold text-slate-500">{{ $traffic['pages_per_session'] }} pages per visit</div>
            </div>
            <div class="rounded-2xl bg-lilac/60 p-4">
                <div class="text-xs font-bold text-slate-500">Visits</div>
                <div class="text-2xl font-extrabold text-slate-900 font-whimsical">{{ number_format($traffic['sessions']) }}</div>
                <div class="text-[11px] font-semibold text-slate-500">browsing sessions</div>
            </div>
            <div class="rounded-2xl bg-lilac/60 p-4">
                <div class="text-xs font-bold text-slate-500">Conversion rate</div>
                <div class="text-2xl font-extrabold text-slate-900 font-whimsical">{{ $traffic['conversion_rate'] !== null ? $traffic['conversion_rate'] . '%' : '-' }}</div>
                <div class="text-[11px] font-semibold text-slate-500">visits that ended in a paid order</div>
            </div>
        </div>
        <div>
            <h4 class="font-bold text-slate-800 text-sm mb-2">Visitors {{ $series['monthly'] ? 'per month' : 'per day' }}</h4>
            <div class="relative w-full h-56"><canvas id="visitorsChart" aria-label="Visitors chart"></canvas></div>
        </div>
    </div>

    <!-- Funnel + sources/devices -->
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
        <div class="{{ $card }} lg:col-span-3">
            <h3 class="font-bold text-slate-900 text-base">Shopping funnel</h3>
            <p class="text-xs text-slate-500 mb-4">How far visits get, {{ strtolower($rangeLabel) }}. Each step shows the share of all visits.</p>
            <div class="space-y-3">
                @foreach($funnel as $i => $step)
                    @php
                        $pct = round($step['count'] / $funnelTop * 100);
                        $prev = $i > 0 ? $funnel[$i - 1]['count'] : null;
                        $stepRate = $prev ? round($step['count'] / max(1, $prev) * 100) : null;
                    @endphp
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-slate-800">{{ $step['label'] }}</span>
                            <span class="text-slate-600 tabular-nums">{{ number_format($step['count']) }} <span class="text-slate-400">({{ $pct }}%)</span>@if($stepRate !== null)<span class="text-slate-400"> · {{ min(100, $stepRate) }}% of previous step</span>@endif</span>
                        </div>
                        <div class="h-3 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-grape" style="width: {{ max($step['count'] > 0 ? 2 : 0, min(100, $pct)) }}%"></div></div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="{{ $card }} lg:col-span-2 space-y-5">
            <div>
                <h3 class="font-bold text-slate-900 text-base mb-2">Where visitors come from</h3>
                @forelse($sources as $s)
                    <div class="flex justify-between text-xs py-1.5 border-b border-slate-100 last:border-0"><span class="font-semibold text-slate-800 truncate pr-2">{{ $s['source'] }}</span><span class="tabular-nums text-slate-600">{{ number_format($s['visitors']) }}</span></div>
                @empty
                    <p class="text-xs text-slate-400">No visits recorded yet.</p>
                @endforelse
                <p class="text-[11px] text-slate-400 mt-2">Tip: add <code>?utm_source=instagram</code> (or whatsapp, flyer, etc.) to links you share to see exactly which posts bring visitors.</p>
            </div>
            <div>
                <h3 class="font-bold text-slate-900 text-base mb-2">Devices</h3>
                @forelse($devices as $d)
                    <div class="flex justify-between text-xs py-1.5 border-b border-slate-100 last:border-0"><span class="font-semibold text-slate-800">{{ $d['device'] }}</span><span class="tabular-nums text-slate-600">{{ number_format($d['visitors']) }} ({{ $traffic['visitors'] > 0 ? round($d['visitors'] / $traffic['visitors'] * 100) : 0 }}%)</span></div>
                @empty
                    <p class="text-xs text-slate-400">No visits recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Pages & products viewed -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base mb-3">Most visited pages</h3>
            <table class="w-full text-xs">
                <thead><tr class="text-slate-500 text-left border-b border-slate-100"><th class="py-2 font-semibold">Page</th><th class="py-2 font-semibold text-right">Views</th><th class="py-2 font-semibold text-right">Visitors</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($topPages as $p)
                        <tr><td class="py-2 pr-2"><a href="{{ url($p['path']) }}" target="_blank" rel="noopener" class="font-semibold text-slate-800 hover:text-grape">{{ $p['label'] }}</a></td><td class="py-2 text-right tabular-nums">{{ number_format($p['views']) }}</td><td class="py-2 text-right tabular-nums">{{ number_format($p['visitors']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-slate-400">No page views recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base mb-3">Most viewed products</h3>
            <table class="w-full text-xs">
                <thead><tr class="text-slate-500 text-left border-b border-slate-100"><th class="py-2 font-semibold">Product</th><th class="py-2 font-semibold text-right">Views</th><th class="py-2 font-semibold text-right">Visitors</th><th class="py-2 font-semibold text-right">Sold</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($topProductsViewed as $p)
                        <tr><td class="py-2 pr-2 font-semibold text-slate-800">{{ $p['name'] }}</td><td class="py-2 text-right tabular-nums">{{ number_format($p['views']) }}</td><td class="py-2 text-right tabular-nums">{{ number_format($p['visitors']) }}</td><td class="py-2 text-right tabular-nums">{{ number_format($p['sold']) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-400">No product views recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="text-[11px] text-slate-400 mt-2">Many views but few sales can point to a price, photo or description worth improving.</p>
        </div>
    </div>

    <!-- What sells -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base mb-3">Best-selling products</h3>
            <table class="w-full text-xs">
                <thead><tr class="text-slate-500 text-left border-b border-slate-100"><th class="py-2 font-semibold">Item</th><th class="py-2 font-semibold text-right">Units</th><th class="py-2 font-semibold text-right">Sales</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($topProducts as $p)
                        <tr><td class="py-2 pr-2 font-semibold text-slate-800">{{ $p->product_name }}</td><td class="py-2 text-right tabular-nums">{{ number_format($p->units) }}</td><td class="py-2 text-right tabular-nums">{{ $naira($p->sales) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-slate-400">No paid product sales in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base mb-3">Best-selling bundles</h3>
            <table class="w-full text-xs">
                <thead><tr class="text-slate-500 text-left border-b border-slate-100"><th class="py-2 font-semibold">Bundle</th><th class="py-2 font-semibold text-right">Units</th><th class="py-2 font-semibold text-right">Sales</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($topBundles as $p)
                        <tr><td class="py-2 pr-2 font-semibold text-slate-800">{{ $p->product_name }}</td><td class="py-2 text-right tabular-nums">{{ number_format($p->units) }}</td><td class="py-2 text-right tabular-nums">{{ $naira($p->sales) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-slate-400">No paid bundle sales in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="text-[11px] text-slate-500 mt-3 font-semibold"><i class="bi bi-box-seam"></i> Box add-ons sold: {{ number_format($boxAddOns) }}</p>
        </div>
        <div class="{{ $card }} space-y-5">
            <div>
                <h3 class="font-bold text-slate-900 text-base mb-2">Sales by state</h3>
                @forelse($salesByState as $s)
                    <div class="flex justify-between text-xs py-1.5 border-b border-slate-100 last:border-0"><span class="font-semibold text-slate-800">{{ $s->state ?: 'Not given' }}</span><span class="tabular-nums text-slate-600">{{ $s->orders }} · {{ $naira($s->sales) }}</span></div>
                @empty
                    <p class="text-xs text-slate-400">No paid orders in this period.</p>
                @endforelse
            </div>
            <div>
                <h3 class="font-bold text-slate-900 text-base mb-2">Payment methods</h3>
                @forelse($paymentMethods as $m)
                    <div class="flex justify-between text-xs py-1.5 border-b border-slate-100 last:border-0"><span class="font-semibold text-slate-800">{{ $m->payment_method === 'bank_transfer' ? 'Bank transfer' : ucfirst($m->payment_method) }}</span><span class="tabular-nums text-slate-600">{{ $m->orders }} · {{ $naira($m->sales) }}</span></div>
                @empty
                    <p class="text-xs text-slate-400">No paid orders in this period.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Abandoned carts & checkouts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base">Abandoned carts</h3>
            <p class="text-xs text-slate-500 mb-3">Items added but no order placed, and no activity for over an hour. Contact details show only when the shopper was logged in.</p>
            <div class="space-y-2.5">
                @forelse($abandonedCarts['list'] as $c)
                    <div class="rounded-2xl border border-slate-100 p-3 text-xs">
                        <div class="flex justify-between gap-2 font-bold text-slate-800">
                            <span>{{ $c->user ? $c->user->name . ' (' . $c->user->email . ')' : 'Guest shopper' }}</span>
                            <span class="tabular-nums">{{ $naira($c->subtotal) }}</span>
                        </div>
                        <div class="text-slate-600 mt-1">{{ collect($c->items)->map(fn ($i) => $i['quantity'] . '× ' . $i['name'])->implode(', ') }}</div>
                        <div class="text-slate-400 mt-1">Last active {{ $c->last_activity_at->timezone($tz)->format('j M Y, g:ia') }} ({{ $c->last_activity_at->diffForHumans() }})</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">No abandoned carts in this period.</p>
                @endforelse
            </div>
        </div>
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 text-base">Unpaid card checkouts</h3>
            <p class="text-xs text-slate-500 mb-3">Customers who filled in checkout but did not finish paying by card. These have contact details, so they are worth a friendly follow-up.</p>
            <div class="space-y-2.5">
                @forelse($abandonedCheckouts['list'] as $o)
                    <div class="rounded-2xl border border-slate-100 p-3 text-xs">
                        <div class="flex justify-between gap-2 font-bold text-slate-800">
                            <span>{{ $o->customer_name }} <span class="font-mono font-semibold text-slate-400">{{ $o->order_number }}</span></span>
                            <span class="tabular-nums">{{ $naira($o->total_amount) }}</span>
                        </div>
                        <div class="text-slate-600 mt-1 flex flex-wrap gap-x-3">
                            <a href="mailto:{{ $o->customer_email }}" class="hover:text-grape"><i class="bi bi-envelope"></i> {{ $o->customer_email }}</a>
                            @if($o->customer_phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $o->customer_phone) }}" class="hover:text-grape"><i class="bi bi-telephone"></i> {{ $o->customer_phone }}</a>@endif
                        </div>
                        <div class="text-slate-400 mt-1">{{ ucfirst($o->payment_status) }} · {{ $o->created_at->timezone($tz)->format('j M Y, g:ia') }} · retry link: <span class="font-mono">{{ route('checkout.retry', $o->order_number) }}</span></div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">No unpaid card checkouts in this period.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Latest Orders Table Section -->
    <div class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <h3 class="font-bold text-slate-900 text-lg sm:text-xl">Latest Orders</h3>
            
            <!-- Table Search Bar -->
            <form action="{{ route('admin.dashboard') }}" method="GET" class="w-full sm:w-auto">
                <input type="hidden" name="range" value="{{ $range }}">
                <div class="relative w-full sm:w-64">
                    <input type="text" name="search" id="orderSearchInput" value="{{ request('search') }}" placeholder="Search" 
                        class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-2xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-amber-400 transition shadow-sm">
                    <i class="bi bi-search absolute left-3.5 top-2.5 text-slate-400 text-xs"></i>
                    @if(request('search'))
                        <a href="{{ route('admin.dashboard') }}" class="absolute right-3 top-2 text-slate-400 hover:text-slate-600 text-xs font-bold">&times;</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto -mx-5 sm:mx-0">
            <table class="w-full text-left text-xs border-collapse min-w-[700px] sm:min-w-full" id="latestOrdersTable">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-600 font-semibold text-xs">
                        <th class="p-3.5 whitespace-nowrap">Order # <i class="bi bi-chevron-down text-[10px] text-slate-400 ml-1"></i></th>
                        <th class="p-3.5 whitespace-nowrap">Customer <i class="bi bi-chevron-down text-[10px] text-slate-400 ml-1"></i></th>
                        <th class="p-3.5 whitespace-nowrap">Total <i class="bi bi-chevron-down text-[10px] text-slate-400 ml-1"></i></th>
                        <th class="p-3.5 whitespace-nowrap">Payment status</th>
                        <th class="p-3.5 whitespace-nowrap">Date <i class="bi bi-chevron-down text-[10px] text-slate-400 ml-1"></i></th>
                        <th class="p-3.5 text-right whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($latestOrders as $order)
                        <tr class="hover:bg-slate-50/60 transition group">
                            <td class="p-3.5 font-bold font-mono text-slate-900 whitespace-nowrap">{{ $order->order_number }} @if($order->is_test)<span class="ml-1 text-[10px] font-extrabold uppercase bg-slate-200 text-slate-600 px-1.5 py-0.5 rounded-md">Test</span>@endif @if($order->is_preorder)<span class="ml-1 text-[10px] font-extrabold uppercase bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded-md">Pre-order</span>@endif</td>
                            <td class="p-3.5 font-semibold text-slate-800 whitespace-nowrap">{{ $order->customer_name }}</td>
                            <td class="p-3.5 font-bold text-slate-900 whitespace-nowrap">₦{{ number_format($order->total_amount, 2) }}</td>
                            <td class="p-3.5 whitespace-nowrap">
                                @php
                                    $status = strtolower($order->payment_status);
                                    $isPaid = in_array($status, ['paid', 'completed']);
                                    $isPending = in_array($status, ['pending', 'pending_verification', 'unpaid']);
                                @endphp
                                @if($isPaid)
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        paid
                                    </span>
                                @elseif($isPending)
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        {{ $status === 'pending_verification' ? 'pending verification' : 'pending' }}
                                    </span>
                                @else
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        {{ $status }}
                                    </span>
                                @endif
                            </td>
                            <td class="p-3.5 text-slate-600 whitespace-nowrap">{{ $order->created_at ? $order->created_at->timezone($tz)->format('d M Y H:i') : 'N/A' }}</td>
                            <td class="p-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('admin.verifications') }}" class="text-purple-700 hover:text-purple-900 font-bold text-xs inline-flex items-center gap-1 group-hover:underline">
                                    Manage <i class="bi bi-arrow-right text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400 font-medium">No orders found matching your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($latestOrders->hasPages())
            <div class="pt-4 border-t border-slate-100">
                {{ $latestOrders->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Charts (Chart.js) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const series = @json($series);
    const naira = v => '₦' + Number(v).toLocaleString('en-NG', { maximumFractionDigits: 0 });
    const base = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: { backgroundColor: '#1E1B4B', padding: 10, cornerRadius: 8, displayColors: false, titleFont: { weight: 'bold' } }
        },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#64748B', autoSkip: true, maxTicksLimit: 10, maxRotation: 0 } },
            y: { beginAtZero: true, grid: { color: '#F1F5F9' }, border: { display: false }, ticks: { font: { size: 11 }, color: '#64748B', precision: 0 } }
        }
    };
    const merge = (extra) => Object.assign({}, base, extra, { plugins: Object.assign({}, base.plugins, extra.plugins || {}), scales: Object.assign({}, base.scales, extra.scales || {}) });

    const line = (id, label, data, color, fmt) => {
        const el = document.getElementById(id);
        if (!el) return;
        new Chart(el, {
            type: 'line',
            data: { labels: series.labels, datasets: [{ label, data, borderColor: color, backgroundColor: color + '14', borderWidth: 2, pointRadius: series.labels.length > 31 ? 0 : 3, pointHoverRadius: 6, pointBackgroundColor: color, pointBorderColor: '#fff', pointBorderWidth: 2, pointHitRadius: 12, tension: 0.3, fill: true }] },
            options: merge({
                plugins: { tooltip: Object.assign({}, base.plugins.tooltip, { callbacks: { label: c => label + ': ' + fmt(c.parsed.y) } }) },
                scales: { y: Object.assign({}, base.scales.y, { ticks: Object.assign({}, base.scales.y.ticks, { callback: v => fmt(v) }) }) }
            })
        });
    };

    line('revenueChart', 'Revenue', series.revenue, '#D97706', naira);
    line('visitorsChart', 'Visitors', series.visitors, '#7C3AED', v => Number(v).toLocaleString());

    const ordersEl = document.getElementById('ordersChart');
    if (ordersEl) {
        new Chart(ordersEl, {
            type: 'bar',
            data: { labels: series.labels, datasets: [{ label: 'Paid orders', data: series.orders, backgroundColor: '#312E81', borderRadius: 4, borderSkipped: 'start', maxBarThickness: 28 }] },
            options: merge({ plugins: { tooltip: Object.assign({}, base.plugins.tooltip, { callbacks: { label: c => 'Paid orders: ' + c.parsed.y } }) } })
        });
    }
});
</script>
@endsection
