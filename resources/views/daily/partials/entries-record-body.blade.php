{{-- Daily Entries Record — mukammal data (screen + print dono mein yehi body) --}}
@php $fmt = fn ($v) => number_format((float) $v, 2); @endphp

<div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-center">
    <div class="bg-white rounded-2xl border border-slate-200 p-3"><div class="text-[11px] font-bold text-slate-400">Total Sale</div><div class="text-base font-extrabold text-navy-800">Rs. {{ $fmt($totals['total_sale']) }}</div></div>
    <div class="bg-white rounded-2xl border border-slate-200 p-3"><div class="text-[11px] font-bold text-slate-400">Fuel ({{ $fmt($totals['fuel_litres']) }} L)</div><div class="text-base font-extrabold text-navy-800">Rs. {{ $fmt($totals['fuel_amount']) }}</div></div>
    <div class="bg-white rounded-2xl border border-slate-200 p-3"><div class="text-[11px] font-bold text-slate-400">Lub Sale</div><div class="text-base font-extrabold text-navy-800">Rs. {{ $fmt($totals['lub_amount']) }}</div></div>
    <div class="bg-white rounded-2xl border border-slate-200 p-3"><div class="text-[11px] font-bold text-slate-400">Cash Book Net</div><div class="text-base font-extrabold {{ $totals['cashbook_net'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">Rs. {{ $fmt($totals['cashbook_net']) }}</div></div>
</div>

{{-- Mobile: Design 1 Daily Record cards picture same-to-same --}}
<section class="pf-mobile" data-pf-list>
    @include('partials.mobile-list-head', ['title' => 'Daily Record', 'subtitle' => 'Har din ki entry • ' . \Illuminate\Support\Carbon::parse($date)->format('d M Y'), 'chips' => [['all', 'All'], ['nozzle', 'Nozzle'], ['cashsale', 'Cash Sale'], ['lub', 'Lub'], ['cashbook', 'Cash Book'], ['expenses', 'Expenses']]])
    <div class="pf-cards" data-pf-cards>
        @forelse ($readings as $r)
            <x-mobile-card :title="$r->nozzle?->name ?? 'Nozzle #'.$r->nozzle_id" :subtitle="($r->product?->name ?? '') . ' • ' . $r->shift_label . ' • Opening ' . $fmt($r->previous_reading) . ' • Closing ' . $fmt($r->current_reading) . ' • Net ' . $fmt($r->quantity_sold) . ' L'" :amount="'Rs ' . number_format($r->total_amount)" pill="Closed" pill-type="green" status="nozzle" />
        @empty
            <div class="pf-empty">Is date ki nozzle entry nahi hai.</div>
        @endforelse
        @foreach ($payments as $pay)
            <x-mobile-card :title="$pay->shift_label . ' Cash Sale'" :subtitle="'Cash Rs ' . number_format($pay->cash_amount) . ' • PSO Card Rs ' . number_format($pay->pso_card_amount) . ' • Bank Rs ' . number_format($pay->bank_amount) . ' • Baqaya Rs ' . number_format($pay->udhar_amount) . ($pay->customer ? ' • ' . $pay->customer->name : '')" :amount="'Rs ' . number_format($pay->total_amount)" pill="Cash Sale" pill-type="blue" status="cashsale" />
        @endforeach
        @foreach ($lubSales as $sale)
            <x-mobile-card :title="$sale->product?->name ?? 'Lub Item'" :subtitle="$sale->invoice_no . ' • Qty ' . $fmt($sale->quantity) . ' • Rate Rs ' . $fmt($sale->unit_price)" :amount="'Rs ' . number_format($sale->total_amount)" pill="Lub" pill-type="orange" status="lub" />
        @endforeach
        @foreach ($cashEntries as $entry)
            <x-mobile-card :title="$entry->party_name" :subtitle="$entry->entry_type . ($entry->description ? ' • ' . $entry->description : '')" :amount="'Rs ' . number_format($entry->debit ?: $entry->credit)" :pill="$entry->debit ? 'Cash In' : 'Cash Out'" pill-type="green" status="cashbook" />
        @endforeach
        @foreach ($expenses as $expense)
            <x-mobile-card :title="$expense->title" :subtitle="ucfirst($expense->category)" :amount="'Rs ' . number_format($expense->amount)" pill="Paid" pill-type="green" status="expenses" />
        @endforeach
    </div>
