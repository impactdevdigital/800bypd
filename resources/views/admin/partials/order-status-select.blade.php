<form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="inline-flex items-center gap-2">
    @csrf
    <input type="hidden" name="note" value="">
    <select name="order_status" data-current="{{ $order->order_status }}" onchange="adminChangeOrderStatus(this)" aria-label="Order status for {{ $order->order_number }}" class="border border-slate-300 rounded-xl px-2.5 py-1 text-xs font-bold text-slate-800 bg-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
        @foreach(['pending' => 'Pending', 'processing' => 'Processing', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $value => $label)
            <option value="{{ $value }}" {{ $order->order_status === $value ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</form>
