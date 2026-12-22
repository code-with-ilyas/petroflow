@extends('layouts.print')

@section('title', 'Stock Ledger — Print')
@section('doc_title', 'Stock Movement Ledger')
@section('doc_subtitle')
    @if ($fromDate || $toDate)
        Period: <strong>{{ $fromDate ?? 'Start' }}</strong> to <strong>{{ $toDate ?? 'Today' }}</strong>
    @else
        All movements (latest first)
    @endif
@endsection

@section('content')
    <table class="w-full text-left text-xs border border-slate-200">
        <thead class="bg-slate-100 text-slate-700">
            <tr>
                <th class="p-2 border-b border-slate-200">Date</th>
                <th class="p-2 border-b border-slate-200">Product</th>
                <th class="p-2 border-b border-slate-200">Tank</th>
                <th class="p-2 border-b border-slate-200">Movement</th>
                <th class="p-2 border-b border-slate-200 text-right">Qty In</th>
                <th class="p-2 border-b border-slate-200 text-right">Qty Out</th>
                <th class="p-2 border-b border-slate-200 text-right">Balance</th>
                <th class="p-2 border-b border-slate-200 text-right">Unit Cost</th>
                <th class="p-2 border-b border-slate-200">Notes</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse ($movements as $m)
                <tr>
                    <td class="p-2">{{ $m->created_at->format('d M Y h:i A') }}</td>
                    <td class="p-2 font-semibold">{{ $m->product->name }}</td>
                    <td class="p-2">{{ $m->tank?->name ?? '—' }}</td>
                    <td class="p-2">{{ $m->typeLabel() }}</td>
                    <td class="p-2 text-right">{{ (float) $m->qty_in > 0 ? number_format((float) $m->qty_in, 2) : '—' }}</td>
                    <td class="p-2 text-right">{{ (float) $m->qty_out > 0 ? number_format((float) $m->qty_out, 2) : '—' }}</td>
                    <td class="p-2 text-right font-bold">{{ number_format((float) $m->balance_after, 2) }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format((float) $m->unit_cost, 2) }}</td>
                    <td class="p-2">{{ $m->notes }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="p-4 text-center text-slate-500">No stock movements for this selection.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
