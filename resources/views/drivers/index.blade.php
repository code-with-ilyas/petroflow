@extends('layouts.dashboard')

@section('title', 'Drivers — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Drivers Management</h2>
            <p class="text-xs sm:text-sm text-slate-500">Save drivers once with phone, CNIC, license &amp; vehicle number for quick auto-fill on Driver Trips.</p>
        </div>
        @if (($simpleMode ?? 'index') === 'index')
            <div class="flex flex-wrap gap-2 self-start sm:self-auto">
                <a href="{{ route('drivers.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">+ Add Driver</a>
                <a href="{{ route('trips.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">
                    Go to Driver Trips →
                </a>
            </div>
        @else
            <a href="{{ route('drivers.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-bold shadow-sm self-start sm:self-auto">Back to Drivers</a>
        @endif
    </div>

    {{-- Register Driver --}}
    @if (($simpleMode ?? 'index') === 'create')
    @can('sales.create')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Register Driver</h3>
            <form method="POST" action="{{ route('drivers.store') }}" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs" data-pf-mode="create">
                @csrf
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Station</label>
                    <select name="station_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}" {{ ($activeStation && $activeStation->id === $st->id) ? 'selected' : '' }}>{{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Driver Name</label>
                    <input type="text" name="name" required placeholder="Full Name" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Phone Number</label>
                    <input type="text" name="phone" placeholder="0300-1234567" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">CNIC (Optional)</label>
                    <input type="text" name="cnic" placeholder="35202-1234567-1" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">License No (Optional)</label>
                    <input type="text" name="license_no" placeholder="LHR-99881" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Default Vehicle No</label>
                    <input type="text" name="vehicle_no" placeholder="e.g. TLP-452" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Default Route From</label>
                    <input type="text" name="default_route_from" placeholder="e.g. Lahore Pump" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Default Route To</label>
                    <input type="text" name="default_route_to" placeholder="e.g. Multan Depot" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Default Bhatta / Allowance (Rs.)</label>
                    <input type="number" step="0.01" min="0" name="default_allowance" value="0" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="sm:col-span-2 lg:col-span-3 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Save Driver</button>
            </form>
        </div>
    @endcan
    @endif

    {{-- Drivers Table --}}
    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Saved Drivers', 'subtitle' => 'Phone, CNIC, license aur vehicle', 'chips' => [['all', 'All'], ['active', 'Active'], ['inactive', 'Inactive']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($drivers as $d)
                @php
                    $pfSubtitle = collect([
                        $d->phone ?? '—',
                        $d->cnic ?? '—',
                        $d->license_no ? 'Lic: ' . $d->license_no : null,
                        $d->vehicle_no ?? '—',
                        ($d->default_route_from || $d->default_route_to) ? ($d->default_route_from ?: '—') . ' → ' . ($d->default_route_to ?: '—') : '—',
                        $d->default_allowance > 0 ? 'Bhatta: Rs. ' . number_format($d->default_allowance, 2) : null,
                        $d->station->name,
                    ])->filter()->implode(' • ');
                @endphp
                <x-mobile-card :title="$d->name" :subtitle="$pfSubtitle" :amount="$d->trips_count . ' Trips'" :pill="$d->is_active ? 'Active' : 'Inactive'" :pill-type="$d->is_active ? 'green' : 'red'" :status="$d->is_active ? 'active' : 'inactive'" :today="false">
                    <a href="{{ route('drivers.edit', $d) }}" class="pf-act pf-act-blue">Edit</a>
                    <form class="pf-act-form" method="POST" action="{{ route('drivers.toggle', $d) }}">
                        @csrf
                        <button type="submit" class="pf-act {{ $d->is_active ? 'pf-act-orange' : 'pf-act-green' }}">{{ $d->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                </x-mobile-card>
            @empty
                <div class="pf-empty">No drivers saved yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $drivers->links() }}</div>
    </section>
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Saved Drivers Directory</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Driver</th>
                    <th class="pb-2.5 font-bold">CNIC / License</th>
                    <th class="pb-2.5 font-bold">Default Vehicle</th>
                    <th class="pb-2.5 font-bold">Default Route</th>
                    <th class="pb-2.5 font-bold">Station</th>
                    <th class="pb-2.5 font-bold">Trips</th>
                    <th class="pb-2.5 font-bold">Status</th>
                    <th class="pb-2.5 font-bold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($drivers as $d)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $drivers->firstItem() + $loop->index }}</td>
                        <td class="py-2.5">
                            <div class="font-bold text-navy-800">{{ $d->name }}</div>
                            <div class="text-xs text-slate-500">{{ $d->phone ?? '—' }}</div>
                        </td>
                        <td class="py-2.5 text-xs text-slate-600">
                            {{ $d->cnic ?? '—' }}
                            @if ($d->license_no)
                                <span class="block text-[11px] text-slate-400">Lic: {{ $d->license_no }}</span>
                            @endif
                        </td>
                        <td class="py-2.5 font-semibold text-navy-800">{{ $d->vehicle_no ?? '—' }}</td>
                        <td class="py-2.5 text-xs text-slate-600">
                            @if ($d->default_route_from || $d->default_route_to)
                                {{ $d->default_route_from ?: '—' }} → {{ $d->default_route_to ?: '—' }}
                                @if ($d->default_allowance > 0)
                                    <span class="block text-[10px] text-emerald-600 font-semibold">Bhatta: Rs. {{ number_format($d->default_allowance, 2) }}</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="py-2.5 text-slate-600">{{ $d->station->name }}</td>
                        <td class="py-2.5 font-bold text-emerald-600">{{ $d->trips_count }}</td>
                        <td class="py-2.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $d->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ $d->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="py-2.5 text-right">
                            <div class="action-row">
                                <a href="{{ route('drivers.edit', $d) }}" class="btn-action btn-edit">Edit</a>
                                <form method="POST" action="{{ route('drivers.toggle', $d) }}">
                                    @csrf
                                    <button type="submit" class="btn-action {{ $d->is_active ? 'btn-deactivate' : 'btn-activate' }}">{{ $d->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-4 text-slate-500 text-xs">No drivers saved yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $drivers->links() }}</div>
    </div>
    @endif
@endsection
