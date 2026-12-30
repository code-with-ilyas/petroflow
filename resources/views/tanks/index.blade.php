@extends('layouts.dashboard')

@section('title', 'Fuel Tanks & Dip Readings — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Fuel Tanks &amp; Physical Dip Stock</h2>
            <p class="text-xs sm:text-sm text-slate-500">Monitor tank capacities, minimum stock alerts, dip readings, and stock reconciliation.</p>
        </div>
        @if ($simpleMode !== 'index')
            <a href="{{ route('tanks.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-navy-800 text-xs font-bold hover:bg-slate-50">Back to Tanks</a>
        @endif
    </div>

    @if ($simpleMode === 'create')
        {{-- Add Fuel Tank --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Fuel Tank</h3>
            <form method="POST" action="{{ route('tanks.store') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <div class="grid sm:grid-cols-2 gap-3">
                    <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                    <select name="product_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->station->code }})</option>
                        @endforeach
                    </select>
                </div>
                <input type="text" name="name" required placeholder="Tank Name (e.g. Tank 3 Petrol)" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                <div class="grid sm:grid-cols-3 gap-2">
                    <input type="number" step="0.01" name="capacity" required placeholder="Capacity (L)" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="current_stock" required placeholder="Opening (L)" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="minimum_stock_alert" required placeholder="Min Alert" class="px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Add Fuel Tank</button>
            </form>
        </div>
        @endcan
    @endif

    @if ($simpleMode === 'dip')
        {{-- Record Dip Reading --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Record Physical Dip Reading</h3>
            <form method="POST" action="{{ route('tanks.dip') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <select name="tank_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($allTanks->where('is_active', true) as $tank)
                        <option value="{{ $tank->id }}">{{ $tank->name }} ({{ $tank->station->code }} — Book: {{ $tank->current_stock }} L)</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" step="0.01" name="dip_mm" placeholder="Dip (mm)" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="measured_stock" required placeholder="Measured Stock (L)" class="px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <input type="text" name="notes" placeholder="Notes / Reason for variance" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                    <input type="checkbox" name="reconcile_stock" value="1" class="rounded border-slate-300 text-emerald-500">
                    Reconcile tank book stock to measured stock
                </label>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold">Save Dip Reading</button>
            </form>
        </div>
        @endcan
    @endif

    @if ($simpleMode === 'edit' && $editRecord)
        {{-- Edit Fuel Tank --}}
        @can('stock.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Edit Tank — {{ $editRecord->name }}</h3>
            <form method="POST" action="{{ route('tanks.update', $editRecord) }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="edit">
                @csrf
                <input type="text" name="name" value="{{ $editRecord->name }}" required placeholder="Tank Name" class="w-full px-3 py-2 rounded-xl border border-slate-300" title="Tank Name">
                <div class="grid sm:grid-cols-2 gap-3">
                    <input type="number" step="0.01" min="1" name="capacity" value="{{ $editRecord->capacity }}" required class="px-3 py-2 rounded-xl border border-slate-300" title="Capacity (L)" placeholder="Capacity (L)">
                    <input type="number" step="0.01" min="0" name="minimum_stock_alert" value="{{ $editRecord->minimum_stock_alert }}" required class="px-3 py-2 rounded-xl border border-slate-300" title="Minimum Stock Alert" placeholder="Min Alert">
                </div>
                <p class="text-[11px] text-slate-500">Capacity cannot be less than current stock ({{ number_format($editRecord->current_stock, 2) }} L).</p>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Save Tank</button>
            </form>
        </div>
        @endcan
    @endif

    @if ($simpleMode === 'index')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-extrabold text-navy-800">Station Tanks</h3>
            <div class="flex flex-wrap items-center gap-2">
                <input type="search" id="tankSearch" placeholder="Search tank..." class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-56 bg-white">
                @can('stock.manage')
                    <a href="{{ route('tanks.dip.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold">Record Dip Reading</a>
                    <a href="{{ route('tanks.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">+ Add Fuel Tank</a>
                @endcan
            </div>
        </div>

        {{-- Mobile: Design 1 Stock cards picture same-to-same --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Stock', 'subtitle' => 'Tank aur product stock', 'chips' => [['all', 'All'], ['ok', 'OK'], ['low', 'LOW'], ['inactive', 'Inactive']]])
            <div class="pf-cards" data-pf-cards>
                @forelse ($tanks as $tank)
                    <x-mobile-card :title="$tank->name" :subtitle="number_format($tank->current_stock) . ' litre baaki • ' . $tank->product->name . ' • ' . $tank->station->name" :amount="$tank->fillPercentage() . '%'" :pill="! $tank->is_active ? 'Inactive' : ($tank->isLowStock() ? 'LOW' : 'OK')" :pill-type="! $tank->is_active ? 'grey' : ($tank->isLowStock() ? 'red' : 'green')" :status="! $tank->is_active ? 'inactive' : ($tank->isLowStock() ? 'low' : 'ok')">
                        <a class="pf-act pf-act-green" href="{{ route('stock-ledger.index') }}">View</a>
                        @can('stock.manage')
                            <a class="pf-act pf-act-blue" href="{{ route('tanks.dip.create') }}">Add Stock</a>
                            <a class="pf-act pf-act-orange" href="{{ route('tanks.edit', $tank) }}">Edit Tank</a>
                            <form class="pf-act-form" method="POST" action="{{ route('tanks.toggle', $tank) }}">
                                @csrf
                                <button type="submit" class="pf-act pf-act-red">{{ $tank->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                            </form>
                        @endcan
                        <a class="pf-act pf-act-orange" href="{{ route('reports.stock') }}">Report</a>
                    </x-mobile-card>
                @empty
                    <div class="pf-empty">No tanks yet.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $tanks->links() }}</div>
        </section>

        {{-- Tank Visual Cards --}}
        <div id="tankCards" class="pf-desktop-only grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($tanks as $tank)
                @php $pct = $tank->fillPercentage(); @endphp
                <div data-search-card class="bg-white rounded-2xl border {{ $tank->isLowStock() ? 'border-red-300' : 'border-slate-200/80' }} card-shadow p-5 space-y-3 {{ $tank->is_active ? '' : 'opacity-60' }}">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="font-extrabold text-navy-800">{{ $tank->name }}</div>
                            <div class="text-xs text-slate-500">{{ $tank->station->name }} • {{ $tank->product->name }}</div>
                        </div>
                        <span class="flex items-center gap-1.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $tank->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                {{ $tank->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $tank->isLowStock() ? 'bg-red-100 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $pct }}%
                            </span>
                        </span>
                    </div>
                    <div class="h-3 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full {{ $tank->isLowStock() ? 'bg-red-500' : 'bg-emerald-500' }}" style="width: {{ $pct }}%"></div>
                    </div>
                    <div class="flex justify-between text-xs text-slate-600 font-semibold">
                        <span>Stock: {{ number_format($tank->current_stock, 2) }} L</span>
                        <span>Capacity: {{ number_format($tank->capacity, 2) }} L</span>
                    </div>
                    @can('stock.manage')
                        <div class="action-row pt-1">
                            <a href="{{ route('tanks.edit', $tank) }}" class="btn-action btn-edit">Edit Tank</a>
                            <form method="POST" action="{{ route('tanks.toggle', $tank) }}">
                                @csrf
                                <button type="submit" class="btn-action {{ $tank->is_active ? 'btn-deactivate' : 'btn-reactivate' }}">
                                    {{ $tank->is_active ? 'Deactivate' : 'Reactivate' }}
                                </button>
                            </form>
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
        <div class="mt-1">{{ $tanks->links() }}</div>

        {{-- Dip History --}}
        @if ($dipReadings->isNotEmpty())
            <section class="pf-mobile" data-pf-list>
                <div class="pf-section-label">Dip Readings</div>
                @include('partials.mobile-list-head', ['title' => '', 'subtitle' => '', 'chips' => [['all', 'All'], ['low', 'Variance']]])
                <div class="pf-cards" data-pf-cards>
                    @foreach ($dipReadings as $dip)
                        <x-mobile-card :title="$dip->tank->name" :subtitle="'Book ' . number_format($dip->book_stock, 2) . ' L • Measured ' . number_format($dip->measured_stock, 2) . ' L • ' . $dip->reading_at->format('d M Y')" :amount="($dip->variance >= 0 ? '+' : '') . number_format($dip->variance, 2) . ' L'" :pill="$dip->variance < 0 ? 'LOW' : 'OK'" :pill-type="$dip->variance < 0 ? 'red' : 'green'" :status="$dip->variance < 0 ? 'low' : 'ok'" :today="$dip->reading_at->isToday()" />
                    @endforeach
                </div>
            </section>
            <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
                <h3 class="text-base font-extrabold text-navy-800 mb-3">Recent Dip Readings &amp; Variances</h3>
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="pb-2 font-bold w-10">S.No</th>
                            <th class="pb-2 font-bold">Tank</th>
                            <th class="pb-2 font-bold">Book Stock</th>
                            <th class="pb-2 font-bold">Measured</th>
                            <th class="pb-2 font-bold">Variance</th>
                            <th class="pb-2 font-bold">Recorded At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dipReadings as $dip)
                            <tr>
                                <td class="py-2 text-slate-400 font-semibold">{{ $dipReadings->firstItem() + $loop->index }}</td>
                                <td class="py-2 font-bold text-navy-800">{{ $dip->tank->name }}</td>
                                <td class="py-2">{{ number_format($dip->book_stock, 2) }} L</td>
                                <td class="py-2">{{ number_format($dip->measured_stock, 2) }} L</td>
                                <td class="py-2 font-bold {{ $dip->variance < 0 ? 'text-red-600' : 'text-emerald-600' }}">
                                    {{ $dip->variance >= 0 ? '+' : '' }}{{ number_format($dip->variance, 2) }} L
                                </td>
                                <td class="py-2 text-slate-500">{{ $dip->reading_at->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            <div class="mt-4">{{ $dipReadings->links() }}</div>
            </div>
        @endif
        <script>
            document.getElementById('tankSearch').addEventListener('input', function () {
                var term = this.value.trim().toLowerCase();
                document.querySelectorAll('#tankCards [data-search-card]').forEach(function (card) {
                    card.style.display = !term || card.textContent.toLowerCase().indexOf(term) !== -1 ? '' : 'none';
                });
            });
        </script>
    @endif
@endsection
