@extends('layouts.dashboard')

@section('title', 'Edit Customer — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Edit Customer</h2>
            <p class="text-xs sm:text-sm text-slate-500">Update saved details for <strong>{{ $customer->name }}</strong>.</p>
        </div>
        <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-navy-800 self-start sm:self-auto">
            ← Back to Customers
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 max-w-2xl">
        <form method="POST" action="{{ route('customers.update', $customer) }}" class="pf-entry-form space-y-4 text-xs" data-pf-mode="edit">
            @csrf

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-navy-800 mb-1">Station</label>
                    <select name="station_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}" {{ old('station_id', $customer->station_id) == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-navy-800 mb-1">Customer / Company Name</label>
                    <input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>

                <div>
                    <label class="block font-bold text-navy-800 mb-1">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" placeholder="0300-1234567" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>

                <div>
                    <label class="block font-bold text-navy-800 mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', $customer->email) }}" placeholder="customer@example.com" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>

                <div>
                    <label class="block font-bold text-navy-800 mb-1">Vehicle Number</label>
                    <input type="text" name="vehicle_no" value="{{ old('vehicle_no', $customer->vehicle_no) }}" placeholder="LEA-1234" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>

                <div>
                    <label class="block font-bold text-navy-800 mb-1">CNIC (optional)</label>
                    <input type="text" name="cnic" value="{{ old('cnic', $customer->cnic) }}" placeholder="35202-1234567-1" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>

                <div>
                    <label class="block font-bold text-navy-800 mb-1">Address (optional)</label>
                    <input type="text" name="address" value="{{ old('address', $customer->address) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>

                <div>
                    <label class="block font-bold text-navy-800 mb-1">Credit Limit (Rs.)</label>
                    <input type="number" step="0.01" name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>

            <div class="pt-2 flex items-center justify-between border-t border-slate-100">
                <div class="text-xs text-slate-500">
                    Current Outstanding Udhar: <strong class="text-navy-800">Rs. {{ number_format($customer->balance, 2) }}</strong>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('customers.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">Cancel</a>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Save Customer Changes</button>
                </div>
            </div>
        </form>
    </div>
@endsection
