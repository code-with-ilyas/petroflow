@extends('layouts.print')

@section('title', 'Customer Udhar Ledger — Print')
@section('doc_title', 'Customer Credit (Udhar) Ledger')
@section('doc_subtitle')
    @if ($selectedCustomer)
        Customer: <strong>{{ $selectedCustomer->name }}</strong>
    @else
        All Customers ({{ $customers->count() }})
    @endif
@endsection

@section('content')
    {{-- Summary Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Customers</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">{{ $customers->count() }}</div>
        </div>
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Total Credit Limit</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">Rs. {{ number_format($customers->sum('credit_limit'), 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
            <div class="text-slate-500 font-semibold">Total Udhar Sales</div>
            <div class="text-base font-extrabold text-[#0b2545] mt-0.5">Rs. {{ number_format($creditSales->sum('total_amount') + ($dailyUdhar ?? collect())->sum('udhar_amount'), 2) }}</div>
        </div>
        <div class="p-3 rounded-xl border border-amber-200 bg-amber-50">
            <div class="text-amber-700 font-semibold">Outstanding Balance</div>
            <div class="text-base font-extrabold text-amber-700 mt-0.5">Rs. {{ number_format($customers->sum('balance'), 2) }}</div>
        </div>
    </div>

    {{-- Customer Balances Table --}}
    <div>
        <h2 class="text-sm font-extrabold text-[#0b2545] mb-2 uppercase tracking-wide">Customer Credit Summary</h2>
        <table class="w-full text-left text-xs border border-slate-200">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="p-2 border-b border-slate-200 w-10">S.No</th>
                    <th class="p-2 border-b border-slate-200">Customer</th>
                    <th class="p-2 border-b border-slate-200">Phone / Vehicle</th>
                    <th class="p-2 border-b border-slate-200">Station</th>
                    <th class="p-2 border-b border-slate-200 text-right">Credit Limit</th>
                    <th class="p-2 border-b border-slate-200 text-right">Outstanding Udhar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($customers as $c)
                    <tr>
                        <td class="p-2 text-slate-500">{{ $loop->iteration }}</td>
                        <td class="p-2 font-bold text-[#0b2545]">{{ $c->name }}</td>
                        <td class="p-2 text-slate-600">{{ $c->phone ?? '—' }} &bull; {{ $c->vehicle_no ?? '—' }}</td>
                        <td class="p-2">{{ $c->station->name }}</td>
                        <td class="p-2 text-right">Rs. {{ number_format($c->credit_limit, 2) }}</td>
                        <td class="p-2 text-right font-extrabold {{ $c->balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                            Rs. {{ number_format($c->balance, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-3 text-center text-slate-500">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Credit Sales History --}}
    <div>
        <h2 class="text-sm font-extrabold text-[#0b2545] mb-2 uppercase tracking-wide">Credit (Udhar) Sales Detail</h2>
        <table class="w-full text-left text-xs border border-slate-200">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="p-2 border-b border-slate-200 w-10">S.No</th>
                    <th class="p-2 border-b border-slate-200">Date</th>
                    <th class="p-2 border-b border-slate-200">Invoice</th>
                    <th class="p-2 border-b border-slate-200">Customer</th>
                    <th class="p-2 border-b border-slate-200">Product &amp; Qty</th>
                    <th class="p-2 border-b border-slate-200 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($creditSales as $sale)
                    <tr>
                        <td class="p-2 text-slate-500">{{ $loop->iteration }}</td>
                        <td class="p-2">{{ $sale->sold_at->format('d M Y') }}</td>
                        <td class="p-2 font-semibold">{{ $sale->invoice_no }}</td>
                        <td class="p-2 font-bold">{{ $sale->customer?->name ?? $sale->customer_name }}</td>
                        <td class="p-2">{{ $sale->product->name }} ({{ number_format($sale->quantity, 2) }} {{ $sale->product->unit }})</td>
                        <td class="p-2 text-right font-bold">Rs. {{ number_format($sale->total_amount, 2) }}</td>
                    </tr>
                @endforeach
                @foreach (($dailyUdhar ?? collect()) as $du)
                    <tr>
                        <td class="p-2 text-slate-500">{{ $creditSales->count() + $loop->iteration }}</td>
                        <td class="p-2">{{ \Illuminate\Support\Carbon::parse($du->sale_date)->format('d M Y') }}</td>
                        <td class="p-2 font-semibold">Daily Entry</td>
                        <td class="p-2 font-bold">{{ $du->customer?->name ?? 'Credit Customer' }}</td>
                        <td class="p-2">Daily Sale Baqaya ({{ $du->shift_label }})</td>
                        <td class="p-2 text-right font-bold">Rs. {{ number_format($du->udhar_amount, 2) }}</td>
                    </tr>
                @endforeach
                @if ($creditSales->isEmpty() && ($dailyUdhar ?? collect())->isEmpty())
                    <tr><td colspan="6" class="p-3 text-center text-slate-500">No credit sales recorded.</td></tr>
                @endif
            </tbody>
        </table>
    </div>

    {{-- Payments Received --}}
    <div>
        <h2 class="text-sm font-extrabold text-[#0b2545] mb-2 uppercase tracking-wide">Udhar Payments Received</h2>
        <table class="w-full text-left text-xs border border-slate-200">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="p-2 border-b border-slate-200 w-10">S.No</th>
                    <th class="p-2 border-b border-slate-200">Date</th>
                    <th class="p-2 border-b border-slate-200">Customer</th>
                    <th class="p-2 border-b border-slate-200">Reference / Notes</th>
                    <th class="p-2 border-b border-slate-200 text-right">Received</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($payments as $p)
                    <tr>
                        <td class="p-2 text-slate-500">{{ $loop->iteration }}</td>
                        <td class="p-2">{{ $p->paid_at->format('d M Y') }}</td>
                        <td class="p-2 font-bold">{{ $p->customer->name }}</td>
                        <td class="p-2 text-slate-600">{{ $p->reference_no ?? 'Cash/Bank' }} {{ $p->notes ? '— ' . $p->notes : '' }}</td>
                        <td class="p-2 text-right font-extrabold text-emerald-700">Rs. {{ number_format($p->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-3 text-center text-slate-500">No payments received yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
