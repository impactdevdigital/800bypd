@extends('layouts.app')

@section('title', 'Frequently Asked Questions')
@section('meta_description', 'Answers about pre-orders, delivery fees, payment, ages and refunds for PD\'s puzzles, colouring books, affirmation cards and storybooks at 800BYPD.')

@php
    use App\Support\Delivery;
    use App\Support\Preorder;

    $link = fn (string $url, string $text, bool $external = false) => '<a href="' . e($url) . '" class="text-grape font-bold hover:underline"' . ($external ? ' target="_blank" rel="noopener"' : '') . '>' . e($text) . '</a>';
    $min = Delivery::minItems();
    $zoneLines = collect(Delivery::zones())->map(function ($z) {
        $days = Delivery::daysLabel($z);
        return '<strong>' . e(Delivery::naira($z['fee'])) . '</strong> for ' . e($z['name']) . ($days ? ' (usually ' . e($days) . ')' : '');
    })->all();
    $deliveryAnswer = 'Delivery costs ' . (count($zoneLines) > 1 ? implode(', ', array_slice($zoneLines, 0, -1)) . ' and ' . end($zoneLines) : ($zoneLines[0] ?? 'a small fee')) . '. The fee depends on your state, and you choose your delivery option at checkout.';
    $whatsapp = $link('https://wa.me/2348164254442', 'WhatsApp (+234 816 425 4442)', true);
    $email = $link('mailto:800bypd@gmail.com', '800bypd@gmail.com');

    $groups = [
        'Ordering' => [
            Preorder::enabled()
                ? ['How long will my order take?', 'Our items are currently sold as <strong>pre-orders</strong>. Your order is processed within <strong>' . e(Preorder::window()) . '</strong> after your payment is confirmed, and then sent for delivery.']
                : ['How long will my order take?', 'Your order is processed after your payment is confirmed, and then sent for delivery.'],
            ['Is there a minimum order?', 'Yes. Each order needs at least <strong>' . $min . ' items</strong> (we call it filling your box). Each product counts as one item, a set counts as the number of items in it (for example, a 3-puzzle set counts as 3), and a bundle counts as all the items inside it, so a bundle fills your box on its own.'],
            ['Do I need an account to order?', 'No, you can check out as a guest. If you create an account, you can see your orders and their status in one place.'],
            ['Can my order come in a box?', 'Yes. At checkout you can choose to have your order packed in an 800BYPD box for ' . Delivery::naira(Delivery::BOX_FEE) . '.'],
        ],
        'Products' => [
            ['Which puzzle is right for my child?', '6-piece puzzles are best for preschoolers aged 3 to 6. 12-piece puzzles are best for children over 6. Our puzzles have small pieces, so they are not suitable for children under 3.'],
            ['What sizes do the Affirmations! cards come in?', 'They come in a Small size and a Big size (16 cm x 11.5 cm x 3 cm).'],
            ['What is inside each bundle?', 'Every bundle lists exactly what is inside, item by item, on the ' . $link(route('bundles.index'), 'Bundles page') . '.'],
            ['Where can I listen to the affirmation audios?', 'PD\'s affirmation audios for children, "Roars, Scribbles, Bows &amp; Laces", are on Spotify. You can listen on our ' . $link(route('audios.index'), 'Audios page') . '.'],
        ],
        'Delivery' => [
            ['Where do you deliver?', str_replace('WhatsApp', $whatsapp, e(Delivery::areaSentence()))],
            ['How much is delivery?', $deliveryAnswer],
            ['How will I know when my order is on its way?', 'We email you when your payment is confirmed and again when your order is dispatched. The courier may call you to arrange delivery, so please use a phone number you can be reached on.'],
        ],
        'Payment' => [
            ['How can I pay?', 'You can pay online with Paystack (card, bank transfer or USSD), or by direct bank transfer. If you pay by direct bank transfer, upload your receipt at checkout and we will confirm your order once we have checked the payment.'],
            ['Can I pay in dollars, pounds or euros?', 'You can view our prices in US dollars, British pounds or euros, but these are estimates. Payment is charged in Naira.'],
            ['My payment did not go through. What should I do?', 'Your order is saved. Use the <strong>Pay now</strong> button in your order email to try again, or message us on ' . $whatsapp . '.'],
        ],
        'Cancellations and refunds' => [
            ['Can I cancel my order?', 'Yes, within 24 hours of paying, for a full refund including the delivery fee and the box add-on. After that, your order will already be in preparation and cannot be cancelled.'],
            ['What if something arrives damaged or missing?', 'Contact us within 48 hours of delivery with your order number and photos, and we will send a replacement at no cost to you.'],
            ['Can I return something if I change my mind?', 'As our products are made to order, we do not accept returns if you change your mind. See our full ' . $link(route('legal.terms') . '#refunds', 'refund policy') . '.'],
        ],
        'Contact' => [
            ['How can I contact you?', 'Message us on ' . $whatsapp . ' or email ' . $email . '.'],
        ],
    ];

    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($groups)->flatten(1)->map(fn ($qa) => [
            '@type' => 'Question',
            'name' => $qa[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => html_entity_decode(strip_tags($qa[1]))],
        ])->values()->all(),
    ];
@endphp

@push('structured_data')
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="max-w-[820px] mx-auto">
    <div class="mb-8 sm:mb-10">
        <h1 class="font-fun text-[32px] sm:text-[44px] font-semibold text-ink leading-tight mb-2">Frequently Asked Questions</h1>
        <p class="text-[15px] text-slate-600">Quick answers about ordering, delivery, payment and refunds. Can't find what you need? Message us on {!! $whatsapp !!}.</p>
    </div>

    <div class="space-y-8">
        @foreach($groups as $group => $items)
            <div>
                <h2 class="font-fun text-[22px] font-semibold text-ink mb-3">{{ $group }}</h2>
                <div class="bg-white rounded-[24px] shadow-soft divide-y divide-ink/5">
                    @foreach($items as [$q, $a])
                        <details class="group px-5 sm:px-6">
                            <summary class="flex items-center justify-between gap-4 py-4 cursor-pointer list-none font-bold text-ink text-[15px] [&::-webkit-details-marker]:hidden">
                                <span>{{ $q }}</span>
                                <i class="bi bi-plus-lg text-grape transition-transform duration-200 group-open:rotate-45 flex-shrink-0"></i>
                            </summary>
                            <div class="pb-5 -mt-1 text-[14px] text-slate-600 leading-relaxed">{!! $a !!}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-[13px] text-slate-500 mt-8 text-center">
        <a href="{{ route('legal.terms') }}" class="text-grape font-bold hover:underline">Terms &amp; Conditions</a>
        &middot;
        <a href="{{ route('legal.privacy') }}" class="text-grape font-bold hover:underline">Privacy Policy</a>
    </p>
</section>
@endsection
