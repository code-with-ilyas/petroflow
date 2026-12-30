@extends('layouts.print')

@section('title', "Stock Report ({$monthLabel}) — Print")
@section('doc_title', 'Current & Month-End Stock Report')
@section('doc_subtitle')
    Report Month: <strong>{{ $monthLabel }}</strong>
@endsection

@section('content')
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Total Current Stock</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">{{ number_format($totalStockQty, 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Month Purchased / Sold</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">{{ number_format($totalPurchasedQty, 2) }} / {{ number_format($totalSoldQty, 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Cost Valuation</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">Rs. {{ number_format($totalCostValue, 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50">
            <div class="text-emerald-700 font-semibold">Retail Valuation</div>
            <div class="text-base font-extrabold text-emerald-800 mt-0.5">Rs. {{ number_format($totalRetailValue, 2) }}</div>
        </div>
    </div>

    <table class="w-full text-left text-xs border border-slate-200">
        <thead class="bg-slate-100 text-slate-700">
            <tr>
                <th class="p-2 border-b border-slate-200 w-10">S.No</th>
                <th class="p-2 border-b border-slate-200">Product</th>
                <th class="p-2 border-b border-slate-200">Station</th>
                <th class="p-2 border-b border-slate-200 text-right">Purchased</th>
                <th class="p-2 border-b border-slate-200 text-right">Sold</th>
                <th class="p-2 border-b border-slate-200 text-right">Current Stock</th>
                <th class="p-2 border-b border-slate-200 text-right">Cost Value</th>
                <th class="p-2 border-b border-slate-200 text-right">Retail Value</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse ($rows as $row)
                <tr>
                    <td class="p-2 text-slate-500">{{ $loop->iteration }}</td>
                    <td class="p-2 font-bold text-[#0b2545]">{{ $row['name'] }} ({{ strtoupper($row['unit']) }})</td>
                    <td class="p-2">{{ $row['station_name'] }}</td>
                    <td class="p-2 text-right">{{ number_format($row['purchased_qty'], 2) }}</td>
                    <td class="p-2 text-right">{{ number_format($row['sold_qty'], 2) }}</td>
                    <td class="p-2 text-right font-extrabold">{{ number_format($row['current_stock'], 2) }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format($row['cost_value'], 2) }}</td>
                    <td class="p-2 text-right font-bold text-emerald-700">Rs. {{ number_format($row['retail_value'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-3 text-center text-slate-500">No products found.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="bg-slate-100 font-extrabold text-[#0b2545] border-t-2 border-slate-300">
                <td colspan="6" class="p-2 text-right">Total Valuation</td>
                <td class="p-2 text-right">Rs. {{ number_format($totalCostValue, 2) }}</td>
                <td class="p-2 text-right">Rs. {{ number_format($totalRetailValue, 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
