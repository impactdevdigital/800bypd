@extends('layouts.app')

@php
    $seoDesc = \App\Support\Text::plain(strip_tags((string) $product->description));
    $seoBase = (float) ($product->sale_price ?? $product->price);
    $seoPrices = $product->variants->toBase()->map(fn ($v) => (float) ($v->price ?? $seoBase))->push($seoBase)->filter(fn ($p) => $p > 0);
    $seoAvailability = \App\Support\Preorder::enabled()
        ? 'https://schema.org/PreOrder'
        : (($product->stock_quantity ?? 1) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock');
    $seoOffer = ['@type' => 'Offer', 'url' => route('catalog.show', $product->slug), 'priceCurrency' => 'NGN', 'price' => number_format($seoPrices->min() ?: $seoBase, 2, '.', ''), 'availability' => $seoAvailability, 'itemCondition' => 'https://schema.org/NewCondition', 'seller' => ['@id' => url('/') . '#organization']];
    if ($seoPrices->unique()->count() > 1) {
        $seoOffer = array_merge($seoOffer, ['@type' => 'AggregateOffer', 'lowPrice' => number_format($seoPrices->min(), 2, '.', ''), 'highPrice' => number_format($seoPrices->max(), 2, '.', ''), 'offerCount' => $seoPrices->unique()->count()]);
        unset($seoOffer['price'], $seoOffer['url']);
    }
    $seoOffer = array_merge($seoOffer, \App\Support\SeoShipping::offerProperties());
    $seoProduct = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => \Illuminate\Support\Str::limit($seoDesc, 500),
        'image' => collect($product->gallery_images)->toBase()->map(fn ($img) => $img->url)->prepend($product->image_url)->unique()->values()->all(),
        'brand' => ['@type' => 'Brand', 'name' => '800BYPD'],
        'offers' => $seoOffer,
    ];
    if ($product->sku) { $seoProduct['sku'] = $product->sku; }
    if ($product->category) { $seoProduct['category'] = $product->category->name; }
    if ($product->reviews->count() > 0) {
        $seoProduct['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($product->reviews->avg('rating'), 1), 'reviewCount' => $product->reviews->count(), 'bestRating' => 5, 'worstRating' => 1];
        // Only real, approved reviews are ever marked up (Google's "review" field).
        $seoProduct['review'] = $product->reviews->sortByDesc('created_at')->take(5)->map(fn ($r) => array_filter([
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $r->customer_name ?: 'Verified customer'],
            'datePublished' => optional($r->created_at)->toDateString(),
            'reviewBody' => $r->comment,
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int) $r->rating, 'bestRating' => 5, 'worstRating' => 1],
        ]))->values()->all();
    }
    $seoCrumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')]];
    $seoCrumbs[] = $product->category
        ? ['@type' => 'ListItem', 'position' => 2, 'name' => $product->category->name, 'item' => route('catalog.index', ['category' => $product->category->slug])]
        : ['@type' => 'ListItem', 'position' => 2, 'name' => 'Products', 'item' => route('catalog.index')];
    $seoCrumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name, 'item' => route('catalog.show', $product->slug)];
@endphp
@section('title', $product->name)
@section('meta_description', $seoDesc !== '' ? $seoDesc : $product->name . ' from 800BYPD: faith-based learning for children, ' . \App\Support\Delivery::deliveredPhrase() . '.')
@section('og_image', \App\Support\Img::jpg($product->image_url))
@section('og_type', 'product')
@if(! $product->is_active)
    @section('noindex', '1')