</section>

{{-- Nozzle readings --}}
<div class="pf-desktop-only bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="px-3 py-2 bg-navy-800 text-white text-xs font-extrabold">Nozzle Readings — {{ \Illuminate\Support\Carbon::parse($date)->format('d-m-Y') }}</div>
    <div class="overflow-auto"><table class="w-full text-xs min-w-[860px]">
        <thead><tr class="bg-slate-50 text-left text-slate-500">
            <th class="px-3 py-2 whitespace-nowrap">S.No</th><th class="px-3 py-2 whitespace-nowrap">Shift</th>
            <th class="px-3 py-2 whitespace-nowrap">Nozzle</th><th class="px-3 py-2 whitespace-nowrap">Product</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Opening</th><th class="px-3 py-2 text-right whitespace-nowrap">Closing</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Sales (L)</th><th class="px-3 py-2 text-right whitespace-nowrap">Test (L)</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Net Litre</th><th class="px-3 py-2 text-right whitespace-nowrap">Rate</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Amount</th>
        </tr></thead>
        <tbody>
            @forelse ($readings as $i => $r)
                <tr class="border-t border-slate-100">
                    <td class="px-3 py-2">{{ $i + 1 }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $r->shift_label }}</td>
                    <td class="px-3 py-2 font-bold text-navy-800 whitespace-nowrap">{{ $r->nozzle?->name ?? 'Nozzle #'.$r->nozzle_id }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $r->product?->name }}</td>
                    <td class="px-3 py-2 text-right">{{ $fmt($r->previous_reading) }}</td>
                    <td class="px-3 py-2 text-right">{{ $fmt($r->current_reading) }}</td>
                    <td class="px-3 py-2 text-right">{{ $fmt($r->gross_quantity ?? $r->quantity_sold) }}</td>
                    <td class="px-3 py-2 text-right">{{ $fmt($r->test_quantity) }}</td>
                    <td class="px-3 py-2 text-right font-bold">{{ $fmt($r->quantity_sold) }}</td>
                    <td class="px-3 py-2 text-right">{{ $fmt($r->rate) }}</td>
                    <td class="px-3 py-2 text-right font-bold">Rs. {{ $fmt($r->total_amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="px-4 py-5 text-center text-slate-500">Is date ki nozzle entry nahi hai.</td></tr>
            @endforelse
        </tbody>
        @if ($readings->isNotEmpty())
            <tfoot><tr class="border-t-2 border-slate-200 bg-slate-50 font-extrabold">
                <td colspan="8" class="px-3 py-2 text-right">Fuel Total</td>
                <td class="px-3 py-2 text-right">{{ $fmt($totals['fuel_litres']) }} L</td><td></td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['fuel_amount']) }}</td>
            </tr></tfoot>
        @endif
    </table></div>
</div>

