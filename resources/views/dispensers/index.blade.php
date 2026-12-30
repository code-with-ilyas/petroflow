@extends('layouts.dashboard')

@section('title', 'Dispensers & Nozzles — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Dispensers &amp; Nozzles</h2>
            <p class="text-xs sm:text-sm text-slate-500">Add and manage dispenser units and their nozzles. Each nozzle links to a tank and product, so meter readings deduct the right stock. Deactivated dispensers/nozzles disappear from the meter dropdown — history stays safe.</p>
        </div>
        @if ($simpleMode !== 'index')
            <a href="{{ route('dispensers.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-navy-800 text-xs font-bold hover:bg-slate-50">Back to Dispensers</a>
        @endif
    </div>

    @if ($simpleMode === 'create')
        {{-- Add Dispenser --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Dispenser</h3>
            <form method="POST" action="{{ route('dispensers.store') }}" class="pf-entry-form grid sm:grid-cols-2 gap-3 text-xs" data-pf-mode="create">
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
        @endcan
    @endif

    @if ($simpleMode === 'nozzle-create')
        {{-- Add Nozzle --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Nozzle</h3>
            @if ($dispensers->isNotEmpty() && $products->isNotEmpty())
                <form method="POST" action="{{ route('nozzles.store') }}" class="pf-entry-form grid sm:grid-cols-2 gap-3 text-xs" data-pf-mode="create">
                    @csrf
                    <select name="dispenser_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($allDispensers as $d)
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
        @endcan
    @endif

    @if ($simpleMode === 'edit-dispenser' && $editRecord)
        {{-- Edit Dispenser --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Edit Dispenser — {{ $editRecord->name }}</h3>
            <form method="POST" action="{{ route('dispensers.update', $editRecord) }}" class="pf-entry-form grid sm:grid-cols-2 gap-3 text-xs" data-pf-mode="edit">
                @csrf
                <input type="text" name="name" value="{{ $editRecord->name }}" required placeholder="Dispenser Name" class="px-3 py-2 rounded-xl border border-slate-300" title="Dispenser Name">
                <input type="text" name="code" value="{{ $editRecord->code }}" required placeholder="Code" class="px-3 py-2 rounded-xl border border-slate-300" title="Code">
                <button type="submit" class="sm:col-span-2 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Save Dispenser</button>
            </form>
        </div>
        @endcan
    @endif

    @if ($simpleMode === 'edit-nozzle' && $editRecord)
        {{-- Edit Nozzle --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Edit Nozzle — {{ $editRecord->name }}</h3>
            <form method="POST" action="{{ route('nozzles.update', $editRecord) }}" class="pf-entry-form grid sm:grid-cols-2 gap-3 text-xs" data-pf-mode="edit">
                @csrf
                <select name="dispenser_id" required class="px-3 py-2 rounded-xl border border-slate-300" title="Dispenser">
                    @foreach ($allDispensers as $d)
                        <option value="{{ $d->id }}" @selected($d->id === $editRecord->dispenser_id)>{{ $d->station->code }} • {{ $d->name }} ({{ $d->code }}){{ $d->is_active ? '' : ' — Inactive' }}</option>
                    @endforeach
                </select>
                <input type="text" name="nozzle_number" value="{{ $editRecord->nozzle_number }}" required placeholder="Nozzle Number" class="px-3 py-2 rounded-xl border border-slate-300" title="Nozzle Number">
                <input type="text" name="name" value="{{ $editRecord->name }}" required placeholder="Nozzle Name" class="px-3 py-2 rounded-xl border border-slate-300 sm:col-span-2" title="Nozzle Name">
                <select name="product_id" required class="px-3 py-2 rounded-xl border border-slate-300" title="Product">
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}" @selected($p->id === $editRecord->product_id)>{{ $p->station->code }} • {{ $p->name }}</option>
                    @endforeach
                    @if (! $products->contains('id', $editRecord->product_id))
                        <option value="{{ $editRecord->product_id }}" selected>{{ $editRecord->product->name }} (Inactive)</option>
                    @endif
                </select>
                <select name="tank_id" class="px-3 py-2 rounded-xl border border-slate-300" title="Tank">
                    <option value="">No Tank</option>
                    @foreach ($tanks as $t)
                        <option value="{{ $t->id }}" @selected($t->id === $editRecord->tank_id)>{{ $t->station->code }} • {{ $t->name }} ({{ $t->product->name }})</option>
                    @endforeach
                    @if ($editRecord->tank_id && ! $tanks->contains('id', $editRecord->tank_id))
                        <option value="{{ $editRecord->tank_id }}" selected>{{ $editRecord->tank?->name }} (Inactive)</option>
                    @endif
                </select>
                <input type="number" step="0.01" min="0" name="current_reading" value="{{ $editRecord->current_reading }}" placeholder="Current / Opening Reading" class="px-3 py-2 rounded-xl border border-slate-300" title="Current / Opening Reading">
                <button type="submit" class="py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Save Nozzle</button>
            </form>
        </div>
        @endcan
    @endif

    @if ($simpleMode === 'index')
        {{-- Dispensers Table --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Dispensers', 'subtitle' => 'Dispenser units aur unke nozzles', 'chips' => [['all', 'All'], ['active', 'Active'], ['inactive', 'Inactive']]])
            @can('stock.manage')
                <a href="{{ route('dispensers.create') }}" class="pf-act pf-act-green">+ Add Dispenser</a>
            @endcan
            <div class="pf-cards" data-pf-cards>
                @forelse ($dispensers as $d)
                    <x-mobile-card :title="$d->name" :subtitle="$d->code . ' • ' . $d->station->name" :amount="$d->nozzles_count . ' Nozzle(s)'" :pill="$d->is_active ? 'Active' : 'Inactive'" :pill-type="$d->is_active ? 'green' : 'red'" :status="$d->is_active ? 'active' : 'inactive'" :today="false">
                        @can('stock.manage')
                            <a href="{{ route('dispensers.edit', $d) }}" class="pf-act pf-act-blue">Edit</a>
                            <form class="pf-act-form" method="POST" action="{{ route('dispensers.toggle', $d) }}">
                                @csrf
                                <button type="submit" class="pf-act {{ $d->is_active ? 'pf-act-orange' : 'pf-act-green' }}">{{ $d->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                            </form>
                            <form class="pf-act-form" method="POST" action="{{ route('dispensers.destroy', $d) }}" onsubmit="return confirm('Delete {{ $d->name }}? This only works if it has no meter readings.')">
                                @csrf
                                <button type="submit" class="pf-act pf-act-red">Delete</button>
                            </form>
                        @endcan
                    </x-mobile-card>
                @empty
                    <div class="pf-empty">No dispensers yet. Add the first dispenser with the Add Dispenser button.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $dispensers->links() }}</div>
        </section>
        <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <h3 class="text-base font-extrabold text-navy-800">Dispensers</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" data-live-search="dispenserRows" placeholder="Search dispenser..." class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-56">
                    @can('stock.manage')
                        <a href="{{ route('dispensers.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">+ Add Dispenser</a>
                    @endcan
                </div>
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
                            <td class="py-3 text-slate-400 font-semibold">{{ $dispensers->firstItem() + $loop->index }}</td>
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
                                    <div class="action-row">
                                        <a href="{{ route('dispensers.edit', $d) }}" class="btn-action btn-edit">Edit</a>
                                        <form method="POST" action="{{ route('dispensers.toggle', $d) }}">
                                            @csrf
                                            <button type="submit" class="btn-action {{ $d->is_active ? 'btn-deactivate' : 'btn-reactivate' }}">
                                                {{ $d->is_active ? 'Deactivate' : 'Reactivate' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('dispensers.destroy', $d) }}" onsubmit="return confirm('Delete {{ $d->name }}? This only works if it has no meter readings.')">
                                            @csrf
                                            <button type="submit" class="btn-action btn-delete">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No dispensers yet. Add the first dispenser with the Add Dispenser button.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $dispensers->links() }}</div>
        </div>

        {{-- Nozzles Table --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Nozzles', 'subtitle' => 'Tank aur product se linked nozzles', 'chips' => [['all', 'All'], ['active', 'Active'], ['inactive', 'Inactive']]])
            @can('stock.manage')
                <a href="{{ route('nozzles.create') }}" class="pf-act pf-act-green">+ Add Nozzle</a>
            @endcan
            <div class="pf-cards" data-pf-cards>
                @forelse ($nozzles as $n)
                    <x-mobile-card :title="$n->name" :subtitle="$n->nozzle_number . ' • ' . $n->station->code . ' • ' . $n->readings_count . ' reading(s) • ' . $n->dispenser->name . ' (' . $n->dispenser->code . ') • ' . ($n->tank?->name ?? 'No tank') . ' / ' . $n->product->name" :amount="number_format($n->current_reading, 2)" :pill="$n->is_active ? 'Active' : 'Inactive'" :pill-type="$n->is_active ? 'green' : 'red'" :status="$n->is_active ? 'active' : 'inactive'" :today="false">
                        @can('stock.manage')
                            <a href="{{ route('nozzles.edit', $n) }}" class="pf-act pf-act-blue">Edit</a>
                            <form class="pf-act-form" method="POST" action="{{ route('nozzles.toggle', $n) }}">
                                @csrf
                                <button type="submit" class="pf-act {{ $n->is_active ? 'pf-act-orange' : 'pf-act-green' }}">{{ $n->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                            </form>
                            <form class="pf-act-form" method="POST" action="{{ route('nozzles.destroy', $n) }}" onsubmit="return confirm('Delete {{ $n->name }}? This only works if it has no meter readings.')">
                                @csrf
                                <button type="submit" class="pf-act pf-act-red">Delete</button>
                            </form>
                        @endcan
                    </x-mobile-card>
                @empty
                    <div class="pf-empty">No nozzles yet. Add the first nozzle with the Add Nozzle button.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $nozzles->links() }}</div>
        </section>
        <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <h3 class="text-base font-extrabold text-navy-800">Nozzles</h3>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" data-live-search="nozzleRows" placeholder="Search nozzle..." class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-56">
                    @can('stock.manage')
                        <a href="{{ route('nozzles.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold">+ Add Nozzle</a>
                    @endcan
                </div>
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
                            <td class="py-3 text-slate-400 font-semibold">{{ $nozzles->firstItem() + $loop->index }}</td>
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
                                    <div class="action-row">
                                        <a href="{{ route('nozzles.edit', $n) }}" class="btn-action btn-edit">Edit</a>
                                        <form method="POST" action="{{ route('nozzles.toggle', $n) }}">
                                            @csrf
                                            <button type="submit" class="btn-action {{ $n->is_active ? 'btn-deactivate' : 'btn-reactivate' }}">
                                                {{ $n->is_active ? 'Deactivate' : 'Reactivate' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('nozzles.destroy', $n) }}" onsubmit="return confirm('Delete {{ $n->name }}? This only works if it has no meter readings.')">
                                            @csrf
                                            <button type="submit" class="btn-action btn-delete">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-4 text-slate-500 text-xs">No nozzles yet. Add the first nozzle with the Add Nozzle button.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $nozzles->links() }}</div>
        </div>

        <script>
            // Live search within the current page (server pagination, 5 per page).
            document.querySelectorAll('[data-live-search]').forEach(function (input) {
                var body = document.getElementById(input.getAttribute('data-live-search'));
                input.addEventListener('input', function () {
                    var term = input.value.trim().toLowerCase();
                    body.querySelectorAll('[data-search-row]').forEach(function (row) {
                        row.style.display = !term || row.textContent.toLowerCase().indexOf(term) !== -1 ? '' : 'none';
                    });
                });
            });
        </script>
    @endif
@endsection
