@extends('layouts.dashboard')

@section('title', 'Purchases & Suppliers — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">Purchases &amp; Supplier Ledgers</h2>
        <p class="text-xs sm:text-sm text-slate-500">Record fuel purchases (auto-updates tank stock), register suppliers, and track payable balances.</p>
    </div>

    <div class="grid lg:grid-cols-2 gap-5">
        {{-- Record Purchase --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Record Fuel / Product Purchase</h3>
            <form method="POST" action="{{ route('purchases.store') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <select name="supplier_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }} ({{ $sup->station->code }})</option>
                        @endforeach
                    </select>
                    <select name="product_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">{{ $p->station->code }} • {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <input type="number" step="0.01" name="quantity" required placeholder="Qty" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="rate" required placeholder="Rate" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="tax_amount" value="0" placeholder="Tax" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="paid_amount" value="0" placeholder="Paid Now" class="px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Record Purchase</button>
            </form>
        </div>

        {{-- Pay Supplier & Register Supplier --}}
        <div class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
                <h3 class="text-base font-extrabold text-navy-800 mb-3">Pay Supplier</h3>
                <form method="POST" action="{{ route('purchases.pay') }}" class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                    @csrf
                    <select name="supplier_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }} (Due: {{ number_format($sup->balance) }})</option>
                        @endforeach
                    </select>
                    <select name="account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.01" name="amount" required placeholder="Amount" class="px-3 py-2 rounded-xl border border-slate-300">
                    <button type="submit" class="px-3 py-2 rounded-xl bg-navy-800 text-white font-bold">Pay</button>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
                <h3 class="text-base font-extrabold text-navy-800 mb-3">Register New Supplier</h3>
                <form method="POST" action="{{ route('purchases.suppliers.store') }}" class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                    @csrf
                    <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" required placeholder="Supplier Name" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="text" name="phone" placeholder="Phone" class="px-3 py-2 rounded-xl border border-slate-300">
                    <button type="submit" class="px-3 py-2 rounded-xl bg-emerald-500 text-white font-bold">+ Add</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Purchases Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Recent Purchases</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Invoice</th>
                    <th class="pb-2 font-bold">Supplier</th>
                    <th class="pb-2 font-bold">Product</th>
                    <th class="pb-2 font-bold">Qty</th>
                    <th class="pb-2 font-bold text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($purchases as $pur)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-2.5 font-bold text-navy-800">{{ $pur->invoice_no }}</td>
                        <td class="py-2.5">{{ $pur->supplier->name }}</td>
                        <td class="py-2.5">{{ $pur->product->name }}</td>
                        <td class="py-2.5 font-semibold text-emerald-600">+{{ number_format($pur->quantity, 2) }} {{ $pur->product->unit }}</td>
                        <td class="py-2.5 text-right font-extrabold text-navy-800">Rs. {{ number_format($pur->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No purchases recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