{{-- Cash Sale / payment split + Lub --}}
<div class="pf-desktop-only bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="px-3 py-2 bg-navy-800 text-white text-xs font-extrabold">Cash Sale — Payment Split</div>
    <div class="overflow-auto"><table class="w-full text-xs min-w-[860px]">
        <thead><tr class="bg-slate-50 text-left text-slate-500">
            <th class="px-3 py-2 whitespace-nowrap">Shift</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Fuel Total</th><th class="px-3 py-2 text-right whitespace-nowrap">Lub Total</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Total Sale</th><th class="px-3 py-2 text-right whitespace-nowrap">Cash</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">PSO Card</th><th class="px-3 py-2 text-right whitespace-nowrap">Online / Bank</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Baqaya (Udhar)</th><th class="px-3 py-2 whitespace-nowrap">Udhar Customer</th>
        </tr></thead>
        <tbody>
            @forelse ($payments as $p)
                <tr class="border-t border-slate-100">
                    <td class="px-3 py-2 whitespace-nowrap">{{ $p->shift_label }}</td>
                    <td class="px-3 py-2 text-right">Rs. {{ $fmt($p->fuel_total) }}</td>
                    <td class="px-3 py-2 text-right">Rs. {{ $fmt($p->lub_total) }}</td>
                    <td class="px-3 py-2 text-right font-bold">Rs. {{ $fmt($p->total_amount) }}</td>
                    <td class="px-3 py-2 text-right">Rs. {{ $fmt($p->cash_amount) }}</td>
                    <td class="px-3 py-2 text-right">Rs. {{ $fmt($p->pso_card_amount) }}</td>
                    <td class="px-3 py-2 text-right">Rs. {{ $fmt($p->bank_amount) }}</td>
                    <td class="px-3 py-2 text-right">Rs. {{ $fmt($p->udhar_amount) }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $p->customer?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-5 text-center text-slate-500">Is date ki Cash Sale save nahi hui.</td></tr>
            @endforelse
        </tbody>
        @if ($payments->isNotEmpty())
            <tfoot><tr class="border-t-2 border-slate-200 bg-slate-50 font-extrabold">
                <td class="px-3 py-2">Total</td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['fuel_amount']) }}</td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['lub_amount']) }}</td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['total_sale']) }}</td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['cash']) }}</td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['pso_card']) }}</td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['bank']) }}</td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($totals['udhar']) }}</td><td></td>
            </tr></tfoot>
        @endif
    </table></div>
</div>

