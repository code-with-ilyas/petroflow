@extends('layouts.print')

@section('title', "Sale Receipt {$sale->invoice_no}")
@section('doc_title', 'Sale Receipt')
@section('doc_subtitle')
    Invoice: {{ $sale->invoice_no }} &bull; {{ $sale->sold_at?->format('d M Y, h:i A') }}
@endsection

@push('styles')
    @if ($paper === 'thermal')
        <style>
            @page { size: 80mm auto; margin: 4mm; }
            .print-sheet { max-width: 80mm !important; padding: 6px !important; font-size: 11px; }
            .print-sheet h1 { font-size: 14px !important; }
        </style>
    @endif
@endpush

@section('content')
    @php
        $customerName = $sale->customer?->name ?? ($sale->customer_name ?: 'Walk-in Customer');
        $isCredit = $sale->payment_method === 'credit';
        $baqaya = $isCredit && $sale->customer ? (float) $sale->customer->balance : null;
        $invoiceItems = $invoiceItems ?? collect([$sale]);
        $grandTotal = (float) $invoiceItems->sum('total_amount');
        $discountTotal = (float) $invoiceItems->sum('discount_amount');
        $subtotal = $grandTotal + $discountTotal;
        $received = $sale->received_amount !== null ? (float) $sale->received_amount : ($isCredit ? 0 : $grandTotal);
    @endphp

    @if ($sale->status !== 'completed')
        <div class="rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3 text-center">
            <span class="text-red-700 font-extrabold uppercase tracking-widest">Reversed</span>
            @if ($sale->reversal_reason)
                <div class="text-xs text-red-600 mt-1">Reason: {{ $sale->reversal_reason }}</div>
            @endif
        </div>
    @endif

    {{-- Sale meta --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2.5">
            <div class="text-slate-500 font-semibold">Invoice No</div>
            <div class="font-extrabold text-[#0b2545] mt-0.5">{{ $sale->invoice_no }}</div>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2.5">
            <div class="text-slate-500 font-semibold">Date &amp; Time</div>
            <div class="font-extrabold text-[#0b2545] mt-0.5">{{ $sale->sold_at?->format('d M Y, h:i A') }}</div>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2.5">
            <div class="text-slate-500 font-semibold">Station</div>
            <div class="font-extrabold text-[#0b2545] mt-0.5">{{ $sale->station?->name ?? '—' }}</div>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2.5">
            <div class="text-slate-500 font-semibold">Customer</div>
            <div class="font-extrabold text-[#0b2545] mt-0.5">{{ $customerName }}</div>
        </div>
    </div>

    {{-- Items --}}
    <table class="w-full text-sm border border-slate-200 rounded-xl overflow-hidden">
        <thead>
            <tr class="bg-[#0b2545] text-white text-left">
                <th class="px-3 py-2.5 font-bold">#</th>
                <th class="px-3 py-2.5 font-bold">Product</th>
                <th class="px-3 py-2.5 font-bold text-right">Qty</th>
                <th class="px-3 py-2.5 font-bold text-right">Rate</th>
                <th class="px-3 py-2.5 font-bold text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoiceItems as $item)
            <tr class="border-t border-slate-100">
                <td class="px-3 py-2.5">{{ $loop->iteration }}</td>
                <td class="px-3 py-2.5 font-semibold text-[#0b2545]">{{ $item->product?->name ?? '—' }}</td>
                <td class="px-3 py-2.5 text-right">{{ number_format((float) $item->quantity, 2) }} {{ $item->product?->unit }}</td>
                <td class="px-3 py-2.5 text-right">Rs. {{ number_format((float) $item->unit_price, 2) }}</td>
                <td class="px-3 py-2.5 text-right font-bold">Rs. {{ number_format((float) $item->quantity * (float) $item->unit_price, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-slate-50 border-t border-slate-200"><td colspan="4" class="px-3 py-2 text-right font-bold">Subtotal</td><td class="px-3 py-2 text-right font-bold">Rs. {{ number_format($subtotal,2) }}</td></tr>
            @if ($discountTotal > 0)<tr class="bg-slate-50"><td colspan="4" class="px-3 py-2 text-right font-bold">Discount</td><td class="px-3 py-2 text-right font-bold">− Rs. {{ number_format($discountTotal,2) }}</td></tr>@endif
            <tr class="bg-slate-50 border-t-2 border-slate-300">
                <td colspan="4" class="px-3 py-2.5 text-right font-extrabold text-[#0b2545]">Grand Total</td>
                <td class="px-3 py-2.5 text-right font-extrabold text-[#0b2545]">Rs. {{ number_format($grandTotal, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if ($amountInWords)
        <p class="text-xs text-slate-600"><span class="font-bold text-[#0b2545]">Amount in words:</span> {{ $amountInWords }}</p>
    @endif

    {{-- Payment summary --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2.5">
            <div class="text-slate-500 font-semibold">Payment Method</div>
            <div class="font-extrabold text-[#0b2545] mt-0.5 uppercase">{{ str_replace('_', ' ', $sale->payment_method) }}</div>
        </div>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2.5">
            <div class="text-emerald-700 font-semibold">{{ $isCredit ? 'Credit (Udhar)' : 'Received' }}</div>
            <div class="font-extrabold text-emerald-800 mt-0.5">Rs. {{ number_format($isCredit ? $grandTotal : $received, 2) }}</div>
        </div>
        @if (! $isCredit && $received > $grandTotal)<div class="rounded-xl bg-blue-50 border border-blue-200 px-3 py-2.5"><div class="text-blue-700 font-semibold">Change</div><div class="font-extrabold text-blue-800 mt-0.5">Rs. {{ number_format($received-$grandTotal,2) }}</div></div>@endif
        @if ($baqaya !== null)
            <div class="rounded-xl bg-red-50 border border-red-200 px-3 py-2.5">
                <div class="text-red-700 font-semibold">Total Baqaya (Balance)</div>
                <div class="font-extrabold text-red-800 mt-0.5">Rs. {{ number_format($baqaya, 2) }}</div>
            </div>
        @endif
        <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2.5">
            <div class="text-slate-500 font-semibold">Sold By</div>
            <div class="font-extrabold text-[#0b2545] mt-0.5">{{ $sale->creator?->name ?? 'Staff' }}</div>
        </div>
    </div>

    <div class="rounded-xl bg-slate-50 border border-dashed border-slate-300 px-4 py-3 text-center text-xs text-slate-600">
        Shukriya! Aap ki khidmat hamari pehchan hai. Kisi bhi sawal ke liye station par rabta karen.
        <span class="block mt-1 font-semibold text-[#0b2545]">Thermal print ke liye URL mein <code>?paper=thermal</code> lagayen.</span>
    </div>
@endsection
