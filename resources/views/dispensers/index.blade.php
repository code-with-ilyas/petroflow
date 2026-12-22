@extends('layouts.dashboard')

@section('title', 'Dispensers & Nozzles — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">Dispensers &amp; Nozzles</h2>
        <p class="text-xs sm:text-sm text-slate-500">Add and manage dispenser units and their nozzles. Each nozzle links to a tank and product, so meter readings deduct the right stock. Deactivated dispensers/nozzles disappear from the meter dropdown — history stays safe.</p>
    </div>

    @can('stock.manage')
        <div class="grid lg:grid-cols-2 gap-5">
            {{-- Add Dispenser --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
                <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Dispenser</h3>
                <form method="POST" action="{{ route('dispensers.store') }}" class="grid sm:grid-cols-2 gap-3 text-xs">
                    @csrf
                    <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                    <input type="text" name="code" required placeholder="Code (e.g. DISP-02)" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="text" name="name" required placeholder="Dispenser Name (e.g. Dispenser Unit 2)" class="px-3 py-2 rounded-xl border border-slate-300 sm:col-span-2">
                    <button type="submit" class="sm:col-span-2 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Add Dispenser</button>
                </form>
            </div>

            {{-- Add Nozzle --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
                <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Nozzle</h3>
                @if ($dispensers->isNotEmpty() && $products->isNotEmpty())
                    <form method="POST" action="{{ route('nozzles.store') }}" class="grid sm:grid-cols-2 gap-3 text-xs">
                        @csrf
                        <select name="dispenser_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                            @foreach ($dispensers as $d)
                                <option value="{{ $d->id }}">{{ $d->station->code }} • {{ $d->name }} ({{ $d->code }}){{ $d->is_active ? '' : ' — Inactive' }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="nozzle_number" required placeholder="Nozzle Number (e.g. N3)" class="px-3 py-2 rounded-xl border border-slate-300">
                        <input type="text" name="name" required placeholder="Nozzle Name (e.g. Petrol Nozzle 3)" class="px-3 py-2 rounded-xl border border-slate-300 sm:col-span-2">
                        <select name="product_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->station->code }} • {{ $p->name }}</option>
                            @endforeach
                        </select>
                        <select name="tank_id" class="px-3 py-2 rounded-xl border border-slate-300">
                            <option value="">No Tank (product stock only)</option>
                            @foreach ($tanks as $t)
                                <option value="{{ $t->id }}">{{ $t->station->code }} • {{ $t->name }} ({{ $t->product->name }})</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" min="0" name="current_reading" placeholder="Opening Meter Reading" class="px-3 py-2 rounded-xl border border-slate-300">
                        <button type="submit" class="py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold">+ Add Nozzle</button>
                    </form>
                    <p class="text-[11px] text-slate-500 mt-2">Tank must hold the same product as the nozzle. Opening reading is where the meter chain starts.</p>
                @else
                    <p class="text-xs text-slate-500">Add a dispenser and an active product first, then nozzles can be added here.</p>
                @endif
            </div>
        </div>
    @endcan

    {{-- Dispensers Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <h3 class="text-base font-extrabold text-navy-800">Dispensers</h3>
            <input type="search" data-live-search="dispenserRows" placeholder="Search dispenser..." class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-56">
        </div>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Dispenser</th>
                    <th class="pb-2.5 font-bold">Station</th>
                    <th class="pb-2.5 font-bold">Nozzles</th>
                    <th class="pb-2.5 font-bold">Status</th>
                    @can('stock.manage')
                        <th class="pb-2.5 font-bold">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody id="dispenserRows" class="divide-y divide-slate-100">
                @forelse ($dispensers as $d)
                    <tr data-search-row class="{{ $d->is_active ? '' : 'opacity-60' }}">
                        <td class="py-3 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-3">
                            <div class="font-bold text-navy-800">{{ $d->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $d->code }}</div>
                        </td>
                        <td class="py-3 text-slate-600">{{ $d->station->name }}</td>
                        <td class="py-3 font-semibold text-navy-800">{{ $d->nozzles_count }}</td>
                        <td class="py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $d->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                {{ $d->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        @can('stock.manage')
                            <td class="py-3">
                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <details>
                                        <summary class="px-2.5 py-1 rounded-lg bg-navy-800 text-white font-bold cursor-pointer list-none">Edit</summary>
                                        <form method="POST" action="{{ route('dispensers.update', $d) }}" class="flex items-center gap-1.5 mt-2">
                                            @csrf
                                            <input type="text" name="name" value="{{ $d->name }}" required class="w-44 px-2 py-1 rounded-lg border border-slate-200" title="Dispenser Name">
                                            <input type="text" name="code" value="{{ $d->code }}" required class="w-24 px-2 py-1 rounded-lg border border-slate-200" title="Code">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-500 text-white font-bold">Save</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('dispensers.toggle', $d) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg font-bold {{ $d->is_active ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                            {{ $d->is_active ? 'Deactivate' : 'Reactivate' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('dispensers.destroy', $d) }}" onsubmit="return confirm('Delete {{ $d->name }}? This only works if it has no meter readings.')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-bold">Delete</button>
                                    </form>
                                </div>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No dispensers yet. Add the first dispenser above.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="flex items-center gap-2 mt-3 text-xs" data-pager="dispenserRows"></div>
    </div>

    {{-- Nozzles Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <h3 class="text-base font-extrabold text-navy-800">Nozzles</h3>
            <input type="search" data-live-search="nozzleRows" placeholder="Search nozzle..." class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-56">
        </div>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Nozzle</th>
                    <th class="pb-2.5 font-bold">Dispenser</th>
                    <th class="pb-2.5 font-bold">Tank / Product</th>
                    <th class="pb-2.5 font-bold">Current Reading</th>
                    <th class="pb-2.5 font-bold">Status</th>
                    @can('stock.manage')
                        <th class="pb-2.5 font-bold">Actions</th>
                    @endcan
                </tr>
            </thead>
            <tbody id="nozzleRows" class="divide-y divide-slate-100">
                @forelse ($nozzles as $n)
                    <tr data-search-row class="{{ $n->is_active ? '' : 'opacity-60' }}">
                        <td class="py-3 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-3">
                            <div class="font-bold text-navy-800">{{ $n->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $n->nozzle_number }} • {{ $n->station->code }} • {{ $n->readings_count }} reading(s)</div>
                        </td>
                        <td class="py-3 text-slate-600">{{ $n->dispenser->name }} ({{ $n->dispenser->code }})</td>
                        <td class="py-3 text-slate-600">{{ $n->tank?->name ?? 'No tank' }} / {{ $n->product->name }}</td>
                        <td class="py-3 font-semibold text-navy-800">{{ number_format($n->current_reading, 2) }}</td>
                        <td class="py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $n->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                {{ $n->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        @can('stock.manage')
                            <td class="py-3">
                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <details>
                                        <summary class="px-2.5 py-1 rounded-lg bg-navy-800 text-white font-bold cursor-pointer list-none">Edit</summary>
                                        <form method="POST" action="{{ route('nozzles.update', $n) }}" class="grid grid-cols-2 gap-1.5 mt-2 w-96 max-w-full">
                                            @csrf
                                            <select name="dispenser_id" required class="px-2 py-1 rounded-lg border border-slate-200" title="Dispenser">
                                                @foreach ($dispensers as $d)
                                                    <option value="{{ $d->id }}" @selected($d->id === $n->dispenser_id)>{{ $d->name }} ({{ $d->code }})</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="nozzle_number" value="{{ $n->nozzle_number }}" required class="px-2 py-1 rounded-lg border border-slate-200" title="Nozzle Number">
                                            <input type="text" name="name" value="{{ $n->name }}" required class="px-2 py-1 rounded-lg border border-slate-200 col-span-2" title="Nozzle Name">
                                            <select name="product_id" required class="px-2 py-1 rounded-lg border border-slate-200" title="Product">
                                                @foreach ($products as $p)
                                                    <option value="{{ $p->id }}" @selected($p->id === $n->product_id)>{{ $p->name }}</option>
                                                @endforeach
                                                @if (! $products->contains('id', $n->product_id))
                                                    <option value="{{ $n->product_id }}" selected>{{ $n->product->name }} (Inactive)</option>
                                                @endif
                                            </select>
                                            <select name="tank_id" class="px-2 py-1 rounded-lg border border-slate-200" title="Tank">
                                                <option value="">No Tank</option>
                                                @foreach ($tanks as $t)
                                                    <option value="{{ $t->id }}" @selected($t->id === $n->tank_id)>{{ $t->name }} ({{ $t->product->name }})</option>
                                                @endforeach
                                                @if ($n->tank_id && ! $tanks->contains('id', $n->tank_id))
                                                    <option value="{{ $n->tank_id }}" selected>{{ $n->tank?->name }} (Inactive)</option>
                                                @endif
                                            </select>
                                            <input type="number" step="0.01" min="0" name="current_reading" value="{{ $n->current_reading }}" class="px-2 py-1 rounded-lg border border-slate-200" title="Current / Opening Reading">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-500 text-white font-bold">Save Nozzle</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('nozzles.toggle', $n) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg font-bold {{ $n->is_active ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                            {{ $n->is_active ? 'Deactivate' : 'Reactivate' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('nozzles.destroy', $n) }}" onsubmit="return confirm('Delete {{ $n->name }}? This only works if it has no meter readings.')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-bold">Delete</button>
                                    </form>
                                </div>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-4 text-slate-500 text-xs">No nozzles yet. Add the first nozzle above.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="flex items-center gap-2 mt-3 text-xs" data-pager="nozzleRows"></div>
    </div>

    <script>
        // Live search + 5-per-page paging for both tables (no Filter/Apply buttons).
        document.querySelectorAll('[data-live-search]').forEach(function (input) {
            var bodyId = input.getAttribute('data-live-search');
            var body = document.getElementById(bodyId);
            var pager = document.querySelector('[data-pager="' + bodyId + '"]');
            var rows = Array.prototype.slice.call(body.querySelectorAll('[data-search-row]'));
            var page = 1, perPage = 5;

            function render() {
                var term = input.value.trim().toLowerCase();
                var visible = rows.filter(function (row) {
                    return !term || row.textContent.toLowerCase().indexOf(term) !== -1;
                });
                var pages = Math.max(1, Math.ceil(visible.length / perPage));
                if (page > pages) page = pages;
                rows.forEach(function (row) { row.style.display = 'none'; });
                visible.slice((page - 1) * perPage, page * perPage).forEach(function (row) { row.style.display = ''; });
                pager.innerHTML = '';
                if (pages > 1) {
                    for (var i = 1; i <= pages; i++) {
                        (function (n) {
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.textContent = n;
                            btn.className = 'px-2.5 py-1 rounded-lg font-bold ' + (n === page ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-600');
                            btn.addEventListener('click', function () { page = n; render(); });
                            pager.appendChild(btn);
                        })(i);
                    }
                }
            }

            input.addEventListener('input', function () { page = 1; render(); });
            render();
        });
    </script>
@endsection
