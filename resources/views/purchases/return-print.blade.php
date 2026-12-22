@extends('layouts.print')

@section('title', 'Purchase Return Note — ' . $return->return_no)
@section('doc_title', 'Purchase Return Note')
@section('doc_subtitle')
    Return No: <strong>{{ $return->return_no }}</strong> &nbsp;|&nbsp;
    Date: <strong>{{ $return->returned_at->format('d-m-Y h:i A') }}</strong> &nbsp;|&nbsp;
    Against Purchase: <strong>{{ $return->purchase->invoice_no }}</strong>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-4 mb-4 text-xs">
        <div class="border border-slate-200 rounded-xl p-3">
            <div class="font-bold text-slate-500 uppercase tracking-wide mb-1">Supplier</div>
            <div class="font-extrabold text-navy-800 text-sm">{{ $return->supplier->name }}</div>
            @if ($return->supplier->company)<div>{{ $return->supplier->company }}</div>@endif
            @if ($return->supplier->phone)<div>{{ $return->supplier->phone }}</div>@endif
        </div>
        <div class="border border-slate-200 rounded-xl p-3">
            <div class="font-bold text-slate-500 uppercase tracking-wide mb-1">Station</div>
            <div class="font-extrabold text-navy-800 text-sm">{{ $return->station->name }}</div>
            <div>Returned by: {{ $return->creator?->name ?? '—' }}</div>
            @if ($return->reason)<div>Reason: {{ $return->reason }}</div>@endif
        </div>
    </div>

    <table class="w-full text-left text-xs border border-slate-200">
        <thead class="bg-slate-100 text-slate-700">
            <tr>
                <th class="p-2 border-b border-slate-200">Product</th>
                <th class="p-2 border-b border-slate-200 text-right">Quantity Returned</th>
                <th class="p-2 border-b border-slate-200 text-right">Rate</th>
                <th class="p-2 border-b border-slate-200 text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="p-2 font-semibold">{{ $return->product->name }}</td>
                <td class="p-2 text-right">{{ number_format((float) $return->quantity, 2) }} {{ $return->product->unit }}</td>
                <td class="p-2 text-right">Rs. {{ number_format((float) $return->rate, 2) }}</td>
                <td class="p-2 text-right font-bold">Rs. {{ number_format((float) $return->total_amount, 2) }}</td>
            </tr>
            <tr class="bg-slate-50">
                <td colspan="3" class="p-2 text-right font-extrabold text-navy-800">Total Return Amount</td>
                <td class="p-2 text-right font-extrabold text-navy-800">Rs. {{ number_format((float) $return->total_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-8 mt-10 text-xs">
        <div class="border-t border-slate-300 pt-2 text-slate-500">Supplier Signature</div>
        <div class="border-t border-slate-300 pt-2 text-slate-500">Station Manager Signature</div>
    </div>
@endsection
