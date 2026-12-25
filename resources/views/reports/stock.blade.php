@extends('layouts.dashboard')

@section('title', 'Month-End & Current Stock Report — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Current &amp; Month-End Stock Report</h2>
            <p class="text-xs sm:text-sm text-slate-500">Automatic month-end stock valuation, monthly purchases vs sales movement, and A4 printable report.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('reports.stock.snapshot') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">
                    Save Month-End Snapshot
                </button>
            </form>
            <a href="{{ route('reports.stock.print', ['month' => $month, 'auto' => 1]) }}" target="_blank" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">
                Print Stock Report
            </a>
        </div>
    </div>

    {{-- Auto Month Selector (No Filter Button) --}}
    <form method="GET" action="{{ route('reports.stock') }}" class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-3">
            <label class="font-bold text-navy-800">Report Month:</label>
            <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 font-semibold text-navy-800">
        </div>
        <span class="text-slate-500">Showing stock &amp; movement for <strong class="text-navy-800">{{ $monthLabel }}</strong></span>
    </form>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Current Stock Qty</div>
            <div class="text-2xl font-extrabold text-navy-800 mt-1">{{ number_format($totalStockQty, 2) }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Purchased: {{ number_format($totalPurchasedQty, 2) }} &bull; Sold: {{ number_format($totalSoldQty, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Cost Valuation</div>
            <div class="text-2xl font-extrabold text-navy-800 mt-1">Rs. {{ number_format($totalCostValue, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Retail Valuation</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">Rs. {{ number_format($totalRetailValue, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Expected Stock Margin</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">Rs. {{ number_format($totalRetailValue - $totalCostValue, 2) }}</div>
        </div>
    </div>

    {{-- Current Stock Breakdown Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Current Stock &amp; Valuation Breakdown ({{ $monthLabel }})</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Product</th>
                    <th class="pb-2.5 font-bold">Station</th>
                    <th class="pb-2.5 font-bold text-right">Month Purchased</th>
                    <th class="pb-2.5 font-bold text-right">Month Sold</th>
                    <th class="pb-2.5 font-bold text-right">Current Stock</th>
                    <th class="pb-2.5 font-bold text-right">Cost Value</th>
                    <th class="pb-2.5 font-bold text-right">Retail Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-2.5">
                            <div class="font-bold text-navy-800">{{ $row['name'] }}</div>
                            <div class="text-[11px] text-slate-400 uppercase">{{ $row['category'] }} &bull; {{ $row['unit'] }}</div>
                        </td>
                        <td class="py-2.5 text-slate-600">{{ $row['station_name'] }}</td>
                        <td class="py-2.5 text-right text-slate-600">{{ number_format($row['purchased_qty'], 2) }}</td>
                        <td class="py-2.5 text-right text-slate-600">{{ number_format($row['sold_qty'], 2) }}</td>
                        <td class="py-2.5 text-right font-extrabold {{ $row['is_low_stock'] ? 'text-red-600' : 'text-navy-800' }}">
                            {{ number_format($row['current_stock'], 2) }} {{ $row['unit'] }}
                        </td>
                        <td class="py-2.5 text-right">Rs. {{ number_format($row['cost_value'], 2) }}</td>
                        <td class="py-2.5 text-right font-bold text-emerald-600">Rs. {{ number_format($row['retail_value'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-4 text-slate-500 text-xs">No products configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Saved Month-End Snapshots --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Saved Month-End Stock Snapshots</h3>
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Month</th>
                    <th class="pb-2 font-bold">Station</th>
                    <th class="pb-2 font-bold text-right">Products</th>
                    <th class="pb-2 font-bold text-right">Total Qty</th>
                    <th class="pb-2 font-bold text-right">Cost Value</th>
                    <th class="pb-2 font-bold text-right">Retail Value</th>
                    <th class="pb-2 font-bold text-right">Generated At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($snapshots as $snap)
                    <tr>
                        <td class="py-2 text-slate-400 font-semibold">{{ $snapshots->firstItem() + $loop->index }}</td>
                        <td class="py-2 font-bold text-navy-800">{{ $snap->report_month }}</td>
                        <td class="py-2">{{ $snap->station->name }}</td>
                        <td class="py-2 text-right">{{ $snap->total_products }}</td>
                        <td class="py-2 text-right font-semibold">{{ number_format($snap->total_stock_qty, 2) }}</td>
                        <td class="py-2 text-right">Rs. {{ number_format($snap->total_cost_value, 2) }}</td>
                        <td class="py-2 text-right font-bold text-emerald-600">Rs. {{ number_format($snap->total_retail_value, 2) }}</td>
                        <td class="py-2 text-right text-slate-500">{{ $snap->generated_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-4 text-slate-500">No month-end snapshots saved yet. Click "Save Month-End Snapshot" or wait for automatic month-end generation.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $snapshots->links() }}</div>
    </div>
@endsection
