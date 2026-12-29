@extends('layouts.app')

@section('title', 'Privacy Policy')
@section('meta_description', 'How 800BYPD collects, uses and protects your personal information when you shop for PD\'s puzzles, colouring books, affirmation cards and storybooks.')

@php($h2 = 'font-fun text-[21px] sm:text-[23px] font-semibold text-ink pt-4')
@php($ul = 'list-disc pl-5 space-y-1.5')

@section('content')
<section class="max-w-[820px] mx-auto">
    <div class="mb-8 sm:mb-10">
        <h1 class="font-fun text-[32px] sm:text-[44px] font-semibold text-ink leading-tight mb-2">Privacy Policy</h1>
        <p class="text-[13px] text-slate-500">Last updated: 29 December 2026</p>
    </div>

    <div class="bg-white rounded-[28px] shadow-soft p-6 sm:p-10 text-[15px] text-slate-600 leading-relaxed space-y-4">
        <p>800BYPD ("we", "us", "our") sells faith-based puzzles, colouring books, affirmation cards and storybooks created by Pelumi Dada (PD). We are based in Lagos, Nigeria. This policy explains what personal information we collect when you use 800bypd.com, why we collect it and how we look after it. We handle personal information in line with the Nigeria Data Protection Act 2023.</p>

        <h2 class="{{ $h2 }}">1. Information we collect</h2>
        <p><strong class="text-ink">When you place an order</strong>, we collect:</p>
        <ul class="{{ $ul }}">
            <li>your name, email address and phone number</li>
            <li>your delivery address, city and state</li>
            <li>any notes you add to your order</li>
            <li>the items you buy and how you choose to pay</li>
            <li>if you pay by bank transfer, the payment receipt you upload</li>
        </ul>
        <p><strong class="text-ink">When you create an account</strong>, we collect your name, email address, phone number and a password. Passwords are stored in encrypted (hashed) form, so we cannot read them.</p>
        <p><strong class="text-ink">When you browse the site</strong>, we keep simple visit statistics: the pages viewed, the type of device (phone, tablet or computer), the website or campaign that brought you here, and the contents of your cart. We do not store your IP address for this, and we do not use advertising or tracking cookies.</p>

        <h2 class="{{ $h2 }}">2. Card payments</h2>
        <p>Card, bank and USSD payments are handled by <strong class="text-ink">Paystack</strong>. Your card details are entered on Paystack's secure page and are never sent to or stored by us. We only receive confirmation of whether a payment succeeded. Paystack's own privacy policy applies to the information you give them.</p>

        <h2 class="{{ $h2 }}">3. How we use your information</h2>
        <ul class="{{ $ul }}">
            <li>to process, prepare and deliver your order</li>
            <li>to send you order and payment confirmations by email</li>
            <li>to contact you about your order or delivery, by phone, WhatsApp or email</li>
            <li>to check bank transfer payments</li>
            <li>to manage your account and show your order history</li>
            <li>to understand which pages and products are popular, so we can improve the site</li>
            <li>to keep records we are required to keep by law, and to prevent fraud</li>
        </ul>
        <p>We do not sell or rent your personal information, and we do not send marketing messages unless you have asked us to.</p>

        <h2 class="{{ $h2 }}">4. Who we share it with</h2>
        <p>We only share information with the services that help us run the shop, and only what they need:</p>
        <ul class="{{ $ul }}">
            <li><strong class="text-ink">Paystack</strong>, to take payments</li>
            <li><strong class="text-ink">delivery and courier partners</strong>, who receive your name, phone number and delivery address</li>
            <li><strong class="text-ink">our email provider</strong>, to send order emails</li>
            <li><strong class="text-ink">our website hosting provider</strong>, which stores the site and its data</li>
        </ul>
        <p>We may also share information if the law requires it.</p>

        <h2 class="{{ $h2 }}">5. Cookies</h2>
        <p>We use only the cookies the site needs to work: one that keeps your cart and sign-in while you shop, and one that protects forms from misuse. If you choose a different display currency, that choice is saved in your browser for your current visit only.</p>

        <h2 class="{{ $h2 }}">6. Spotify and WhatsApp</h2>
        <p>The Spotify player on our site only loads when you tap play. Once it loads, Spotify's own privacy policy applies. Our WhatsApp chat links open WhatsApp, which has its own privacy policy.</p>

        <h2 class="{{ $h2 }}">7. Children</h2>
        <p>Our products are made for children, but the shop is meant to be used by parents, guardians and other adults. We do not knowingly collect personal information from children. If you believe a child has given us their information, please contact us and we will delete it.</p>

        <h2 class="{{ $h2 }}">8. How long we keep it</h2>
        <p>We keep order records for as long as we need them for accounting, tax and legal purposes. Account details are kept until you ask us to close your account. Visit statistics are kept only in summary form.</p>

        <h2 class="{{ $h2 }}">9. Keeping it safe</h2>
        <p>The site uses a secure (HTTPS) connection, access to order information is limited to our team, and payment details are handled by Paystack. No system is completely secure, but we take reasonable steps to protect your information.</p>

        <h2 class="{{ $h2 }}">10. Your rights</h2>
        <p>You can ask us to:</p>
        <ul class="{{ $ul }}">
            <li>tell you what personal information we hold about you</li>
            <li>correct information that is wrong</li>
            <li>delete your information, unless we need to keep it by law</li>
            <li>stop contacting you</li>
        </ul>
        <p>To make a request, contact us using the details below. You also have the right to complain to the Nigeria Data Protection Commission.</p>

        <h2 class="{{ $h2 }}">11. Changes to this policy</h2>
        <p>We may update this policy from time to time. The date at the top shows when it last changed.</p>

        <h2 class="{{ $h2 }}">12. Contact us</h2>
        <ul class="{{ $ul }}">
            <li>Email: <a href="mailto:800bypd@gmail.com" class="text-grape font-bold hover:underline">800bypd@gmail.com</a></li>
            <li>WhatsApp: <a href="https://wa.me/2348164254442" target="_blank" rel="noopener" class="text-grape font-bold hover:underline">+234 816 425 4442</a></li>
        </ul>
    </div>

    <p class="text-[13px] text-slate-500 mt-6 text-center">See also our <a href="{{ route('legal.terms') }}" class="text-grape font-bold hover:underline">Terms &amp; Conditions</a>.</p>
</section>
@endsection