{{-- Lub items — mukammal data table --}}
<div class="pf-desktop-only bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="px-3 py-2 bg-navy-800 text-white text-xs font-extrabold">Lub Items — {{ \Illuminate\Support\Carbon::parse($date)->format('d-m-Y') }}</div>
    <div class="overflow-auto"><table class="w-full text-xs min-w-[640px]">
        <thead><tr class="bg-slate-50 text-left text-slate-500">
            <th class="px-3 py-2 whitespace-nowrap">S.No</th><th class="px-3 py-2 whitespace-nowrap">Lub Item</th>
            <th class="px-3 py-2 whitespace-nowrap">Invoice</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Qty</th><th class="px-3 py-2 text-right whitespace-nowrap">Rate</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Amount</th>
        </tr></thead>
        <tbody>
            @forelse ($lubSales as $i => $s)
                <tr class="border-t border-slate-100">
                    <td class="px-3 py-2">{{ $i + 1 }}</td>
                    <td class="px-3 py-2 font-bold text-navy-800 whitespace-nowrap">{{ $s->product?->name }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $s->invoice_no }}</td>
                    <td class="px-3 py-2 text-right">{{ $fmt($s->quantity) }}</td>
                    <td class="px-3 py-2 text-right">Rs. {{ $fmt($s->unit_price) }}</td>
                    <td class="px-3 py-2 text-right font-bold">Rs. {{ $fmt($s->total_amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-5 text-center text-slate-500">Is date ki Lub sale nahi hai.</td></tr>
            @endforelse
        </tbody>
        @if ($lubSales->isNotEmpty())
            <tfoot><tr class="border-t-2 border-slate-200 bg-slate-50 font-extrabold">
                <td colspan="3" class="px-3 py-2 text-right">Lub Total</td>
                <td class="px-3 py-2 text-right">{{ $fmt($lubSales->sum('quantity')) }}</td><td></td>
                <td class="px-3 py-2 text-right">Rs. {{ $fmt($lubSales->sum('total_amount')) }}</td>
            </tr></tfoot>
        @endif
    </table></div>
</div>

{{-- Cash Book entries --}}
<div class="pf-desktop-only bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="px-3 py-2 bg-navy-800 text-white text-xs font-extrabold">Cash Book Entries</div>
    <div class="overflow-auto"><table class="w-full text-xs min-w-[760px]">
        <thead><tr class="bg-slate-50 text-left text-slate-500">
            <th class="px-3 py-2 whitespace-nowrap">S.No</th><th class="px-3 py-2 whitespace-nowrap">Party / Naam</th>
            <th class="px-3 py-2 whitespace-nowrap">Type</th>
            <th class="px-3 py-2 text-right whitespace-nowrap">Debit (Aya)</th><th class="px-3 py-2 text-right whitespace-nowrap">Credit (Gaya)</th>
            <th class="px-3 py-2 whitespace-nowrap">Description</th>
        </tr></thead>
        <tbody>
            @forelse ($cashEntries as $i => $e)
                <tr class="border-t border-slate-100">
                    <td class="px-3 py-2">{{ $i + 1 }}</td>
                    <td class="px-3 py-2 font-bold text-navy-800 whitespace-nowrap">{{ $e->party_name }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $e->entry_type }}</td>
                    <td class="px-3 py-2 text-right font-bold text-emerald-700">{{ $e->debit ? 'Rs. '.$fmt($e->debit) : '—' }}</td>
                    <td class="px-3 py-2 text-right font-bold text-red-600">{{ $e->credit ? 'Rs. '.$fmt($e->credit) : '—' }}</td>
                    <td class="px-3 py-2 text-slate-500">{{ $e->description }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-5 text-center text-slate-500">Is date ki Cash Book entry nahi hai.</td></tr>
            @endforelse
        </tbody>
        @if ($cashEntries->isNotEmpty())
            <tfoot><tr class="border-t-2 border-slate-200 bg-slate-50 font-extrabold">
                <td colspan="3" class="px-3 py-2 text-right">Cash Book Total (Net Rs. {{ $fmt($totals['cashbook_net']) }})</td>
                <td class="px-3 py-2 text-right text-emerald-700">Rs. {{ $fmt($totals['cashbook_debit']) }}</td>
                <td class="px-3 py-2 text-right text-red-600">Rs. {{ $fmt($totals['cashbook_credit']) }}</td><td></td>
            </tr></tfoot>
        @endif
    </table></div>
</div>

@if ($expenses->isNotEmpty())
<div class="pf-desktop-only bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="px-3 py-2 bg-navy-800 text-white text-xs font-extrabold">Expenses — Rs. {{ $fmt($totals['expenses']) }}</div>
    <div class="overflow-auto"><table class="w-full text-xs min-w-[640px]">
        <thead><tr class="bg-slate-50 text-left text-slate-500">
            <th class="px-3 py-2 whitespace-nowrap">S.No</th><th class="px-3 py-2 whitespace-nowrap">Title</th>
            <th class="px-3 py-2 whitespace-nowrap">Category</th><th class="px-3 py-2 text-right whitespace-nowrap">Amount</th>
        </tr></thead>
        <tbody>
            @foreach ($expenses as $i => $e)
                <tr class="border-t border-slate-100">
                    <td class="px-3 py-2">{{ $i + 1 }}</td>
                    <td class="px-3 py-2 font-bold text-navy-800 whitespace-nowrap">{{ $e->title }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ ucfirst($e->category) }}</td>
                    <td class="px-3 py-2 text-right font-bold text-red-600">Rs. {{ $fmt($e->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
</div>
@endif

{{-- Din ka total --}}
<div class="bg-navy-800 text-white rounded-2xl p-4 text-xs">
    <div class="font-extrabold text-sm mb-2">Din Ka Total — {{ \Illuminate\Support\Carbon::parse($date)->format('d-m-Y') }}</div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
        <div>Total Sale<br><b class="text-base">Rs. {{ $fmt($totals['total_sale']) }}</b></div>
        <div>Cash<br><b class="text-base">Rs. {{ $fmt($totals['cash']) }}</b></div>
        <div>PSO Card / Bank<br><b class="text-base">Rs. {{ $fmt($totals['pso_card'] + $totals['bank']) }}</b></div>
        <div>Baqaya (Udhar)<br><b class="text-base">Rs. {{ $fmt($totals['udhar']) }}</b></div>
        <div>Cash Book Net<br><b class="text-base">Rs. {{ $fmt($totals['cashbook_net']) }}</b></div>
        <div>Expenses<br><b class="text-base">Rs. {{ $fmt($totals['expenses']) }}</b></div>
    </div>
</div>
