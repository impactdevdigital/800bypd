{{-- One delivery zone in the Checkout Settings form. $i is the row index ('__I__' in the "add zone" template). --}}
@php
    $z = array_merge(['id' => '', 'name' => '', 'note' => '', 'fee' => '', 'min_days' => null, 'max_days' => null, 'everywhere_else' => false, 'states' => []], $zone ?? []);
    $field = 'border border-slate-300 px-3 py-2.5 rounded-xl text-sm text-[#312E81] font-bold focus:ring-2 focus:ring-[#7C3AED] focus:outline-none bg-white w-full';
@endphp
<div class="zone-row bg-white border border-emerald-200 rounded-2xl p-4 space-y-3">
    <input type="hidden" name="zones[{{ $i }}][id]" value="{{ $z['id'] }}">
    <div class="flex items-start gap-3">
        <div class="flex-1 grid sm:grid-cols-[1fr_8rem] gap-3">
            <div>
                <label class="block text-slate-700 text-[11px] font-bold mb-1">Zone name (shown to customers)</label>
                <input type="text" name="zones[{{ $i }}][name]" value="{{ $z['name'] }}" maxlength="60" required placeholder="e.g. Lagos Mainland" class="{{ $field }}">
            </div>
            <div>
                <label class="block text-slate-700 text-[11px] font-bold mb-1">Fee (₦)</label>
                <input type="number" name="zones[{{ $i }}][fee]" value="{{ $z['fee'] === '' ? '' : (int) $z['fee'] }}" min="0" max="1000000" step="1" required class="{{ $field }} text-center">
            </div>
        </div>
        <button type="button" onclick="removeZoneRow(this)" class="mt-5 w-9 h-9 flex-shrink-0 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600" title="Remove this zone" aria-label="Remove this zone"><i class="bi bi-trash3"></i></button>
    </div>
    <div class="grid sm:grid-cols-[1fr_auto] gap-3">
        <div>
            <label class="block text-slate-700 text-[11px] font-bold mb-1">Short note (optional)</label>
            <input type="text" name="zones[{{ $i }}][note]" value="{{ $z['note'] }}" maxlength="120" placeholder="e.g. Ikeja, Yaba, Surulere and nearby areas" class="{{ $field }} font-medium">
        </div>
        <div>
            <label class="block text-slate-700 text-[11px] font-bold mb-1">Delivery time (working days, optional)</label>
            <div class="flex items-center gap-2">
                <input type="number" name="zones[{{ $i }}][min_days]" value="{{ $z['min_days'] }}" min="0" max="60" placeholder="1" class="{{ $field }} w-20 text-center">
                <span class="text-slate-400 font-bold">to</span>
                <input type="number" name="zones[{{ $i }}][max_days]" value="{{ $z['max_days'] }}" min="0" max="60" placeholder="3" class="{{ $field }} w-20 text-center">
            </div>
        </div>
    </div>
    <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
        <input type="checkbox" name="zones[{{ $i }}][everywhere_else]" value="1" {{ $z['everywhere_else'] ? 'checked' : '' }} onchange="toggleZoneStates(this)" class="w-4 h-4 accent-[#7C3AED]">
        Covers every state that no other zone lists ("everywhere else")
    </label>
    <details class="zone-states {{ $z['everywhere_else'] ? 'hidden' : '' }} bg-slate-50 rounded-xl border border-slate-200">
        <summary class="cursor-pointer px-3 py-2 text-xs font-bold text-[#312E81]">States this zone covers: <span class="zone-state-count">{{ $z['states'] ? implode(', ', $z['states']) : 'none chosen yet' }}</span> <span class="text-slate-400 font-semibold">(tap to change)</span></summary>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-3 gap-y-1.5 px-3 pb-3 pt-1">
            @foreach(\App\Support\NigerianStates::names() as $stateName)
                <label class="flex items-center gap-1.5 text-[12px] text-slate-700 cursor-pointer">
                    <input type="checkbox" name="zones[{{ $i }}][states][]" value="{{ $stateName }}" {{ in_array($stateName, $z['states'], true) ? 'checked' : '' }} onchange="countZoneStates(this)" class="w-3.5 h-3.5 accent-[#7C3AED]">
                    {{ $stateName }}
                </label>
            @endforeach
        </div>
    </details>
</div>
