@extends('layouts.app')

@section('title', 'Terms & Conditions')
@section('meta_description', 'The terms, delivery and refund policy that apply when you order PD\'s puzzles, colouring books, affirmation cards and storybooks from 800BYPD.')

@php($h2 = 'font-fun text-[21px] sm:text-[23px] font-semibold text-ink pt-4')
@php($ul = 'list-disc pl-5 space-y-1.5')
@php($h3 = 'font-bold text-ink text-[16px] pt-2')

@section('content')
<section class="max-w-[820px] mx-auto">
    <div class="mb-8 sm:mb-10">
        <h1 class="font-fun text-[32px] sm:text-[44px] font-semibold text-ink leading-tight mb-2">Terms &amp; Conditions</h1>
        <p class="text-[13px] text-slate-500">Last updated: 29 December 2026</p>
    </div>

    <div class="bg-white rounded-[28px] shadow-soft p-6 sm:p-10 text-[15px] text-slate-600 leading-relaxed space-y-4">
        <p>These terms apply when you use 800bypd.com or place an order with 800BYPD ("we", "us", "our"), based in Lagos, Nigeria. By placing an order, you agree to these terms. Please also read our <a href="{{ route('legal.privacy') }}" class="text-grape font-bold hover:underline">Privacy Policy</a>.</p>

        <h2 class="{{ $h2 }}">1. Our products</h2>
        <p>We sell puzzles, colouring books, affirmation cards, storybooks and bundles created by Pelumi Dada (PD). We try to show each product as accurately as we can, but colours on screen and packaging may vary slightly from the item you receive.</p>
        <p><strong class="text-ink">Safety:</strong> our jigsaw puzzles contain small pieces and are not suitable for children under 3. Please supervise young children during play.</p>

        <h2 class="{{ $h2 }}">2. Prices and payment</h2>
        <ul class="{{ $ul }}">
            <li>Prices are in Nigerian Naira (₦). If you choose another display currency, the amount shown is an estimate only; you are charged in Naira.</li>
            <li>Delivery fees and any extras (such as an 800BYPD box) are shown at checkout before you pay.</li>
            <li>You can pay by card, bank transfer or USSD through Paystack, or by direct bank transfer.</li>
            <li>Orders paid by direct bank transfer are confirmed once we have checked that the payment has arrived.</li>
            <li>Prices may change from time to time. The price you pay is the price shown when you place your order.</li>
        </ul>

        <h2 class="{{ $h2 }}">3. Orders{{ \App\Support\Preorder::enabled() ? ' and pre-orders' : '' }}</h2>
        @if(\App\Support\Preorder::enabled())
            <p>Our items are currently sold on a <strong class="text-ink">pre-order</strong> basis. Orders are processed within <strong class="text-ink">{{ \App\Support\Preorder::window() }}</strong> after payment is confirmed, and then sent for delivery.</p>
        @else
            <p>Orders are processed after payment is confirmed, and then sent for delivery.</p>
        @endif
        <p>After you order, we send a confirmation email. We may cancel an order if an item becomes unavailable, if there is an obvious pricing error, or if we cannot confirm the payment. If we cancel an order you have paid for, we refund the price of the items (see section 5).</p>

        <h2 class="{{ $h2 }}">4. Delivery</h2>
        <ul class="{{ $ul }}">
            <li>We deliver within Lagos and to other states across Nigeria.</li>
            <li>Please give a complete delivery address and a phone number we can reach, as the courier may call you.</li>
            <li>Delivery times are estimates and can be affected by the courier, weather, public holidays and other things outside our control.</li>
            <li>If a delivery fails because the address or phone number is wrong, or nobody is available to receive it, an extra delivery fee may apply to send it again.</li>
        </ul>

        <h2 id="refunds" class="{{ $h2 }} scroll-mt-28">5. Cancellations, returns and refunds</h2>

        <h3 class="{{ $h3 }}">Cancelling an order</h3>
        <p>Because our items are made to order, you can cancel within <strong class="text-ink">24 hours</strong> of paying and get a <strong class="text-ink">full refund</strong>, including the delivery fee and the box add-on. After that, your order will already be in preparation and cannot be cancelled.</p>
        <p>If we do not send your order within the {{ \App\Support\Preorder::enabled() ? 'pre-order window we gave you' : 'time we gave you' }}, you can cancel at any time before it is sent and get a refund of the price of the items.</p>

        <h3 class="{{ $h3 }}">Damaged, missing or incorrect items</h3>
        <p>Please check your order when it arrives. If anything is damaged, missing (including puzzle pieces) or not what you ordered:</p>
        <ul class="{{ $ul }}">
            <li>contact us on WhatsApp (+234 816 425 4442) or by email (800bypd@gmail.com) within <strong class="text-ink">48 hours</strong> of delivery</li>
            <li>include your order number and clear photos (an unboxing video is even better)</li>
        </ul>
        <p>We will send a replacement at no cost to you. If a replacement is not available, we will refund the price of the item.</p>

        <h3 class="{{ $h3 }}">Change of mind</h3>
        <p>As our products are made to order, we do not accept returns or give refunds if you change your mind.</p>

        <h3 class="{{ $h3 }}">What we cannot refund</h3>
        <ul class="{{ $ul }}">
            <li>Delivery fees and the 800BYPD box add-on (except when you cancel within 24 hours of paying)</li>
            <li>Items damaged after delivery or through misuse</li>
            <li>Problems reported more than 48 hours after delivery</li>
        </ul>

        <h3 class="{{ $h3 }}">How refunds are paid</h3>
        <p>Approved refunds are paid back to the payment method you used: your card or bank account for Paystack payments, or your bank account for direct transfers. Refunds are made within 7 working days of approval. Your bank may take a few extra days to show the money.</p>

        <h2 class="{{ $h2 }}">6. Your account</h2>
        <p>If you create an account, please keep your password private. You are responsible for orders placed through your account. Let us know straight away if you think someone else has used it.</p>

        <h2 class="{{ $h2 }}">7. Content and copyright</h2>
        <p>The puzzle designs, illustrations, colouring pages, affirmations, stories, audio and other content on this site and in our products belong to Pelumi Dada / 800BYPD. You may not copy, reproduce, resell or share them for commercial purposes without our written permission. Colouring pages and activities are for personal and family use.</p>

        <h2 class="{{ $h2 }}">8. Liability</h2>
        <p>We are responsible for supplying the products you order as described. We are not responsible for losses we could not reasonably foresee, or for delays caused by events outside our control. Nothing in these terms limits any rights you have under Nigerian consumer protection law.</p>

        <h2 class="{{ $h2 }}">9. Changes to these terms</h2>
        <p>We may update these terms from time to time. The terms that apply to your order are the ones shown on this page when you placed it.</p>

        <h2 class="{{ $h2 }}">10. Governing law</h2>
        <p>These terms are governed by the laws of the Federal Republic of Nigeria.</p>

        <h2 class="{{ $h2 }}">11. Contact us</h2>
        <ul class="{{ $ul }}">
            <li>Email: <a href="mailto:800bypd@gmail.com" class="text-grape font-bold hover:underline">800bypd@gmail.com</a></li>
            <li>WhatsApp: <a href="https://wa.me/2348164254442" target="_blank" rel="noopener" class="text-grape font-bold hover:underline">+234 816 425 4442</a></li>
        </ul>
    </div>

    <p class="text-[13px] text-slate-500 mt-6 text-center">See also our <a href="{{ route('legal.privacy') }}" class="text-grape font-bold hover:underline">Privacy Policy</a>.</p>
</section>
@endsection