@endif
@push('structured_data')
<script type="application/ld+json">{!! json_encode($seoProduct, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $seoCrumbs], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@php
    $catName = strtolower($product->category->name ?? '');
    $isPuzzle = str_contains($catName, 'puzzle');
    $isFlashcard = str_contains($catName, 'flashcard');
    $isColouring = str_contains($catName, 'colouring') || str_contains($catName, 'coloring');
    $stageBg = $isPuzzle ? 'bg-peach' : ($isColouring ? 'bg-blush' : ($isFlashcard ? 'bg-lilac' : 'bg-ink'));
    $gallery = $product->gallery_images;
@endphp

<!-- Breadcrumbs -->
<nav class="text-[13px] text-slate-500 font-semibold flex items-center flex-wrap gap-2 mb-6">
    <a href="{{ route('home') }}" class="hover:text-grape transition flex items-center gap-1.5">
        <i class="bi bi-house-door-fill text-slate-400"></i> <span>Home</span>
    </a>
    <i class="bi bi-chevron-right text-[10px] text-slate-300"></i>
    @if($product->category)
        <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="hover:text-grape transition">{{ $product->category->name }}</a>
    @else
        <a href="{{ route('catalog.index') }}" class="hover:text-grape transition">Products</a>
    @endif
    <i class="bi bi-chevron-right text-[10px] text-slate-300"></i>
    <span class="text-ink font-bold truncate max-w-[220px] sm:max-w-md">{{ $product->name }}</span>
</nav>

@if(session('success'))
    <div class="mb-6 bg-mint text-emerald-900 px-5 py-3.5 rounded-2xl text-[13px] font-bold flex items-center gap-2">
        <i class="bi bi-check-circle-fill text-emerald-600 text-base"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">

    <!-- Image Gallery -->
    <div class="lg:col-span-7">
        <div class="lg:sticky lg:top-28">
            <div class="aspect-[4/3] {{ $stageBg }} rounded-[28px] sm:rounded-[36px] overflow-hidden relative flex items-center justify-center p-6 sm:p-10">
                <div class="absolute -right-16 -bottom-16 w-64 h-64 rounded-full bg-white/30"></div>
                <img id="mainProductImage"
                     src="{{ $product->image_url }}"
                     alt="{{ $product->name }}"
                     class="relative max-h-full max-w-full object-contain drop-shadow-2xl rounded-xl"
                     onerror="this.onerror=null; this.src='{{ asset('images/products/placeholder.svg') }}';">
            </div>

            @if($gallery->count() > 1)
                <div class="flex gap-3 overflow-x-auto scrollbar-none mt-4 pb-1">
                    @foreach($gallery as $img)
                        <button type="button"
                                onclick="document.getElementById('mainProductImage').src = this.querySelector('img').src; document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('ring-2','ring-grape')); this.classList.add('ring-2','ring-grape');"
                                class="gallery-thumb w-20 h-20 sm:w-24 sm:h-24 {{ $stageBg }} rounded-2xl p-1.5 flex items-center justify-center flex-shrink-0 transition hover:-translate-y-0.5 {{ $loop->first ? 'ring-2 ring-grape' : '' }}">
                            <img src="{{ $img->sm_url }}" alt="" class="max-h-full max-w-full object-contain rounded-lg" onerror="this.onerror=null; this.src='{{ asset('images/products/placeholder.svg') }}';">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Product Details -->
    <div class="lg:col-span-5 flex flex-col">
        <div class="flex items-center flex-wrap gap-2 mb-4">
            @if($product->category)
                <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="text-[11px] font-bold uppercase tracking-[.12em] text-ink bg-sun hover:bg-yellow-300 px-3 py-1.5 rounded-full inline-flex items-center gap-1.5 transition">
                    <i class="bi bi-tag-fill"></i> <span>{{ $product->category->name }}</span>
                </a>
            @else
                <span class="text-[11px] font-bold uppercase tracking-[.12em] text-grape bg-lilac px-3 py-1.5 rounded-full">Children's Store</span>
            @endif

            @if(\App\Support\Preorder::enabled())
                <span id="stockBadge" class="bg-peach text-amber-900 text-[12px] font-bold px-3 py-1.5 rounded-full flex items-center gap-1.5">
                    <i class="bi bi-hourglass-split text-amber-600"></i> <span id="stockDisplay">Pre-order</span>
                </span>
            @elseif($product->stock_quantity > 0)
                <span id="stockBadge" class="bg-mint text-emerald-800 text-[12px] font-bold px-3 py-1.5 rounded-full flex items-center gap-1.5">
                    <i class="bi bi-check-circle-fill text-emerald-600"></i> <span id="stockDisplay">In Stock</span>
                </span>
            @else
                <span id="stockBadge" class="bg-rose-50 text-rose-800 text-[12px] font-bold px-3 py-1.5 rounded-full flex items-center gap-1.5">
                    <i class="bi bi-x-circle-fill text-rose-600"></i> <span id="stockDisplay">Out of Stock</span>
                </span>
            @endif

            @if($product->variants->count() > 0)
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 bg-peach px-3 py-1.5 rounded-full">Multiple Variations</span>
            @endif
        </div>

        <h1 class="font-fun text-[30px] sm:text-[38px] font-semibold text-ink leading-[1.1] mb-3">{{ $product->name }}</h1>

        @if($product->reviews->isNotEmpty())
        @php $avgRating = round($product->reviews->avg('rating')); @endphp
        <div class="flex items-center gap-2 mb-5">
            <div class="flex text-sun text-sm gap-0.5">
                @for($i = 1; $i <= 5; $i++)
                    <i class="bi {{ $i <= $avgRating ? 'bi-star-fill' : 'bi-star' }}"></i>
                @endfor
            </div>
            <a href="#reviews-section" class="text-[13px] text-slate-500 hover:text-grape font-semibold underline underline-offset-2">
                {{ $product->reviews->count() }} {{ Str::plural('Review', $product->reviews->count()) }}
            </a>
        </div>
        @endif

        <div class="flex items-baseline flex-wrap gap-3 mb-5">
            <span id="priceDisplay" class="font-fun text-[36px] font-semibold text-ink price-convertible leading-none" data-price-ngn="{{ $product->variants->first()?->price ?? ($product->sale_price ?? $product->price) }}">
                ₦{{ number_format($product->variants->first()?->price ?? ($product->sale_price ?? $product->price), 2) }}
            </span>
            @if($product->sale_price && $product->variants->isEmpty())
                <span class="text-base text-slate-400 line-through price-convertible" data-price-ngn="{{ $product->price }}">{{ $product->formatted_original_price }}</span>
                <span class="bg-sun text-ink text-[12px] font-bold px-3 py-1 rounded-full">Special Offer</span>
            @endif
            <span class="currency-note hidden basis-full text-[12px] text-slate-500">Approximate price. You pay in naira (₦) at checkout.</span>
        </div>

        <form id="productAddToCartForm" action="{{ route('cart.add', $product->id) }}" method="POST" onsubmit="handleProductDetailAddToCart(event)" class="space-y-5 mb-6">
            @csrf

            @if($product->variants->count() > 0)
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-[14px] font-bold text-ink flex items-center gap-1.5">
                            <i class="bi bi-sliders2-vertical text-grape"></i>
                            @if($isPuzzle)
                                Select Difficulty / Pieces:
                            @elseif($isFlashcard)
                                Select Card Size:
                            @else
                                Select Option / Variation:
                            @endif
                        </label>
                        <span class="text-[12px] text-slate-500 font-semibold">Choose your variation</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($product->variants as $index => $variant)
                            <label class="variant-pill-label relative flex items-center justify-between gap-3 p-4 rounded-2xl border-2 cursor-pointer transition bg-white {{ $index === 0 ? 'border-grape shadow-soft' : 'border-transparent shadow-soft hover:border-purple-200' }}">
                                <input type="radio" name="variant_id" value="{{ $variant->id }}" {{ $index === 0 ? 'checked' : '' }}
                                       data-price="{{ $variant->price }}" data-stock="{{ $variant->stock }}" data-name="{{ $variant->name }}"
                                       onchange="handleVariantSelection(this)" class="sr-only">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-5 h-5 rounded-full border-2 border-slate-300 flex items-center justify-center variant-indicator flex-shrink-0">
                                        <span class="w-2.5 h-2.5 rounded-full bg-grape {{ $index === 0 ? '' : 'hidden' }}"></span>
                                    </span>
                                    <span class="font-bold text-[14px] text-ink leading-tight">{{ $variant->name }}</span>
                                </div>
                                <span class="text-[13px] font-extrabold text-grape whitespace-nowrap price-convertible" data-price-ngn="{{ $variant->price }}">₦{{ number_format($variant->price, 2) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center gap-3">
                <div class="flex items-center bg-white p-1 rounded-full shadow-soft text-sm font-bold" aria-label="Quantity">
                    <button type="button" onclick="changeProductDetailQty(-1)" class="w-11 h-11 rounded-full text-ink hover:bg-lilac transition flex items-center justify-center text-lg" aria-label="Decrease quantity">-</button>
                    <span id="productDetailQtyDisplay" class="w-8 text-center text-ink font-extrabold">1</span>
                    <button type="button" onclick="changeProductDetailQty(1)" class="w-11 h-11 rounded-full text-ink hover:bg-lilac transition flex items-center justify-center text-lg" aria-label="Increase quantity">+</button>
                    <input type="hidden" name="quantity" id="productDetailQtyInput" value="1">
                </div>
                <button type="submit" id="productDetailAddBtn" class="flex-1 bg-ink hover:bg-inkdeep text-white font-bold h-[52px] rounded-full shadow-lift transition text-[15px] flex items-center justify-center gap-2">
                    <i class="bi bi-box-seam-fill text-sun"></i>
                    <span id="productDetailBtnText">Add to My Box</span>
                </button>
            </div>
        </form>

        <div class="grid grid-cols-3 gap-2 text-center text-[12px] text-slate-600">
            <div class="bg-white rounded-2xl p-3 shadow-soft">
                <i class="bi bi-truck text-grape text-lg mb-1 block"></i>
                <span class="font-bold block text-ink">{{ \App\Support\Preorder::enabled() ? 'Pre-order' : 'Delivery' }}</span>
                <span class="text-[11px] text-slate-400">{{ \App\Support\Preorder::enabled() ? 'Processed in ' . \App\Support\Preorder::window() : (\App\Support\Delivery::nationwide() ? 'Lagos & Nationwide' : \App\Support\Delivery::areaNames() . ', other states on request') }}</span>
            </div>
            <div class="bg-white rounded-2xl p-3 shadow-soft">
                <i class="bi bi-shield-check text-grape text-lg mb-1 block"></i>
                <span class="font-bold block text-ink">Secure Payment</span>
                <span class="text-[11px] text-slate-400">Paystack & Bank Transfer</span>
            </div>
            <div class="bg-white rounded-2xl p-3 shadow-soft">
                <i class="bi bi-box2-heart text-grape text-lg mb-1 block"></i>
                <span class="font-bold block text-ink">Minimum Order</span>
                <span class="text-[11px] text-slate-400">{{ \App\Support\Delivery::minItems() }} items per order</span>
            </div>
        </div>

        <div class="mt-3 bg-white rounded-2xl shadow-soft p-4 text-[13px] text-slate-600 space-y-1.5">
            <p class="flex items-start gap-2"><i class="bi bi-geo-alt-fill text-grape mt-0.5"></i><span><strong class="text-ink">Delivery:</strong> {!! trim(view('storefront.partials.delivery-fees')->render()) !!}.</span></p>
            @if((int) ($product->set_size ?? 1) > 1)
            <p class="flex items-start gap-2"><i class="bi bi-box2-heart-fill text-grape mt-0.5"></i><span>This set counts as <strong class="text-ink">{{ (int) $product->set_size }} items</strong> toward your box.</span></p>
            @endif
            <p class="flex items-start gap-2"><i class="bi bi-question-circle-fill text-grape mt-0.5"></i><span>Questions about pre-orders, delivery or refunds? <a href="{{ route('faq') }}" class="text-grape font-bold hover:underline">Read our FAQ</a></span></p>
        </div>
    </div>
</div>

<!-- Product Overview & Details -->
<section class="mt-16 sm:mt-20">
    <div class="grid lg:grid-cols-12 gap-8">
        <div class="lg:col-span-5">
            <h2 class="font-fun text-[28px] sm:text-[32px] font-semibold text-ink leading-tight mb-4">Product Overview & Details</h2>
            <div class="text-[15px] text-slate-600 leading-relaxed">{{ \App\Support\Text::paragraphs($product->description) }}</div>
        </div>
        <div class="lg:col-span-7 grid gap-4 content-start">
            <div class="bg-lilac p-5 rounded-[24px]">
                <span class="w-10 h-10 rounded-xl bg-white text-grape flex items-center justify-center mb-3"><i class="bi bi-person-heart"></i></span>
                <h3 class="text-[14px] font-bold text-ink mb-1.5">Recommended Age & Level</h3>
                <p class="text-[13px] text-slate-600 leading-relaxed">
                    @if($isPuzzle)
                        <strong>6-piece puzzles: ages 3-6 (preschoolers). 12-piece puzzles: over 6.</strong> Not suitable for children under 3, as the pieces are small.
                    @elseif($isFlashcard)
                        <strong>Ages 3+ yrs</strong> Available in a Small size and a Big size.
                    @elseif($isColouring)
                        <strong>Ages 3+ yrs</strong>. Sold singly or as a set of 2 books.
                    @else
                        <strong>Ages 3+ yrs</strong>. Story books by PD with fun activities.
                    @endif
                </p>
            </div>
                    </div>
    </div>

    @if($product->variants->count() > 0)
        <div class="mt-8 bg-white p-6 rounded-[24px] shadow-soft">
            <h3 class="font-fun font-semibold text-lg text-ink flex items-center gap-2 mb-4">
                <i class="bi bi-info-circle-fill text-grape"></i> About Available Variations
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[13px] text-slate-600">
                @foreach($product->variants as $variant)
                    <div class="bg-lilac p-4 rounded-2xl">
                        <span class="font-bold text-ink block mb-0.5">{{ $variant->name }}</span>
                        <span class="text-slate-500">
                            @if(!empty($variant->attributes['description']))
                                {{ \App\Support\Text::plain($variant->attributes['description']) }}
                            @elseif(!empty($variant->attributes['pieces']))
                                Contains {{ $variant->attributes['pieces'] }} pieces.
                            @elseif(!empty($variant->attributes['size']))
                                Format: {{ $variant->attributes['size'] }} cards.
                            @else
                                Price: <span class="price-convertible" data-price-ngn="{{ $variant->price }}">₦{{ number_format($variant->price, 2) }}</span>
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>

<!-- Reviews (only shown once real reviews have been added) -->
@if($product->reviews->isNotEmpty())
<section id="reviews-section" class="mt-16 sm:mt-20 scroll-mt-28">
    <h2 class="font-fun font-semibold text-ink text-[28px] sm:text-[36px] leading-tight mb-8">Reviews</h2>
    <div class="grid md:grid-cols-2 gap-4">
        @foreach($product->reviews as $review)
            <div class="bg-white p-6 rounded-[24px] shadow-soft">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <span class="font-bold text-ink text-[14px]">{{ $review->customer_name }}</span>
                    <div class="flex text-sun text-xs gap-0.5" aria-label="{{ $review->rating }} out of 5">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                        @endfor
                    </div>
                </div>
                <p class="text-[14px] text-slate-600 leading-relaxed">{{ $review->comment }}</p>
            </div>
        @endforeach
    </div>
</section>
@endif

<!-- Phone/tablet: add button that stays on screen once the main one scrolls away -->
<div id="stickyAddBar" class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-white/95 backdrop-blur border-t border-ink/10 shadow-[0_-12px_24px_-16px_rgba(49,46,129,.35)] px-4 py-3 translate-y-full transition-transform duration-300" aria-hidden="true">
    <div class="max-w-[640px] mx-auto flex items-center gap-3">
        <div class="min-w-0 flex-1">
            <p class="text-[12px] text-slate-500 font-semibold truncate">{{ $product->name }}</p>
            <p id="stickyAddPrice" class="font-fun font-semibold text-ink text-[19px] leading-tight"></p>
        </div>
        <button type="button" id="stickyAddBtn" tabindex="-1" onclick="document.getElementById('productAddToCartForm').requestSubmit()" class="flex-shrink-0 bg-ink hover:bg-inkdeep text-white font-bold h-12 px-5 rounded-full text-[14px] flex items-center gap-2 shadow-lift transition">
            <i class="bi bi-box-seam-fill text-sun"></i> Add to My Box
        </button>
    </div>
</div>

<script>
(function () {
    const bar = document.getElementById('stickyAddBar');
    const mainBtn = document.getElementById('productDetailAddBtn');
    const priceEl = document.getElementById('priceDisplay');
    const stickyPrice = document.getElementById('stickyAddPrice');
    const stickyBtn = document.getElementById('stickyAddBtn');
    if (!bar || !mainBtn) return;
    let shown = false;

    function setVisible(show) {
        if (show === shown) return;
        shown = show;
        if (show) {
            stickyPrice.textContent = priceEl ? priceEl.textContent.trim() : '';
            stickyBtn.disabled = mainBtn.disabled;
            stickyBtn.classList.toggle('opacity-50', mainBtn.disabled);
        }
        bar.classList.toggle('translate-y-full', !show);
        bar.setAttribute('aria-hidden', show ? 'false' : 'true');
        stickyBtn.tabIndex = show ? 0 : -1;
        // Lift the WhatsApp button and the "Your Box" bar above it (both rendered later in the page).
        ['whatsappFloat', 'floatingCartBar'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.transform = show ? 'translateY(-76px)' : '';
        });
    }

    // Show only once the main button has scrolled up out of view. (A scroll check
    // rather than an observer, so a fast flick past the button still counts.)
    let ticking = false;
    function check() {
        ticking = false;
        setVisible(window.innerWidth < 1024 && mainBtn.getBoundingClientRect().bottom < 0);
    }
    function onScroll() {
        if (!ticking) { ticking = true; requestAnimationFrame(check); }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    check();
})();

function handleVariantSelection(input) {
    document.querySelectorAll('.variant-pill-label').forEach(label => {
        label.classList.remove('border-grape');
        label.classList.add('border-transparent');
        const dot = label.querySelector('.variant-indicator span');
        if (dot) dot.classList.add('hidden');
    });

    const activeLabel = input.closest('.variant-pill-label');
    activeLabel.classList.remove('border-transparent');
    activeLabel.classList.add('border-grape');
    const activeDot = activeLabel.querySelector('.variant-indicator span');
    if (activeDot) activeDot.classList.remove('hidden');

    const price = parseFloat(input.getAttribute('data-price')) || 0;
    const stock = parseInt(input.getAttribute('data-stock'), 10);

    const priceDisplay = document.getElementById('priceDisplay');
    priceDisplay.textContent = '₦' + price.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    priceDisplay.setAttribute('data-price-ngn', price);

    const stockDisplay = document.getElementById('stockDisplay');
    const stockBadge = document.getElementById('stockBadge');
    if (stockDisplay && stockBadge) {
        const icon = stockBadge.querySelector('i');
        if ({{ \App\Support\Preorder::enabled() ? 'true' : 'false' }}) return;
        if (!isNaN(stock) && stock <= 0) {
            stockDisplay.textContent = 'Out of Stock';
            stockBadge.className = 'bg-rose-50 text-rose-800 text-[12px] font-bold px-3 py-1.5 rounded-full flex items-center gap-1.5';
            if (icon) icon.className = 'bi bi-x-circle-fill text-rose-600';
        } else {
            stockDisplay.textContent = 'In Stock';
            stockBadge.className = 'bg-mint text-emerald-800 text-[12px] font-bold px-3 py-1.5 rounded-full flex items-center gap-1.5';
            if (icon) icon.className = 'bi bi-check-circle-fill text-emerald-600';
        }
    }

    const curr = currentCurrency();
    if (typeof changeCurrency === 'function') changeCurrency(curr);
}

let currentDetailQty = 1;
const maxDetailStock = {{ max(1, $product->stock_quantity) }};

function changeProductDetailQty(delta) {
    const newQty = currentDetailQty + delta;
    if (newQty >= 1 && newQty <= maxDetailStock) {
        currentDetailQty = newQty;
        document.getElementById('productDetailQtyDisplay').textContent = newQty;
        document.getElementById('productDetailQtyInput').value = newQty;
    }
}

function handleProductDetailAddToCart(e) {
    e.preventDefault();
    const btn = document.getElementById('productDetailAddBtn');
    const btnText = document.getElementById('productDetailBtnText');
    const originalText = btnText.textContent;
    btn.disabled = true;
    btnText.innerHTML = '<i class="bi bi-arrow-repeat animate-spin mr-1"></i> Adding...';

    const form = e.target;
    const formData = new FormData(form);

    fetch(form.action, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btnText.innerHTML = '<i class="bi bi-check2-circle text-[#FACC15] mr-1"></i> Added to Box!';
        setTimeout(() => {
            btnText.textContent = originalText;
        }, 1500);

        if (data.success) {
            if (window.updateFloatingCartBar) {
                window.updateFloatingCartBar(data.box, data.subtotal, data.cart_count);
            }
            if (window.renderCartSidebar) {
                window.renderCartSidebar(data);
            }
            showToastNotification(data.message || 'Product added to your box!');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btnText.textContent = originalText;
        console.error(err);
        form.submit();
    });
}

</script>
@endsection
