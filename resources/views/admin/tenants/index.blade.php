@extends('layouts.dashboard')

@section('title', 'Clients & Subscriptions — Super Admin')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Clients &amp; Subscriptions</h2>
            <p class="text-xs sm:text-sm text-slate-500">Create Single Pump or Multiple Pump clients, set station limits, and manage subscriptions.</p>
        </div>
        @if (($simpleMode ?? 'index') !== 'index')
            <a href="{{ route('admin.tenants.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 self-start sm:self-auto">Back</a>
        @else
            <a href="{{ route('admin.tenants.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold self-start sm:self-auto">+ Create New Client</a>
        @endif
    </div>

    @if (($simpleMode ?? 'index') === 'create')

    {{-- Create New Client Form --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 sm:p-6">
        <h3 class="text-base font-extrabold text-navy-800 mb-4">Create New Client Tenant</h3>
        <form method="POST" action="{{ route('admin.tenants.store') }}" enctype="multipart/form-data" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-4 gap-3.5 text-xs" data-pf-mode="create">
            @csrf
            <div>
                <label class="block font-bold text-navy-800 mb-1">Company Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="XYZ Petroleum" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Owner Name</label>
                <input type="text" name="owner_name" value="{{ old('owner_name') }}" required placeholder="Ahmed Khan" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Owner Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="owner@xyz.com" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Password</label>
                <input type="password" name="password" required placeholder="Min 8 chars" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Pump Mode</label>
                <select name="pump_mode" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    <option value="single">Single Pump (1 Station)</option>
                    <option value="multiple">Multiple Pumps</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Station Limit (blank = Unlimited)</label>
                <input type="number" name="station_limit" min="1" placeholder="e.g. 3" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Initial Station Name</label>
                <input type="text" name="station_name" value="{{ old('station_name') }}" required placeholder="Main Station" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Station Code</label>
                <input type="text" name="station_code" value="{{ old('station_code') }}" required placeholder="XYZ-01" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Subscription Type</label>
                <select name="billing_type" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    <option value="lifetime">Lifetime Subscription</option>
                    <option value="expiring">Expiring (Annual + 7-Day Grace)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Plan Amount (Rs.)</label>
                <input type="number" name="plan_amount" value="150000" min="0" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>
            <div class="flex items-center gap-4 pt-4">
                <label class="inline-flex items-center gap-1.5 font-bold text-navy-800">
                    <input type="checkbox" name="has_petrol" value="1" checked class="rounded border-slate-300 text-emerald-500"> Petrol
                </label>
                <label class="inline-flex items-center gap-1.5 font-bold text-navy-800">
                    <input type="checkbox" name="has_diesel" value="1" class="rounded border-slate-300 text-emerald-500"> Diesel
                </label>
                <label class="inline-flex items-center gap-1.5 font-bold text-navy-800">
                    <input type="checkbox" name="has_hobc" value="1" class="rounded border-slate-300 text-emerald-500"> HOBC</label>
                <label class="inline-flex items-center gap-1.5 font-bold text-navy-800">
                    <input type="checkbox" name="has_cng" value="1" class="rounded border-slate-300 text-emerald-500"> CNG
                </label>
                <label class="inline-flex items-center gap-1.5 font-bold text-navy-800">
                    <input type="checkbox" name="has_lubricants" value="1" checked class="rounded border-slate-300 text-emerald-500"> Lubricants
                </label>
            </div>
            <div>
                <label class="block font-bold text-navy-800 mb-1">Owner Photo (Optional)</label>
                <input type="file" name="profile_photo" accept="image/*" class="w-full text-xs text-slate-600">
            </div>
            <div class="flex items-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs shadow-sm">
                    Create Client &amp; Station
                </button>
            </div>
        </form>
    </div>
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    {{-- Client List --}}
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Clients', 'subtitle' => 'Clients, station limits and subscriptions', 'chips' => [['all', 'All'], ['active', 'Active'], ['suspended', 'Suspended']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($tenants as $t)
                <x-mobile-card :title="$t->name" :subtitle="$t->owner_name . ' • ' . $t->email . ' • ' . ($t->latestSubscription?->plan_name ?? 'No Subscription')" :amount="$t->stations->count() . ' Stations'" :pill="ucfirst($t->status)" :pill-type="$t->isActive() ? 'green' : 'red'" :status="$t->isActive() ? 'active' : 'suspended'" :today="false">
                    <form method="POST" action="{{ route('admin.tenants.limit', $t) }}" class="pf-card-form">
                        @csrf
                        <select name="pump_mode">
                            <option value="single" {{ $t->pump_mode === 'single' ? 'selected' : '' }}>Single</option>
                            <option value="multiple" {{ $t->pump_mode === 'multiple' ? 'selected' : '' }}>Multiple</option>
                        </select>
                        <input type="number" name="station_limit" value="{{ $t->station_limit }}" placeholder="Station Limit">
                        <span>Used: {{ $t->stations->count() }}</span>
                        <button type="submit" class="pf-act pf-act-green">Save</button>
                    </form>
                    <form method="POST" action="{{ route('admin.tenants.types', $t) }}" class="pf-card-form">
                        @csrf
                        <span>Selected Types (only these show)</span>
                        <label><input type="checkbox" name="has_petrol" value="1" @checked($t->hasFuelType('petrol'))> Petrol</label>
                        <label><input type="checkbox" name="has_diesel" value="1" @checked($t->hasFuelType('diesel'))> Diesel</label>
                        <label><input type="checkbox" name="has_hobc" value="1" @checked($t->hasFuelType('hobc'))> HOBC</label>
                        <label><input type="checkbox" name="has_cng" value="1" @checked($t->hasFuelType('cng'))> CNG</label>
                        <label><input type="checkbox" name="has_lubricants" value="1" @checked($t->hasFuelType('lubricants'))> Lubricants</label>
                        <button type="submit" class="pf-act pf-act-green">Save Types</button>
                    </form>
                    @if ($t->canAddStation())
                        <form method="POST" action="{{ route('admin.tenants.stations.store', $t) }}" class="pf-card-form">
                            @csrf
                            <input type="text" name="name" required placeholder="Branch Name">
                            <input type="text" name="code" required placeholder="Code">
                            <button type="submit" class="pf-act pf-act-blue">+ Station</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.tenants.renew', $t) }}" class="pf-act-form">
                        @csrf
                        <input type="hidden" name="billing_type" value="lifetime">
                        <button type="submit" class="pf-act pf-act-green">Set Lifetime</button>
                    </form>
                    <form method="POST" action="{{ route('admin.tenants.toggle', $t) }}" class="pf-act-form">
                        @csrf
                        <button type="submit" class="pf-act {{ $t->isActive() ? 'pf-act-orange' : 'pf-act-green' }}">{{ $t->isActive() ? 'Suspend' : 'Activate' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.tenants.destroy', $t) }}" class="pf-act-form"
                          onsubmit="return confirm({{ \Illuminate\Support\Js::from("Account '{$t->name}' delete kar dein? Ye account page se gayab ho jayega aur is ke users login nahi kar sakenge.") }})">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="pf-act pf-act-red">Delete Account</button>
                    </form>
                </x-mobile-card>
            @empty
                <div class="pf-empty">No clients yet.</div>
            @endforelse
        </div>
    </section>
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto pf-desktop-only">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold">Client</th>
                    <th class="pb-2.5 font-bold">Mode &amp; Limit</th>
                    <th class="pb-2.5 font-bold">Subscription</th>
                    <th class="pb-2.5 font-bold">Status</th>
                    <th class="pb-2.5 font-bold text-right">Controls</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($tenants as $t)
                    <tr>
                        <td class="py-3">
                            <div class="font-bold text-navy-800">{{ $t->name }}</div>
                            <div class="text-xs text-slate-500">{{ $t->owner_name }} • {{ $t->email }}</div>
                        </td>
                        <td class="py-3">
                            <form method="POST" action="{{ route('admin.tenants.limit', $t) }}" class="action-row">
                                @csrf
                                <select name="pump_mode" class="px-2 py-1 rounded-lg border border-slate-200 text-xs">
                                    <option value="single" {{ $t->pump_mode === 'single' ? 'selected' : '' }}>Single</option>
                                    <option value="multiple" {{ $t->pump_mode === 'multiple' ? 'selected' : '' }}>Multiple</option>
                                </select>
                                <input type="number" name="station_limit" value="{{ $t->station_limit }}" placeholder="∞" class="w-16 px-2 py-1 rounded-lg border border-slate-200 text-xs">
                                <button type="submit" class="btn-action btn-save">Save</button>
                            </form>
                            <div class="text-[11px] text-slate-400 mt-1">Used: {{ $t->stations->count() }}</div>
                            <form method="POST" action="{{ route('admin.tenants.types', $t) }}" class="mt-2">
                                @csrf
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400 mb-1">Selected Types (only these show)</div>
                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold text-navy-800">
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_petrol" value="1" @checked($t->hasFuelType('petrol')) class="rounded border-slate-300 text-emerald-500"> Petrol</label>
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_diesel" value="1" @checked($t->hasFuelType('diesel')) class="rounded border-slate-300 text-emerald-500"> Diesel</label>
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_hobc" value="1" @checked($t->hasFuelType('hobc')) class="rounded border-slate-300 text-emerald-500"> HOBC</label>
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_cng" value="1" @checked($t->hasFuelType('cng')) class="rounded border-slate-300 text-emerald-500"> CNG</label>
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="has_lubricants" value="1" @checked($t->hasFuelType('lubricants')) class="rounded border-slate-300 text-emerald-500"> Lubricants</label>
                                    <button type="submit" class="btn-action btn-save">Save Types</button>
                                </div>
                            </form>
                            @if ($t->canAddStation())
                                <form method="POST" action="{{ route('admin.tenants.stations.store', $t) }}" class="mt-2 flex items-center gap-1">
                                    @csrf
                                    <input type="text" name="name" required placeholder="Branch Name" class="w-24 px-2 py-1 rounded-lg border border-slate-200 text-[11px]">
                                    <input type="text" name="code" required placeholder="Code" class="w-16 px-2 py-1 rounded-lg border border-slate-200 text-[11px]">
                                    <button type="submit" class="btn-action btn-save">+ Station</button>
                                </form>
                            @endif
                        </td>
                        <td class="py-3 text-xs">
                            <div class="font-semibold text-navy-800">{{ $t->latestSubscription?->plan_name ?? 'None' }}</div>
                            <form method="POST" action="{{ route('admin.tenants.renew', $t) }}" class="mt-1 flex items-center gap-1">
                                @csrf
                                <input type="hidden" name="billing_type" value="lifetime">
                                <button type="submit" class="text-[11px] font-bold text-emerald-600 hover:underline">Set Lifetime</button>
                            </form>
                        </td>
                        <td class="py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $t->isActive() ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ ucfirst($t->status) }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <form method="POST" action="{{ route('admin.tenants.toggle', $t) }}">
                                @csrf
                                <button type="submit" class="btn-action {{ $t->isActive() ? 'btn-suspend' : 'btn-activate' }}">
                                    {{ $t->isActive() ? 'Suspend' : 'Activate' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.tenants.destroy', $t) }}" class="mt-1.5"
                                  onsubmit="return confirm({{ \Illuminate\Support\Js::from("Account '{$t->name}' delete kar dein? Ye account page se gayab ho jayega aur is ke users login nahi kar sakenge.") }})">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-action btn-suspend">Delete Account</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $tenants->links() }}</div>
    </div>
    @endif
@endsection
