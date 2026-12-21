@extends('layouts.print')

@section('title', "Trip Slip {$trip->trip_no} — Print")
@section('doc_title', 'Driver Trip & Fuel Dispatch Slip')
@section('doc_subtitle')
    Trip #: <strong>{{ $trip->trip_no }}</strong> &bull; Date: <strong>{{ $trip->trip_date->format('d M Y') }}</strong>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-4 text-xs">
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
            <div class="font-extrabold text-[#0b2545] uppercase tracking-wide mb-2">Driver &amp; Route Details</div>
            <div><span class="text-slate-500">Driver Name:</span> <strong class="text-[#0b2545]">{{ $trip->driver_name }}</strong></div>
            <div><span class="text-slate-500">Phone:</span> <strong>{{ $trip->driver_phone ?? '—' }}</strong></div>
            <div><span class="text-slate-500">Vehicle No:</span> <strong class="text-[#0b2545]">{{ $trip->vehicle_no }}</strong></div>
            <div><span class="text-slate-500">Route:</span> <strong>{{ $trip->route_from }} → {{ $trip->route_to }}</strong></div>
            <div><span class="text-slate-500">Status:</span> <strong class="uppercase">{{ $trip->status }}</strong></div>
        </div>

        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
            <div class="font-extrabold text-[#0b2545] uppercase tracking-wide mb-2">Station &amp; Billing</div>
            <div><span class="text-slate-500">Station:</span> <strong>{{ $trip->station->name }} ({{ $trip->station->code }})</strong></div>
            <div><span class="text-slate-500">Fleet / Customer:</span> <strong>{{ $trip->customer?->name ?? 'Company / Walk-in' }}</strong></div>
            <div><span class="text-slate-500">Linked Sale Invoice:</span> <strong class="text-emerald-700">{{ $trip->sale?->invoice_no ?? 'N/A' }}</strong></div>
            <div><span class="text-slate-500">Payment Method:</span> <strong class="uppercase">{{ str_replace('_', ' ', $trip->payment_method) }}</strong></div>
            <div><span class="text-slate-500">Driver Allowance:</span> <strong>Rs. {{ number_format($trip->trip_allowance, 2) }}</strong></div>
        </div>
    </div>

    <table class="w-full text-left text-xs border border-slate-200">
        <thead class="bg-slate-100 text-slate-700">
            <tr>
                <th class="p-2 border-b border-slate-200 w-10">S.No</th>
                <th class="p-2 border-b border-slate-200">Fuel / Product</th>
                <th class="p-2 border-b border-slate-200 text-right">Litres / Qty</th>
                <th class="p-2 border-b border-slate-200 text-right">Rate (Rs.)</th>
                <th class="p-2 border-b border-slate-200 text-right">Fuel Amount (Rs.)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="p-2 text-slate-500">1</td>
                <td class="p-2 font-bold text-[#0b2545]">{{ $trip->product?->name ?? 'No Fuel Issued' }}</td>
                <td class="p-2 text-right">{{ number_format($trip->litres_issued, 2) }} {{ $trip->product?->unit ?? '' }}</td>
                <td class="p-2 text-right">{{ number_format($trip->unit_price, 2) }}</td>
                <td class="p-2 text-right font-extrabold text-[#0b2545]">Rs. {{ number_format($trip->fuel_amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($trip->notes)
        <div class="p-3 rounded-xl border border-slate-200 text-xs text-slate-600">
            <strong>Notes:</strong> {{ $trip->notes }}
        </div>
    @endif
@endsection
