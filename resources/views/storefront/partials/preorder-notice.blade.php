@if(\App\Support\Preorder::enabled())
    <div class="bg-peach text-ink rounded-2xl px-4 py-3 text-[13px] font-semibold flex items-start gap-2.5 {{ $class ?? '' }}">
        <i class="bi bi-hourglass-split text-amber-600 text-base flex-shrink-0 mt-px"></i>
        <span><strong>Pre-order:</strong> {{ $text ?? 'All items are currently on pre-order. Orders are processed within ' . \App\Support\Preorder::window() . ' of payment, then dispatched for delivery.' }}</span>
    </div>
@endif
