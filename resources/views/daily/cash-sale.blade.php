@extends('layouts.dashboard')
@section('title', 'Cash Sale — Daily Sale Flow')
@section('hide_sidebar', '1')
@section('flow_title', 'Cash Sale')
@section('flow_step', '2')
@section('flow_subtitle', 'Lubricant + Payment — fuel qty nozzle se auto')
@section('flow_form_id', 'cashSaleForm')
@section('flow_save_label', 'Save → Next Page')
@section('flow_header')
<span class="px-2.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-extrabold whitespace-nowrap">{{ $station->name }} • {{ \Carbon\Carbon::parse($date)->format('d-m-Y') }} • {{ $shift }}</span>
@endsection
@section('content')
<div class="flex-1 min-h-0 flex flex-col gap-2 overflow-hidden">
    @if ($payment)
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 text-sm text-emerald-800">
            Is date/shift ki Cash Sale save ho chuki hai — Total <b>Rs. {{ number_format((float) $payment->total_amount, 0) }}</b>.
            <a href="{{ route('cash-book.index', ['date' => $date]) }}" class="font-extrabold underline">Cash Book kholen →</a>
        </div>
    @else
    <form id="cashSaleForm" method="POST" action="{{ route('cash-sale.store') }}" data-enter-next class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden flex-1 min-h-0 flex flex-col">
        @csrf
        <input type="hidden" name="station_id" value="{{ $station->id }}">
        <input type="hidden" name="sale_date" value="{{ $date }}">
        <input type="hidden" name="shift_label" value="{{ $shift }}">
        <div class="overflow-auto shrink min-h-0">
            <table class="w-full text-xs min-w-[760px]">
                <thead><tr class="bg-navy-800 text-white text-left">
                    <th class="px-3 py-2 whitespace-nowrap">Product</th>
                    <th class="px-3 py-2 text-right whitespace-nowrap">Qty</th>
                    <th class="px-3 py-2 text-right whitespace-nowrap">Rate</th>
                    <th class="px-3 py-2 text-right whitespace-nowrap">Amount</th>
                </tr></thead>
                <tbody>
                    @forelse ($fuelRows as $row)
                        <tr class="border-t border-slate-100 bg-emerald-50/50">
                            <td class="px-3 py-1.5 font-bold text-navy-800 whitespace-nowrap">{{ $row['name'] }} <span class="text-emerald-600 font-semibold">(Nozzle se auto)</span></td>
                            <td class="px-3 py-1.5 text-right font-bold whitespace-nowrap">{{ number_format($row['qty'], 2) }} Litre</td>
                            <td class="px-3 py-1.5 text-right whitespace-nowrap">Rs. {{ number_format($row['rate'], 2) }}</td>
                            <td class="px-3 py-1.5 text-right font-extrabold text-navy-800 whitespace-nowrap fuel-amount" data-amount="{{ $row['amount'] }}">Rs. {{ number_format($row['amount'], 0) }}</td>
                        </tr>
                    @empty
                        <tr class="border-t border-slate-100"><td colspan="4" class="px-4 py-4 text-center text-slate-500">Is date/shift ki nozzle entry nahi mili — pehle <a class="font-bold underline" href="{{ route('nozzle-entry.index') }}">Daily Entry</a> save karen.</td></tr>
                    @endforelse
                    @foreach ($lubProducts as $i => $product)
                        <tr class="border-t border-slate-100 lub-row" data-rate="{{ (float) $product->selling_price }}">
                            <td class="px-3 py-1.5 font-bold text-navy-800 whitespace-nowrap">{{ $product->name }} <span class="text-slate-400 font-semibold">Stock {{ number_format((float) $product->current_stock, 0) }}</span></td>
                            <td class="px-4 py-2 text-right">
                                <input type="hidden" name="lub[{{ $i }}][product_id]" value="{{ $product->id }}">
                                <input type="number" step="0.01" min="0" name="lub[{{ $i }}][quantity]" value="{{ old("lub.$i.quantity") }}" placeholder="Qty" class="lub-qty w-28 px-3 py-2 rounded-xl border border-slate-300 text-right font-bold">
                            </td>
                            <td class="px-3 py-1.5 text-right whitespace-nowrap">Rs. {{ number_format((float) $product->selling_price, 2) }}</td>
                            <td class="px-3 py-1.5 text-right font-extrabold text-navy-800 whitespace-nowrap lub-amount">Rs. 0</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="bg-slate-50 border-t-2 border-slate-200 font-extrabold text-navy-800">
                    <td colspan="3" class="px-3 py-2 text-right whitespace-nowrap">Total Sale</td>
                    <td class="px-3 py-2 text-right whitespace-nowrap" id="totalSale">Rs. 0</td>
                </tr></tfoot>
            </table>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-2 px-3 pt-2 pb-1 border-t border-slate-100 text-xs items-end">
            @foreach ([['cash_amount', 'Cash'], ['pso_card_amount', 'PSO Card'], ['bank_amount', 'Online Deposit / Bank'], ['udhar_amount', 'Baqaya (Udhar)']] as [$field, $label])
                <label class="flex flex-col gap-1 font-extrabold text-navy-800"><span class="h-4 leading-4 whitespace-nowrap truncate">{{ $label }}</span>
                    <input type="number" step="0.01" min="0" name="{{ $field }}" value="{{ old($field) }}" placeholder="0" class="pay-input h-10 w-full px-3 rounded-xl border border-slate-300 text-right font-bold">
                </label>
            @endforeach
            <div class="flex flex-col gap-1 font-extrabold text-navy-800 relative" id="udharCustomerBox">
                <span class="h-4 leading-4 whitespace-nowrap truncate">Udhar Customer</span>
                <input type="hidden" name="customer_id" id="udharCustomerId" value="{{ old('customer_id') }}">
                <input type="text" id="udharCustomerSearch" autocomplete="off" placeholder="Click karen — customer select karen"
                    value="{{ $customers->firstWhere('id', old('customer_id'))?->name }}"
                    class="h-10 w-full px-3 rounded-xl border border-slate-300 font-bold cursor-pointer">
                {{-- Sirf dropdown scroll hoga, page nahi --}}
                <div id="udharCustomerList" class="hidden absolute left-0 right-0 bottom-full mb-1 bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-52 overflow-y-auto py-1">
                    <button type="button" data-id="" data-name="" class="udhar-option block w-full text-left px-3 py-2 font-semibold text-slate-400 hover:bg-emerald-50 whitespace-nowrap">— Customer select karen —</button>
                    @foreach ($customers as $customer)
                        <button type="button" data-id="{{ $customer->id }}" data-name="{{ $customer->name }}" class="udhar-option block w-full text-left px-3 py-2 font-semibold text-slate-700 hover:bg-emerald-50 whitespace-nowrap">{{ $customer->name }}</button>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="pf-daily-bottom flex items-center justify-between gap-2 px-3 py-2">
            <span></span>
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold whitespace-nowrap">Save → Cash Book</button>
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
    // Udhar Customer dropdown: click par khule, sirf list scroll ho.
    const uSearch = document.getElementById('udharCustomerSearch');
    const uList = document.getElementById('udharCustomerList');
    const uId = document.getElementById('udharCustomerId');
    if (uSearch && uList) {
        function showUdhar() {
            const q = uSearch.value.trim().toLowerCase();
            let any = false;
            uList.querySelectorAll('.udhar-option').forEach(function (o) {
                const match = !q || o.dataset.name.toLowerCase().includes(q) || o.dataset.id === '';
                o.style.display = match ? '' : 'none';
                if (match && o.dataset.id !== '') any = true;
            });
            uList.classList.remove('hidden');
        }
        uSearch.addEventListener('focus', showUdhar);
        uSearch.addEventListener('click', showUdhar);
        uSearch.addEventListener('input', function () { uId.value = ''; showUdhar(); });
        uSearch.addEventListener('blur', function () { setTimeout(() => uList.classList.add('hidden'), 150); });
        uList.querySelectorAll('.udhar-option').forEach(function (o) {
            o.addEventListener('mousedown', function (e) {
                e.preventDefault();
                uId.value = o.dataset.id;
                uSearch.value = o.dataset.name;
                uList.classList.add('hidden');
            });
        });
    }
})();
</script>
@include('partials.enter-next')
@endsection
