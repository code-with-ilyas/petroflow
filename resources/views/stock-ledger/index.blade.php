@extends('layouts.dashboard')

@section('title', 'Stock Ledger — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Stock Ledger</h2>
            <p class="text-xs sm:text-sm text-slate-500">Every litre in and out — purchases, sales, meter{{ auth()->user()->tenant->hasFuelType('cng') ? ', CNG' : '' }}, dip adjustments and reversals, with running balance. Ledger balance always equals current stock.</p>
        </div>
        <div class="flex gap-2 text-xs font-bold">
            <a href="{{ route('stock-ledger.print', request()->query()) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white">Print</a>
            <a href="{{ route('stock-ledger.pdf', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white">PDF</a>
            <a href="{{ route('stock-ledger.csv', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">CSV</a>
            <a href="{{ route('stock-ledger.xlsx', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white">Excel</a>
        </div>
    </div>

    {{-- Balance check cards --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($products as $p)
            @php $ledgerBalance = (float) ($balances[$p->id] ?? 0); @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
                <div class="text-xs font-bold text-slate-500">{{ $p->name }}</div>
                <div class="text-lg font-extrabold text-navy-800 mt-1">{{ number_format((float) $p->current_stock, 2) }} {{ $p->unit }}</div>
                <div class="text-[11px] mt-1 {{ abs($ledgerBalance - (float) $p->current_stock) < 0.005 ? 'text-emerald-600' : 'text-red-600' }} font-semibold">
                    Ledger: {{ number_format($ledgerBalance, 2) }} {{ abs($ledgerBalance - (float) $p->current_stock) < 0.005 ? '✓ matches stock' : '— difference!' }}
                </div>
                <div class="text-[11px] text-slate-500">Avg cost: Rs. {{ number_format((float) ($p->average_cost ?: $p->purchase_price), 2) }} / {{ $p->unit }}</div>
            </div>
        @endforeach
    </div>

    {{-- Live controls (no Filter/Apply buttons) — professional filter bar --}}
    <form method="GET" action="{{ route('stock-ledger.index') }}" id="ledgerControls" class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
        <div class="px-4 py-2.5 bg-navy-800 text-white text-xs font-extrabold uppercase tracking-wide">Search &amp; Filter</div>
        <div class="p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 text-xs items-end">
            <label class="font-bold text-slate-600 lg:col-span-1">Search
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search product, tank, type..." class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-400" data-live-submit>
            </label>
            <label class="font-bold text-slate-600">Product
                <select name="product_id" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 font-semibold bg-white" onchange="this.form.submit()">
                    <option value="">All Products</option>
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}" @selected((string) request('product_id') === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="font-bold text-slate-600">Tank
                <select name="tank_id" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 font-semibold bg-white" onchange="this.form.submit()">
                    <option value="">All Tanks</option>
                    @foreach ($tanks as $t)
                        <option value="{{ $t->id }}" @selected((string) request('tank_id') === (string) $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="font-bold text-slate-600">From Date
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 font-semibold" onchange="this.form.submit()">
            </label>
            <label class="font-bold text-slate-600">To Date
                <span class="flex gap-2">
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 font-semibold" onchange="this.form.submit()">
                    @if (request()->hasAny(['search', 'product_id', 'tank_id', 'from_date', 'to_date']))
                        <a href="{{ route('stock-ledger.index') }}" class="mt-1 px-3 py-2.5 rounded-xl bg-red-50 text-red-600 font-extrabold whitespace-nowrap">Clear</a>
                    @endif
                </span>
            </label>
        </div>
    </form>

    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Stock Ledger', 'subtitle' => 'Every litre in and out, with running balance', 'chips' => [['all', 'All'], ['in', 'Stock In'], ['out', 'Stock Out']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($movements as $m)
                <x-mobile-card :title="$m->product->name" :subtitle="$m->created_at->format('d M Y h:i A') . ' • ' . ($m->tank?->name ?? 'No Tank') . ((float) $m->qty_in > 0 ? ' • +' . number_format((float) $m->qty_in, 2) . ' In' : '') . ((float) $m->qty_out > 0 ? ' • -' . number_format((float) $m->qty_out, 2) . ' Out' : '') . ' • Tank Bal ' . ($m->tank_balance_after !== null ? number_format((float) $m->tank_balance_after, 2) : '-') . ' • Rs ' . number_format((float) $m->unit_cost, 2) . ($m->notes ? ' • ' . $m->notes : '') . ($m->creator?->name ? ' • ' . $m->creator->name : '')" :amount="number_format((float) $m->balance_after, 2) . ' ' . $m->product->unit" :pill="$m->typeLabel()" :pill-type="(float) $m->qty_in > 0 ? 'green' : 'red'" :status="(float) $m->qty_in > 0 ? 'in' : 'out'" :today="$m->created_at->isToday()" />
            @empty
                <div class="pf-empty">No stock movements yet for this selection.</div>
            @endforelse
        </div>
    </section>

    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden pf-desktop-only">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-bold">Date</th>
                        <th class="px-4 py-3 font-bold">Product / Tank</th>
                        <th class="px-4 py-3 font-bold">Movement</th>
                        <th class="px-4 py-3 font-bold text-right">Qty In</th>
                        <th class="px-4 py-3 font-bold text-right">Qty Out</th>
                        <th class="px-4 py-3 font-bold text-right">Balance</th>
                        <th class="px-4 py-3 font-bold text-right">Tank Balance</th>
                        <th class="px-4 py-3 font-bold text-right">Unit Cost</th>
                        <th class="px-4 py-3 font-bold">Notes / By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movements as $m)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500 whitespace-nowrap">{{ $m->created_at->format('d M Y h:i A') }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-navy-800">{{ $m->product->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $m->tank?->name ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-2.5"><span class="px-2 py-1 rounded-lg bg-slate-100 font-semibold text-slate-700">{{ $m->typeLabel() }}</span></td>
                            <td class="px-4 py-2.5 text-right font-semibold text-emerald-600">{{ (float) $m->qty_in > 0 ? '+' . number_format((float) $m->qty_in, 2) : '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-red-600">{{ (float) $m->qty_out > 0 ? '−' . number_format((float) $m->qty_out, 2) : '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-extrabold text-navy-800">{{ number_format((float) $m->balance_after, 2) }}</td>
                            <td class="px-4 py-2.5 text-right text-slate-600">{{ $m->tank_balance_after !== null ? number_format((float) $m->tank_balance_after, 2) : '—' }}</td>
                            <td class="px-4 py-2.5 text-right text-slate-600">Rs. {{ number_format((float) $m->unit_cost, 2) }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $m->notes }}<div class="text-[11px]">{{ $m->creator?->name }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-slate-500">No stock movements yet for this selection.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $movements->links() }}</div>
    </div>

    <script>
        // Live search: submit shortly after typing stops (no buttons).
        document.querySelectorAll('[data-live-submit]').forEach(function (input) {
            var timer;
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { input.form.submit(); }, 600);
            });
        });
    </script>
@endsection
