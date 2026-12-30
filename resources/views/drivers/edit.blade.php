@extends('layouts.dashboard')

@section('title', 'Edit Driver — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Edit Driver</h2>
            <p class="text-xs sm:text-sm text-slate-500">Update saved details for <strong>{{ $driver->name }}</strong>.</p>
        </div>
        <a href="{{ route('drivers.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-navy-800 self-start sm:self-auto">
            ← Back to Drivers
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 max-w-2xl">
        <form method="POST" action="{{ route('drivers.update', $driver) }}" class="pf-entry-form space-y-4 text-xs" data-pf-mode="edit">
            @csrf

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-navy-800 mb-1">Station</label>
                    <select name="station_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}" {{ old('station_id', $driver->station_id) == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-navy-800 mb-1">Driver Name</label>
                    <input type="text" name="name" value="{{ old('name', $driver->name) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-navy-800 mb-1">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone', $driver->phone) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-navy-800 mb-1">Default Vehicle No</label>
                    <input type="text" name="vehicle_no" value="{{ old('vehicle_no', $driver->vehicle_no) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-navy-800 mb-1">CNIC</label>
                    <input type="text" name="cnic" value="{{ old('cnic', $driver->cnic) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-navy-800 mb-1">License No</label>
                    <input type="text" name="license_no" value="{{ old('license_no', $driver->license_no) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-navy-800 mb-1">Default Route From</label>
                    <input type="text" name="default_route_from" value="{{ old('default_route_from', $driver->default_route_from) }}" placeholder="e.g. Lahore Pump" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-navy-800 mb-1">Default Route To</label>
                    <input type="text" name="default_route_to" value="{{ old('default_route_to', $driver->default_route_to) }}" placeholder="e.g. Multan Depot" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-navy-800 mb-1">Default Bhatta / Allowance (Rs.)</label>
                    <input type="number" step="0.01" min="0" name="default_allowance" value="{{ old('default_allowance', $driver->default_allowance) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <a href="{{ route('drivers.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">Cancel</a>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Save Driver Changes</button>
            </div>
        </form>
    </div>
@endsection
