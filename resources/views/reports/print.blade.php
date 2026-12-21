@extends('layouts.print')

@section('title', 'Sales & Financial Report — Print')
@section('doc_title', 'Sales & Financial Report')
@section('doc_subtitle')
    Period: <strong>{{ $fromDate }}</strong> to <strong>{{ $toDate }}</strong>
@endsection

@section('content')
    {{-- Totals Summary --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50">
            <div class="text-emerald-700 font-semibold">Total Sales ({{ $sales->count() }})</div>
            <div class="text-base font-extrabold text-emerald-800 mt-0.5">Rs. {{ number_format($salesTotal, 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Total Purchases ({{ $purchases->count() }})</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">Rs. {{ number_format($purchasesTotal, 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-red-200 bg-red-50">
            <div class="text-red-700 font-semibold">Total Expenses ({{ $expenses->count() }})</div>
            <div class="text-base font-extrabold text-red-700 mt-0.5">Rs. {{ number_format($expensesTotal, 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Net Cash Flow</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">Rs. {{ number_format($salesTotal - $purchasesTotal - $expensesTotal, 2) }}</div>
        </div>
    </div>

    {{-- Detailed Sales Table --}}
    <div>
        <h2 class="text-sm font-extrabold text-[#0b2545] mb-2 uppercase tracking-wide">Sales Detail</h2>
        <table class="w-full text-left text-xs border border-slate-200">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="p-2 border-b border-slate-200 w-10">S.No</th>
                    <th class="p-2 border-b border-slate-200">Date</th>
                    <th class="p-2 border-b border-slate-200">Invoice</th>
                    <th class="p-2 border-b border-slate-200">Station</th>
                    <th class="p-2 border-b border-slate-200">Product</th>
                    <th class="p-2 border-b border-slate-200">Qty</th>
                    <th class="p-2 border-b border-slate-200">Method</th>
                    <th class="p-2 border-b border-slate-200 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($sales as $s)
                    <tr>
                        <td class="p-2 text-slate-500">{{ $loop->iteration }}</td>
                        <td class="p-2">{{ $s->sold_at->format('d M Y') }}</td>
                        <td class="p-2 font-bold text-[#0b2545]">{{ $s->invoice_no }}</td>
                        <td class="p-2">{{ $s->station->name }}</td>
                        <td class="p-2">{{ $s->product->name }}</td>
                        <td class="p-2">{{ number_format($s->quantity, 2) }} {{ $s->product->unit }}</td>
                        <td class="p-2 uppercase">{{ str_replace('_', ' ', $s->payment_method) }}</td>
                        <td class="p-2 text-right font-bold text-[#0b2545]">Rs. {{ number_format($s->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-3 text-center text-slate-500">No sales found in this date range.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-slate-100 font-extrabold text-[#0b2545] border-t-2 border-slate-300">
                    <td colspan="7" class="p-2 text-right">Total Sales</td>
                    <td class="p-2 text-right">Rs. {{ number_format($salesTotal, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
