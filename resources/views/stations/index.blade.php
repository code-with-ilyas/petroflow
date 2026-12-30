@extends('layouts.dashboard')

@section('title', 'Branches & Stations — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Branches &amp; Stations</h2>
            <p class="text-xs sm:text-sm text-slate-500">
                Stations used: <strong>{{ $stations->count() }}</strong> / <strong>{{ $tenant->station_limit ?? 'Unlimited' }}</strong>
            </p>
        </div>
    </div>

    @if ($tenant->canAddStation())
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Add New Station</h3>
            <form method="POST" action="{{ route('stations.store') }}" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs" data-pf-mode="create">
                @csrf
                <input type="text" name="name" required placeholder="Station Name (e.g. City Branch)" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="text" name="code" required placeholder="Code (e.g. PHN-03)" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="text" name="city" placeholder="City" class="px-3 py-2 rounded-xl border border-slate-300">
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">
                    + Add Station
                </button>
            </form>
        </div>
    @else
        <div class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
            You have reached your assigned station limit ({{ $tenant->station_limit }}). Contact Super Admin to increase your limit.
        </div>
    @endif

    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Branches & Stations', 'subtitle' => 'Station code aur city', 'chips' => [['all', 'All'], ['active', 'Active'], ['inactive', 'Inactive']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($stations as $st)
                <x-mobile-card :title="$st->name" :subtitle="$st->city ?? '—'" :amount="$st->code" :pill="$st->is_active ? 'Active' : 'Inactive'" :pill-type="$st->is_active ? 'green' : 'red'" :status="$st->is_active ? 'active' : 'inactive'" :today="false">
                    <form class="pf-act-form" method="POST" action="{{ route('stations.toggle', $st) }}">
                        @csrf
                        <button type="submit" class="pf-act {{ $st->is_active ? 'pf-act-orange' : 'pf-act-green' }}">{{ $st->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                </x-mobile-card>
            @empty
                <div class="pf-empty">No stations yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $stations->links() }}</div>
    </section>
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Station Name</th>
                    <th class="pb-2.5 font-bold">Code</th>
                    <th class="pb-2.5 font-bold">City</th>
                    <th class="pb-2.5 font-bold">Status</th>
                    <th class="pb-2.5 font-bold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($stations as $st)
                    <tr>
                        <td class="py-3 text-slate-400 font-semibold">{{ $stations->firstItem() + $loop->index }}</td>
                        <td class="py-3 font-bold text-navy-800">{{ $st->name }}</td>
                        <td class="py-3 text-slate-500">{{ $st->code }}</td>
                        <td class="py-3 text-slate-600">{{ $st->city ?? '—' }}</td>
                        <td class="py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $st->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ $st->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <form method="POST" action="{{ route('stations.toggle', $st) }}">
                                @csrf
                                <button type="submit" class="btn-action {{ $st->is_active ? 'btn-deactivate' : 'btn-activate' }}">{{ $st->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $stations->links() }}</div>
    </div>
@endsection
