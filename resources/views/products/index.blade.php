@extends('layouts.dashboard')

@section('title', 'Products & Price History — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">Fuel, CNG &amp; Lubricant Products</h2>
        <p class="text-xs sm:text-sm text-slate-500">Manage station-wise products, purchase/selling rates, profit margins, and price history.</p>
    </div>

    {{-- Add Product --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Product</h3>
        <form method="POST" action="{{ route('products.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            @csrf
            <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                @foreach ($stations as $st)
                    <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                @endforeach
            </select>
            <input type="text" name="name" required placeholder="Product Name (e.g. Hi-Octane)" class="px-3 py-2 rounded-xl border border-slate-300">
            <select name="category" required class="px-3 py-2 rounded-xl border border-slate-300">
                <option value="petrol">Petrol</option>
                <option value="diesel">Diesel</option>
                <option value="cng">CNG</option>
                <option value="lubricant">Lubricant</option>
                <option value="engine_oil">Engine Oil</option>
                <option value="other">Other</option>
            </select>
            <select name="unit" required class="px-3 py-2 rounded-xl border border-slate-300">
                <option value="Litre">Litre</option>
                <option value="Kg">Kg</option>
                <option value="Bottle">Bottle</option>
                <option value="Pack">Pack</option>
            </select>
            <input type="number" step="0.01" name="purchase_price" required placeholder="Purchase Price" class="px-3 py-2 rounded-xl border border-slate-300">
            <input type="number" step="0.01" name="selling_price" required placeholder="Selling Price" class="px-3 py-2 rounded-xl border border-slate-300">
            <input type="number" step="0.01" name="current_stock" placeholder="Opening Stock" class="px-3 py-2 rounded-xl border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Add Product</button>
        </form>
    </div>

    {{-- Products Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Station Products</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Product</th>
                    <th class="pb-2.5 font-bold">Station</th>
                    <th class="pb-2.5 font-bold">Stock</th>
                    <th class="pb-2.5 font-bold">Margin</th>
                    <th class="pb-2.5 font-bold">Update Rates (Logs History)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($products as $p)
                    <tr>
                        <td class="py-3 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-3">
                            <div class="font-bold text-navy-800">{{ $p->name }}</div>
                            <div class="text-[11px] text-slate-500 uppercase">{{ $p->category }} • {{ $p->unit }}</div>
                        </td>
                        <td class="py-3 text-slate-600">{{ $p->station->name }}</td>
                        <td class="py-3 font-semibold {{ $p->isLowStock() ? 'text-red-600' : 'text-navy-800' }}">
                            {{ number_format($p->current_stock, 2) }} {{ $p->unit }}
                        </td>
                        <td class="py-3 font-bold text-emerald-600">Rs. {{ number_format($p->profitMargin(), 2) }}</td>
                        <td class="py-3">
                            <form method="POST" action="{{ route('products.price', $p) }}" class="flex items-center gap-1.5 text-xs">
                                @csrf
                                <input type="number" step="0.01" name="purchase_price" value="{{ $p->purchase_price }}" class="w-24 px-2 py-1 rounded-lg border border-slate-200" title="Purchase Price">
                                <input type="number" step="0.01" name="selling_price" value="{{ $p->selling_price }}" class="w-24 px-2 py-1 rounded-lg border border-slate-200" title="Selling Price">
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-navy-800 text-white font-bold">Update</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Price History --}}
    @if ($priceHistories->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Recent Price History</h3>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="pb-2 font-bold w-10">S.No</th>
                        <th class="pb-2 font-bold">Product</th>
                        <th class="pb-2 font-bold">Old Selling</th>
                        <th class="pb-2 font-bold">New Selling</th>
                        <th class="pb-2 font-bold">Changed By</th>
                        <th class="pb-2 font-bold">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($priceHistories as $h)
                        <tr>
                            <td class="py-2 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                            <td class="py-2 font-bold text-navy-800">{{ $h->product->name }}</td>
                            <td class="py-2 text-slate-500">Rs. {{ $h->old_selling_price }}</td>
                            <td class="py-2 font-bold text-emerald-600">Rs. {{ $h->new_selling_price }}</td>
                            <td class="py-2">{{ $h->changedBy?->name ?? 'System' }}</td>
                            <td class="py-2 text-slate-500">{{ $h->created_at->format('d M Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
