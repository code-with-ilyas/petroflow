@extends('layouts.dashboard')

@section('title', 'Shifts & Daily Closing — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">Employee Shifts &amp; Daily Closing</h2>
        <p class="text-xs sm:text-sm text-slate-500">Manage shift handovers, expected vs. actual cash reconciliation, and manager approvals.</p>
    </div>

    <div class="grid lg:grid-cols-2 gap-5">
        {{-- Open Shift --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Open Employee Shift</h3>
            <form method="POST" action="{{ route('closings.shifts.open') }}" class="grid grid-cols-3 gap-2 text-xs">
                @csrf
                <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($stations as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
                <select name="shift_label" class="px-3 py-2 rounded-xl border border-slate-300">
                    <option value="Morning">Morning</option>
                    <option value="Evening">Evening</option>
                    <option value="Night">Night</option>
                </select>
                <input type="number" step="0.01" name="opening_cash" required placeholder="Opening Cash" class="px-3 py-2 rounded-xl border border-slate-300">
                <button type="submit" class="col-span-3 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold">Open Shift</button>
            </form>
        </div>

        {{-- Daily Closing Reconciliation --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Generate Daily Closing</h3>
            <form method="POST" action="{{ route('closings.store') }}" class="grid grid-cols-2 gap-3 text-xs">
                @csrf
                <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($stations as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="closing_date" value="{{ date('Y-m-d') }}" required class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="number" step="0.01" name="opening_cash" required placeholder="Opening Cash" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="number" step="0.01" name="actual_cash" required placeholder="Actual Cash Counted" class="px-3 py-2 rounded-xl border border-slate-300">
                <button type="submit" class="col-span-2 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Calculate &amp; Submit Closing</button>
            </form>
        </div>
    </div>

    {{-- Daily Closings Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Daily Closing Reports</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Date &amp; Station</th>
                    <th class="pb-2 font-bold">Cash Sales</th>
                    <th class="pb-2 font-bold">Expected Cash</th>
                    <th class="pb-2 font-bold">Actual Cash</th>
                    <th class="pb-2 font-bold">Difference</th>
                    <th class="pb-2 font-bold">Status</th>
                    <th class="pb-2 font-bold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($closings as $dc)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-2.5 font-bold text-navy-800">{{ $dc->closing_date->format('d M Y') }} <span class="text-xs text-slate-400">• {{ $dc->station->code }}</span></td>
                        <td class="py-2.5">Rs. {{ number_format($dc->cash_sales, 2) }}</td>
                        <td class="py-2.5">Rs. {{ number_format($dc->expected_cash, 2) }}</td>
                        <td class="py-2.5 font-bold">Rs. {{ number_format($dc->actual_cash, 2) }}</td>
                        <td class="py-2.5 font-bold {{ $dc->cash_difference < 0 ? 'text-red-600' : 'text-emerald-600' }}">
                            {{ $dc->cash_difference >= 0 ? '+' : '' }}{{ number_format($dc->cash_difference, 2) }}
                        </td>
                        <td class="py-2.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $dc->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ ucfirst($dc->status) }}
                            </span>
                        </td>
                        <td class="py-2.5 text-right">
                            @if ($dc->status === 'pending')
                                <form method="POST" action="{{ route('closings.approve', $dc) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-navy-800 text-white text-xs font-bold">Approve</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Approved</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-4 text-slate-500 text-xs">No daily closings submitted yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $closings->links() }}</div>
    </div>
@endsection
