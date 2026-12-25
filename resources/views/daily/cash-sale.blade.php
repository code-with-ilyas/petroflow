@extends('layouts.dashboard')
@section('title', 'Cash Sale — Daily Sale Flow')
@section('hide_sidebar', '1')
@section('flow_title', 'Step 2 — Cash Sale')
@section('content')
<div class="overflow-y-auto flex-1 min-h-0 space-y-4 pr-1">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800 whitespace-nowrap">Cash Sale</h2>
            <p class="text-xs sm:text-sm text-slate-500">Step 1 Nozzle ✓ → <b>Step 2 Cash Sale</b> → Step 3 Cash Book. Fuel quantity nozzle se auto hai, Lub items ke samne sirf quantity likhen. Enter dabane se agla field khulega.</p>
        </div>
        <span class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-extrabold whitespace-nowrap">{{ $station->name }} • {{ \Carbon\Carbon::parse($date)->format('d-m-Y') }} • {{ $shift }}</span>
    </div>

    @if ($payment)
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 text-sm text-emerald-800">
            Is date/shift ki Cash Sale save ho chuki hai — Total <b>Rs. {{ number_format((float) $payment->total_amount, 0) }}</b>.
            <a href="{{ route('cash-book.index', ['date' => $date]) }}" class="font-extrabold underline">Cash Book kholen →</a>
        </div>
    @else
    <form method="POST" action="{{ route('cash-sale.store') }}" data-enter-next class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
        @csrf
        <input type="hidden" name="station_id" value="{{ $station->id }}">
        <input type="hidden" name="sale_date" value="{{ $date }}">
        <input type="hidden" name="shift_label" value="{{ $shift }}">
        <div class="overflow-x-auto">
            <table class="w-full text-xs min-w-[760px]">
                <thead><tr class="bg-navy-800 text-white text-left">
                    <th class="px-4 py-3 whitespace-nowrap">Product</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Qty</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Rate</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Amount</th>
                </tr></thead>
                <tbody>
                    @forelse ($fuelRows as $row)
                        <tr class="border-t border-slate-100 bg-emerald-50/50">
                            <td class="px-4 py-2.5 font-bold text-navy-800 whitespace-nowrap">{{ $row['name'] }} <span class="text-emerald-600 font-semibold">(Nozzle se auto)</span></td>
                            <td class="px-4 py-2.5 text-right font-bold whitespace-nowrap">{{ number_format($row['qty'], 2) }} Litre</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">Rs. {{ number_format($row['rate'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-extrabold text-navy-800 whitespace-nowrap fuel-amount" data-amount="{{ $row['amount'] }}">Rs. {{ number_format($row['amount'], 0) }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-slate-100"><td colspan="4" class="px-4 py-4 text-center text-slate-500">Is date/shift ki nozzle entry nahi mili — pehle <a class="font-bold underline" href="{{ route('nozzle-entry.index') }}">Daily Nozzle Entry</a> save karen.</td></tr>
                    @endforelse
                    @foreach ($lubProducts as $i => $product)
                        <tr class="border-t border-slate-100 lub-row" data-rate="{{ (float) $product->selling_price }}">
                            <td class="px-4 py-2.5 font-bold text-navy-800 whitespace-nowrap">{{ $product->name }} <span class="text-slate-400 font-semibold">Stock {{ number_format((float) $product->current_stock, 0) }}</span></td>
                            <td class="px-4 py-2 text-right">
                                <input type="hidden" name="lub[{{ $i }}][product_id]" value="{{ $product->id }}">
                                <input type="number" step="0.01" min="0" name="lub[{{ $i }}][quantity]" value="{{ old("lub.$i.quantity") }}" placeholder="Qty" class="lub-qty w-28 px-3 py-2 rounded-xl border border-slate-300 text-right font-bold">
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">Rs. {{ number_format((float) $product->selling_price, 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-extrabold text-navy-800 whitespace-nowrap lub-amount">Rs. 0</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="bg-slate-50 border-t-2 border-slate-200 font-extrabold text-navy-800">
                    <td colspan="3" class="px-4 py-3 text-right whitespace-nowrap">Total Sale</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap" id="totalSale">Rs. 0</td>
                </tr></tfoot>
            </table>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 p-4 border-t border-slate-100 text-xs">
            @foreach ([['cash_amount', 'Cash'], ['pso_card_amount', 'PSO Card'], ['bank_amount', 'Online Deposit / Bank'], ['udhar_amount', 'Baqaya (Udhar)']] as [$field, $label])
                <label class="font-extrabold text-navy-800">{{ $label }}
                    <input type="number" step="0.01" min="0" name="{{ $field }}" value="{{ old($field) }}" placeholder="0" class="pay-input mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 text-right font-bold">
                </label>
            @endforeach
            <label class="font-extrabold text-navy-800">Udhar Customer
                <select name="customer_id" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300">
                    <option value="">— Customer select karen —</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-t border-slate-100">
            <p class="text-[11px] text-slate-400">Cash + PSO Card + Bank + Udhar = Total Sale hona chahiye. Save ke baad Cash Book khulega.</p>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-extrabold whitespace-nowrap">Save Cash Sale → Cash Book</button>
        </div>
    </form>
    @endif
</div>
<script>
(function () {
    const fuel = Array.from(document.querySelectorAll('.fuel-amount')).reduce((s, el) => s + (parseFloat(el.dataset.amount) || 0), 0);
    function fmt(n) { return 'Rs. ' + n.toLocaleString('en-US', {maximumFractionDigits: 0}); }
    function recalc() {
        let lub = 0;
        document.querySelectorAll('.lub-row').forEach(function (row) {
            const qty = parseFloat(row.querySelector('.lub-qty').value) || 0;
            const amt = qty * (parseFloat(row.dataset.rate) || 0);
            lub += amt;
            row.querySelector('.lub-amount').textContent = fmt(amt);
        });
        const total = fuel + lub;
        const el = document.getElementById('totalSale');
        if (el) el.textContent = fmt(total);
        const cash = document.querySelector('[name="cash_amount"]');
        const others = ['pso_card_amount', 'bank_amount', 'udhar_amount']
            .reduce((s, n) => s + (parseFloat(document.querySelector('[name="' + n + '"]').value) || 0), 0);
        if (cash && document.activeElement !== cash) cash.value = Math.max(total - others, 0).toFixed(2);
    }
    document.querySelectorAll('.lub-qty, .pay-input').forEach(function (i) { i.addEventListener('input', recalc); });
    recalc();
})();
</script>
@include('partials.enter-next')
@endsection
