@extends('layouts.dashboard')

@section('title', 'Reports & Analytics — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="pf-page-head flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Reports &amp; Analytics</h2>
            <p class="text-xs sm:text-sm text-slate-500">Date-filtered sales, purchases, expenses, and audit logs with Excel CSV export and print support.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('reports.stock') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm">
                Month-End Stock Report
            </a>
            <a href="{{ route('reports.pdf', ['from_date' => $fromDate, 'to_date' => $toDate]) }}" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm">
                Export PDF
            </a>
            <a href="{{ route('reports.export-xlsx', ['from_date' => $fromDate, 'to_date' => $toDate]) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                Export Excel (.xlsx)
            </a>
            <a href="{{ route('reports.export', ['from_date' => $fromDate, 'to_date' => $toDate]) }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">
                Export CSV
            </a>
            <a href="{{ route('reports.print', ['from_date' => $fromDate, 'to_date' => $toDate, 'auto' => 1]) }}" target="_blank" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">
                Print Report
            </a>
        </div>
    </div>

    {{-- Date Filter (Auto-updates on change) --}}
    <form method="GET" action="{{ route('reports.index') }}" class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4 flex flex-wrap items-end gap-3 text-xs print:hidden">
        <div>
            <label class="block font-bold text-navy-800 mb-1">From Date</label>
            <input type="date" name="from_date" value="{{ $fromDate }}" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
            <label class="block font-bold text-navy-800 mb-1">To Date</label>
            <input type="date" name="to_date" value="{{ $toDate }}" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300">
        </div>
    </form>

    {{-- Totals Summary --}}
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Total Sales ({{ $sales->count() }} txns)</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">Rs. {{ number_format($salesTotal, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Total Purchases ({{ $purchases->count() }})</div>
            <div class="text-2xl font-extrabold text-navy-800 mt-1">Rs. {{ number_format($purchasesTotal, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Total Expenses ({{ $expenses->count() }})</div>
            <div class="text-2xl font-extrabold text-red-600 mt-1">Rs. {{ number_format($expensesTotal, 2) }}</div>
        </div>
    </div>

    {{-- Mobile: Design 1 Reports cards picture same-to-same --}}
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Reports', 'subtitle' => 'Hisaab reports', 'chips' => [['all', 'All'], ['ready', 'Ready'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            <x-mobile-card title="Daily Sale Report" subtitle="Aaj ki sale" :amount="'Rs ' . number_format($salesTotal)" pill="Ready" pill-type="green" status="ready">
                <a class="pf-act pf-act-green" href="{{ route('reports.index', ['from_date' => $fromDate, 'to_date' => $toDate]) }}">View</a>
                <a class="pf-act pf-act-blue" href="{{ route('reports.pdf', ['from_date' => $fromDate, 'to_date' => $toDate]) }}">PDF</a>
                <a class="pf-act pf-act-orange" target="_blank" href="{{ route('reports.print', ['from_date' => $fromDate, 'to_date' => $toDate, 'auto' => 1]) }}">Print</a>
            </x-mobile-card>
            <x-mobile-card title="Purchases Report" subtitle="Supplier purchases" :amount="'Rs ' . number_format($purchasesTotal)" pill="Ready" pill-type="green" status="ready">
                <a class="pf-act pf-act-green" href="{{ route('purchases.index') }}">View</a>
                <a class="pf-act pf-act-blue" href="{{ route('reports.export-xlsx', ['from_date' => $fromDate, 'to_date' => $toDate]) }}">Excel</a>
                <a class="pf-act pf-act-orange" href="{{ route('reports.export', ['from_date' => $fromDate, 'to_date' => $toDate]) }}">CSV</a>
            </x-mobile-card>
            <x-mobile-card title="Expenses Report" subtitle="Roz ke kharchay" :amount="'Rs ' . number_format($expensesTotal)" pill="Ready" pill-type="green" status="ready">
                <a class="pf-act pf-act-green" href="{{ route('expenses.index') }}">View</a>
                <a class="pf-act pf-act-blue" href="{{ route('reports.pdf', ['from_date' => $fromDate, 'to_date' => $toDate]) }}">PDF</a>
                <a class="pf-act pf-act-orange" target="_blank" href="{{ route('reports.print', ['from_date' => $fromDate, 'to_date' => $toDate, 'auto' => 1]) }}">Print</a>
            </x-mobile-card>
            <x-mobile-card title="Stock Report" subtitle="Tank stock" amount="Stock" pill="Ready" pill-type="green" status="ready">
                <a class="pf-act pf-act-green" href="{{ route('reports.stock') }}">View</a>
                <a class="pf-act pf-act-blue" target="_blank" href="{{ route('reports.stock.print', ['month' => now()->format('Y-m'), 'auto' => 1]) }}">PDF</a>
                <a class="pf-act pf-act-orange" target="_blank" href="{{ route('reports.stock.print', ['month' => now()->format('Y-m'), 'auto' => 1]) }}">Print</a>
            </x-mobile-card>
            @foreach ($salesPage as $sale)
                <x-mobile-card :title="$sale->product->name" :subtitle="$sale->invoice_no . ' • ' . number_format($sale->quantity, 2) . ' ' . $sale->product->unit . ' • ' . strtoupper($sale->payment_method)" :amount="'Rs ' . number_format($sale->total_amount)" pill="Sale" pill-type="blue" status="ready" :today="$sale->created_at?->isToday() ?? false" />
            @endforeach
        </div>
        <div class="mt-4">{{ $salesPage->links() }}</div>
    </section>

    {{-- Sales Report Table --}}
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Sales Report ({{ $fromDate }} to {{ $toDate }})</h3>
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Invoice</th>
                    <th class="pb-2 font-bold">Station</th>
                    <th class="pb-2 font-bold">Product</th>
                    <th class="pb-2 font-bold">Qty</th>
                    <th class="pb-2 font-bold">Method</th>
                    <th class="pb-2 font-bold text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($salesPage as $s)
                    <tr>
                        <td class="py-2 text-slate-400 font-semibold">{{ $salesPage->firstItem() + $loop->index }}</td>
                        <td class="py-2 font-bold text-navy-800">{{ $s->invoice_no }}</td>
                        <td class="py-2">{{ $s->station->name }}</td>
                        <td class="py-2">{{ $s->product->name }}</td>
                        <td class="py-2">{{ number_format($s->quantity, 2) }} {{ $s->product->unit }}</td>
                        <td class="py-2 uppercase">{{ $s->payment_method }}</td>
                        <td class="py-2 text-right font-bold text-navy-800">Rs. {{ number_format($s->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-4 text-slate-500">No sales found in this date range.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $salesPage->links() }}</div>
    </div>
@endsection
