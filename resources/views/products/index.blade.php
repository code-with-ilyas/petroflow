@extends('layouts.dashboard')

@section('title', 'Products & Price History — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">{{ collect(auth()->user()->tenant->fuelTypes())->map(fn ($t) => ['petrol' => 'Petrol', 'diesel' => 'Diesel', 'hobc' => 'HOBC', 'cng' => 'CNG', 'lubricants' => 'Lubricant'][$t])->implode(', ') }} Products</h2>
            <p class="text-xs sm:text-sm text-slate-500">Manage station-wise products, purchase/selling rates, profit margins, and price history.</p>
        </div>
        @if ($simpleMode !== 'index')
            <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-navy-800 text-xs font-bold hover:bg-slate-50">Back to Products</a>
        @endif
    </div>

    @if ($simpleMode === 'create')
        {{-- Add Product --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Product</h3>
            <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs" data-pf-mode="create">
                @csrf
                <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($stations as $st)
                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                    @endforeach
                </select>
                <input type="text" name="name" required placeholder="Product Name (e.g. Hi-Octane)" class="px-3 py-2 rounded-xl border border-slate-300">
                <select name="category" required class="px-3 py-2 rounded-xl border border-slate-300">
                    @if (auth()->user()->tenant->hasFuelType('petrol'))<option value="petrol">Petrol</option>@endif
                    @if (auth()->user()->tenant->hasFuelType('diesel'))<option value="diesel">Diesel</option>@endif
                    @if (auth()->user()->tenant->hasFuelType('cng'))<option value="cng">CNG</option>@endif
                    @if (auth()->user()->tenant->hasFuelType('lubricants'))<option value="lubricant">Lubricant</option>@endif
                    @if (auth()->user()->tenant->hasFuelType('lubricants'))<option value="engine_oil">Engine Oil</option>@endif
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
                <label class="px-3 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 font-bold text-slate-600 cursor-pointer">Product Photo<input type="file" name="image" accept="image/*" class="block mt-1 w-full text-[11px] font-normal"></label>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Add Product</button>
            </form>
        </div>
        @endcan
    @endif

    @if ($simpleMode === 'edit' && $editRecord)
        {{-- Edit Product --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Edit Product — {{ $editRecord->name }}</h3>
            @if ($editRecord->image_path)<img src="{{ $editRecord->imageUrl() }}" alt="{{ $editRecord->name }}" class="w-16 h-16 rounded-xl object-cover border border-slate-200 mb-3">@endif
            <form method="POST" action="{{ route('products.update', $editRecord) }}" enctype="multipart/form-data" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs" data-pf-mode="edit">
                @csrf
                <input type="text" name="name" value="{{ $editRecord->name }}" required placeholder="Product Name" class="px-3 py-2 rounded-xl border border-slate-300" title="Product Name">
                <select name="category" required class="px-3 py-2 rounded-xl border border-slate-300" title="Category">
                    @foreach (collect(['petrol' => 'Petrol', 'diesel' => 'Diesel', 'hobc' => 'HOBC', 'cng' => 'CNG', 'lubricant' => 'Lubricant', 'engine_oil' => 'Engine Oil', 'other' => 'Other'])->only(auth()->user()->tenant->allowedProductCategories()) as $value => $label)
                        <option value="{{ $value }}" @selected($editRecord->category === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="unit" required class="px-3 py-2 rounded-xl border border-slate-300" title="Unit">
                    @foreach (['Litre', 'Kg', 'Bottle', 'Pack'] as $unit)
                        <option value="{{ $unit }}" @selected($editRecord->unit === $unit)>{{ $unit }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" min="0" name="purchase_price" value="{{ $editRecord->purchase_price }}" required placeholder="Purchase Price" class="px-3 py-2 rounded-xl border border-slate-300" title="Purchase Price">
                <input type="number" step="0.01" min="0" name="selling_price" value="{{ $editRecord->selling_price }}" required placeholder="Selling Price" class="px-3 py-2 rounded-xl border border-slate-300" title="Selling Price">
                <input type="number" step="0.01" min="0" name="minimum_stock_alert" value="{{ $editRecord->minimum_stock_alert }}" placeholder="Min Stock Alert" class="px-3 py-2 rounded-xl border border-slate-300" title="Minimum Stock Alert">
                <label class="px-3 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 font-bold text-slate-600 cursor-pointer">Product Photo<input type="file" name="image" accept="image/*" class="block mt-1 w-full text-[11px] font-normal"></label>
                @if ($editRecord->image_path)<label class="px-3 py-2 text-[11px] font-semibold text-red-600"><input type="checkbox" name="remove_image" value="1"> Remove photo</label>@endif
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Save Product</button>
            </form>
        </div>
        @endcan
    @endif

    @if ($simpleMode === 'index')
        {{-- Mobile: Design 1 Products & Prices cards picture same-to-same --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Products & Prices', 'subtitle' => 'Rate list', 'chips' => [['all', 'All'], ['active', 'Active'], ['inactive', 'Inactive'], ['low', 'Low Stock']]])
            <div class="pf-cards" data-pf-cards>
                @forelse ($products as $prod)
                    <x-mobile-card :title="$prod->name" :subtitle="'Per ' . strtolower($prod->unit) . ' rate • Stock ' . number_format($prod->current_stock, 2) . ' ' . $prod->unit . ' • ' . $prod->station->name" :amount="'Rs ' . number_format($prod->selling_price, 2)" :pill="$prod->is_active ? 'Active' : 'Inactive'" :pill-type="$prod->is_active ? 'green' : 'red'" :status="($prod->is_active ? 'active' : 'inactive') . ($prod->isLowStock() ? ' low' : '')">
                        @can('stock.manage')
                            <a class="pf-act pf-act-green" href="{{ route('products.edit', $prod) }}">Edit Price</a>
                            <form class="pf-card-form" method="POST" action="{{ route('products.price', $prod) }}">
                                @csrf
                                <input type="number" step="0.01" name="purchase_price" value="{{ $prod->purchase_price }}" aria-label="Purchase Price">
                                <input type="number" step="0.01" name="selling_price" value="{{ $prod->selling_price }}" aria-label="Selling Price">
                                <button type="submit" class="pf-act pf-act-green">Update</button>
                            </form>
                            <form class="pf-act-form" method="POST" action="{{ route('products.toggle', $prod) }}">
                                @csrf
                                <button type="submit" class="pf-act pf-act-orange">{{ $prod->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                            </form>
                        @endcan
                        <a class="pf-act pf-act-orange" href="{{ route('stock-ledger.index') }}">Stock</a>
                    </x-mobile-card>
                @empty
                    <div class="pf-empty">No products yet.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $products->links() }}</div>
        </section>

        {{-- Products Table --}}
        <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <h3 class="text-base font-extrabold text-navy-800">Station Products</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" id="productSearch" placeholder="Search product..." class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-56">
                    @can('stock.manage')
                        <a href="{{ route('products.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">+ Add Product</a>
                    @endcan
                </div>
            </div>
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 text-xs">
                        <th class="pb-2.5 font-bold w-10">S.No</th>
                        <th class="pb-2.5 font-bold">Product</th>
                        <th class="pb-2.5 font-bold">Station</th>
                        <th class="pb-2.5 font-bold">Stock</th>
                        <th class="pb-2.5 font-bold">Margin</th>
                        <th class="pb-2.5 font-bold">Status</th>
                        <th class="pb-2.5 font-bold">Update Rates (Logs History)</th>
                        @can('stock.manage')
                            <th class="pb-2.5 font-bold">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody id="productRows" class="divide-y divide-slate-100">
                    @foreach ($products as $p)
                        <tr data-search-row class="{{ $p->is_active ? '' : 'opacity-60' }}">
                            <td class="py-3 text-slate-400 font-semibold">{{ $products->firstItem() + $loop->index }}</td>
                            <td class="py-3">
                                @if ($p->image_path)<img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 mb-1">@endif<div class="font-bold text-navy-800">{{ $p->name }}</div>
                                <div class="text-[11px] text-slate-500 uppercase">{{ $p->category }} • {{ $p->unit }}</div>
                            </td>
                            <td class="py-3 text-slate-600">{{ $p->station->name }}</td>
                            <td class="py-3 font-semibold {{ $p->isLowStock() ? 'text-red-600' : 'text-navy-800' }}">
                                {{ number_format($p->current_stock, 2) }} {{ $p->unit }}
                            </td>
                            <td class="py-3 font-bold text-emerald-600">Rs. {{ number_format($p->profitMargin(), 2) }}</td>
                            <td class="py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $p->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $p->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="py-3">
                                @can('stock.manage')
                                <form method="POST" action="{{ route('products.price', $p) }}" class="action-row">
                                    @csrf
                                    <input type="number" step="0.01" name="purchase_price" value="{{ $p->purchase_price }}" class="w-24 px-2 py-1 rounded-lg border border-slate-200" title="Purchase Price">
                                    <input type="number" step="0.01" name="selling_price" value="{{ $p->selling_price }}" class="w-24 px-2 py-1 rounded-lg border border-slate-200" title="Selling Price">
                                    <button type="submit" class="btn-action btn-update">Update</button>
                                </form>
                                @else
                                    <span class="text-slate-600">Rs. {{ number_format($p->selling_price, 2) }}</span>
                                @endcan
                            </td>
                            @can('stock.manage')
                            <td class="py-3">
                                <div class="action-row">
                                    <a href="{{ route('products.edit', $p) }}" class="btn-action btn-edit">Edit</a>
                                    <form method="POST" action="{{ route('products.toggle', $p) }}">
                                        @csrf
                                        <button type="submit" class="btn-action {{ $p->is_active ? 'btn-deactivate' : 'btn-reactivate' }}">
                                            {{ $p->is_active ? 'Deactivate' : 'Reactivate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4">{{ $products->links() }}</div>
        </div>

        {{-- Price History --}}
        @if ($priceHistories->isNotEmpty())
            <section class="pf-mobile" data-pf-list>
                <div class="pf-section-label">Price History</div>
                @include('partials.mobile-list-head', ['title' => '', 'subtitle' => '', 'chips' => [['all', 'All'], ['today', 'Today']]])
                <div class="pf-cards" data-pf-cards>
                    @foreach ($priceHistories as $h)
                        <x-mobile-card :title="$h->product->name" :subtitle="'Old Rs ' . $h->old_selling_price . ' • ' . ($h->changedBy?->name ?? 'System') . ' • ' . $h->created_at->format('d M Y')" :amount="'Rs ' . number_format($h->new_selling_price, 2)" pill="Rate" pill-type="orange" status="rate" :today="$h->created_at->isToday()" />
                    @endforeach
                </div>
            </section>
            <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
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
                                <td class="py-2 text-slate-400 font-semibold">{{ $priceHistories->firstItem() + $loop->index }}</td>
                                <td class="py-2 font-bold text-navy-800">{{ $h->product->name }}</td>
                                <td class="py-2 text-slate-500">Rs. {{ $h->old_selling_price }}</td>
                                <td class="py-2 font-bold text-emerald-600">Rs. {{ $h->new_selling_price }}</td>
                                <td class="py-2">{{ $h->changedBy?->name ?? 'System' }}</td>
                                <td class="py-2 text-slate-500">{{ $h->created_at->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            <div class="mt-4">{{ $priceHistories->links() }}</div>
            </div>
        @endif
        <script>
            document.getElementById('productSearch').addEventListener('input', function () {
                var term = this.value.trim().toLowerCase();
                document.querySelectorAll('#productRows [data-search-row]').forEach(function (row) {
                    row.style.display = !term || row.textContent.toLowerCase().indexOf(term) !== -1 ? '' : 'none';
                });
            });
        </script>
    @endif
@endsection
