@extends('layouts.dashboard')

@section('title', 'Super Admin Dashboard — PSO ERP')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Super Admin Dashboard</h2>
            <p class="text-xs sm:text-sm text-slate-500">Manage SaaS clients, station limits, and subscriptions across all tenants.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.backup') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm transition-colors">
                <x-icon name="download" class="w-3.5 h-3.5" />
                Download Backup
            </a>
            <a href="{{ route('admin.tenants.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm transition-colors">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                Add / Manage Clients
            </a>
        </div>
    </div>

    @if ($expiringSubscriptions->isNotEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900 space-y-1.5">
            <div class="font-extrabold uppercase tracking-wide text-amber-800">Expiring &amp; Grace Period Subscriptions</div>
            @foreach ($expiringSubscriptions as $sub)
                <div class="flex items-center justify-between">
                    <span><strong>{{ $sub->tenant->name }}</strong> — {{ $sub->plan_name }} ({{ strtoupper($sub->status) }})</span>
                    <span>Expires: {{ $sub->expires_at?->format('d M Y') ?? 'N/A' }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Super Admin KPI Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl p-5 bg-gradient-to-br from-[#0d47a1] to-[#1565c0] text-white shadow-lg">
            <div class="text-xs text-blue-100 font-semibold">Total Clients</div>
            <div class="text-2xl font-extrabold mt-1">{{ $stats['total_clients'] }}</div>
            <div class="text-xs text-emerald-300 mt-1 font-semibold">{{ $stats['active_clients'] }} Active / {{ $stats['suspended_clients'] }} Suspended</div>
        </div>
        <div class="rounded-2xl p-5 bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg">
            <div class="text-xs text-emerald-50 font-semibold">Total Stations</div>
            <div class="text-2xl font-extrabold mt-1">{{ $stats['total_stations'] }}</div>
            <div class="text-xs text-white/90 mt-1 font-semibold">{{ $stats['total_users'] }} Tenant Users</div>
        </div>
        <div class="rounded-2xl p-5 bg-white border border-slate-200/80 card-shadow">
            <div class="text-xs text-slate-500 font-semibold">Single vs Multi-Pump</div>
            <div class="text-2xl font-extrabold text-navy-800 mt-1">{{ $stats['single_pump_clients'] }} / {{ $stats['multi_pump_clients'] }}</div>
            <div class="text-xs text-slate-400 mt-1 font-semibold">Single / Multiple</div>
        </div>
        <div class="rounded-2xl p-5 bg-white border border-slate-200/80 card-shadow">
            <div class="text-xs text-slate-500 font-semibold">Subscription Value</div>
            <div class="text-2xl font-extrabold text-navy-800 mt-1">Rs. {{ number_format($stats['total_revenue']) }}</div>
            <div class="text-xs text-emerald-600 mt-1 font-semibold">Lifetime &amp; Active Plans</div>
        </div>
    </div>

    {{-- Registered Tenants Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-extrabold text-navy-800">Recent Registered Clients</h3>
            <a href="{{ route('admin.tenants.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">View All →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 text-xs">
                        <th class="pb-2.5 font-bold w-10">S.No</th>
                        <th class="pb-2.5 font-bold">Company / Tenant</th>
                        <th class="pb-2.5 font-bold">Mode</th>
                        <th class="pb-2.5 font-bold">Stations</th>
                        <th class="pb-2.5 font-bold">Subscription</th>
                        <th class="pb-2.5 font-bold">Status</th>
                        <th class="pb-2.5 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($tenants as $t)
                        <tr>
                            <td class="py-3 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                            <td class="py-3">
                                <div class="font-bold text-navy-800">{{ $t->name }}</div>
                                <div class="text-xs text-slate-500">{{ $t->owner_name }} • {{ $t->email }}</div>
                            </td>
                            <td class="py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $t->isSinglePump() ? 'bg-slate-100 text-navy-800' : 'bg-blue-50 text-blue-700' }}">
                                    {{ ucfirst($t->pump_mode) }} Pump
                                </span>
                            </td>
                            <td class="py-3 font-semibold text-navy-800">
                                {{ $t->stations->count() }} / {{ $t->station_limit ?? 'Unlimited' }}
                            </td>
                            <td class="py-3 text-xs text-slate-600">
                                {{ $t->latestSubscription?->plan_name ?? 'None' }}
                                <span class="block text-[10px] text-emerald-600 font-semibold">{{ strtoupper($t->latestSubscription?->billing_type ?? '') }}</span>
                            </td>
                            <td class="py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $t->isActive() ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ ucfirst($t->status) }}
                                </span>
                            </td>
                            <td class="py-3 text-right">
                                <form method="POST" action="{{ route('admin.tenants.toggle', $t) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-lg text-xs font-bold {{ $t->isActive() ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        {{ $t->isActive() ? 'Suspend' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
