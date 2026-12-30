@extends('layouts.dashboard')

@section('title', 'Shifts & Daily Closing — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Employee Shifts &amp; Daily Closing</h2>
            <p class="text-xs sm:text-sm text-slate-500">Manage shift handovers, expected vs. actual cash reconciliation, and manager approvals.</p>
        </div>
        @if (($simpleMode ?? 'index') !== 'index')
            <a href="{{ route('closings.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 self-start sm:self-auto">Back</a>
        @else
            <div class="flex items-center gap-2 self-start sm:self-auto">
                <a href="{{ route('closings.shifts.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold">+ Open Shift</a>
                <a href="{{ route('closings.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">+ Generate Daily Closing</a>
            </div>
        @endif
    </div>

    @if (($simpleMode ?? 'index') === 'index')

    {{-- Daily Entries: nozzle + cash sale + cash book ka din ka total khud ata hai --}}
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Daily Entries — Din Ka Total', 'subtitle' => 'Nozzle, cash sale aur cash book ka din ka total', 'chips' => [['all', 'All'], ['saved', 'Payment Saved'], ['pending', 'Payment Pending']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($dailyEntries as $row)
                @php
                    $pfSubtitle = collect([
                        $row['station_name'],
                        'Fuel ' . number_format($row['fuel_total'], 0) . ' + Lub ' . number_format($row['lub_total'], 0),
                        'Cash ' . ($row['payment_saved'] ? number_format($row['cash'], 2) : '—'),
                        'PSO Card ' . ($row['payment_saved'] ? number_format($row['pso_card'], 2) : '—'),
                        'Bank ' . ($row['payment_saved'] ? number_format($row['bank'], 2) : '—'),
                        'Udhar ' . ($row['payment_saved'] ? number_format($row['udhar'], 2) : '—'),
                        'Cash Book ' . number_format($row['cashbook_debit'] - $row['cashbook_credit'], 2),
                        'Expenses ' . number_format($row['expenses'], 2),
                    ])->filter()->implode(' • ');
                @endphp
                <x-mobile-card :title="\Illuminate\Support\Carbon::parse($row['date'])->format('d-m-Y')" :subtitle="$pfSubtitle" :amount="'Rs. ' . number_format($row['total'], 2)" :pill="$row['payment_saved'] ? 'Payment Saved' : 'Payment Pending'" :pill-type="$row['payment_saved'] ? 'green' : 'orange'" :status="$row['payment_saved'] ? 'saved' : 'pending'" :today="\Illuminate\Support\Carbon::parse($row['date'])->isToday()"></x-mobile-card>
            @empty
                <div class="pf-empty">Abhi koi daily entry nahi hai — pehle Daily Entry mein nozzle reading save karen, row yahan khud ayegi.</div>
            @endforelse
        </div>
    </section>
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
        <h3 class="text-base font-extrabold text-navy-800 mb-1">Daily Entries — Din Ka Total</h3>
        <p class="text-xs text-slate-500 mb-3">Daily Entry save karte hi yahan row khud ban jati hai. Neeche Generate Daily Closing se cash mila kar closing submit karen.</p>
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Date</th>
                    <th class="pb-2 font-bold text-right">Total Sale</th>
                    <th class="pb-2 font-bold text-right">Cash</th>
                    <th class="pb-2 font-bold text-right">PSO Card</th>
                    <th class="pb-2 font-bold text-right">Bank</th>
                    <th class="pb-2 font-bold text-right">Udhar</th>
                    <th class="pb-2 font-bold text-right">Cash Book</th>
                    <th class="pb-2 font-bold text-right">Expenses</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($dailyEntries as $row)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-2.5 font-bold text-navy-800 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($row['date'])->format('d-m-Y') }}<span class="block text-[11px] font-semibold text-slate-400">{{ $row['station_name'] }}</span></td>
                        <td class="py-2.5 text-right font-extrabold text-navy-800 whitespace-nowrap">Rs. {{ number_format($row['total'], 2) }}<span class="block text-[11px] font-semibold text-slate-400">Fuel {{ number_format($row['fuel_total'], 0) }} + Lub {{ number_format($row['lub_total'], 0) }}</span></td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ $row['payment_saved'] ? number_format($row['cash'], 2) : '—' }}</td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ $row['payment_saved'] ? number_format($row['pso_card'], 2) : '—' }}</td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ $row['payment_saved'] ? number_format($row['bank'], 2) : '—' }}</td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ $row['payment_saved'] ? number_format($row['udhar'], 2) : '—' }}</td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ number_format($row['cashbook_debit'] - $row['cashbook_credit'], 2) }}</td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ number_format($row['expenses'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-4 text-slate-500">Abhi koi daily entry nahi hai — pehle Daily Entry mein nozzle reading save karen, row yahan khud ayegi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @endif

    @if (($simpleMode ?? 'index') === 'shift-open')
        {{-- Open Shift --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Open Employee Shift</h3>
            <form method="POST" action="{{ route('closings.shifts.open') }}" class="pf-entry-form grid grid-cols-3 gap-2 text-xs" data-pf-mode="create">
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
                <input type="number" step="0.01" name="opening_cash" value="{{ old('opening_cash') }}" required placeholder="Opening Cash" class="px-3 py-2 rounded-xl border border-slate-300">
                <button type="submit" class="col-span-3 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold">Open Shift</button>
            </form>
        </div>
    @endif

    @if (($simpleMode ?? 'index') === 'closing-create')
        {{-- Daily Closing Reconciliation --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Generate Daily Closing</h3>
            <form method="POST" action="{{ route('closings.store') }}" class="pf-entry-form grid grid-cols-2 gap-3 text-xs" data-pf-mode="create">
                @csrf
                <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($stations as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="closing_date" value="{{ old('closing_date', date('Y-m-d')) }}" required class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="number" step="0.01" name="opening_cash" value="{{ old('opening_cash') }}" required placeholder="Opening Cash" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="number" step="0.01" name="actual_cash" value="{{ old('actual_cash') }}" required placeholder="Actual Cash Counted" class="px-3 py-2 rounded-xl border border-slate-300">
                <button type="submit" class="col-span-2 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Calculate &amp; Submit Closing</button>
            </form>
        </div>
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    {{-- Daily Closings Table --}}
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Daily Closing Reports', 'subtitle' => 'Expected vs actual cash', 'chips' => [['all', 'All'], ['pending', 'Pending'], ['approved', 'Approved']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($closings as $dc)
                <x-mobile-card :title="$dc->closing_date->format('d M Y')" :subtitle="$dc->station->code . ' • Cash Sales Rs. ' . number_format($dc->cash_sales, 2) . ' • Expected Rs. ' . number_format($dc->expected_cash, 2) . ' • Difference ' . ($dc->cash_difference >= 0 ? '+' : '') . number_format($dc->cash_difference, 2)" :amount="'Rs. ' . number_format($dc->actual_cash, 2)" :pill="ucfirst($dc->status)" :pill-type="$dc->status === 'approved' ? 'green' : 'orange'" :status="$dc->status" :today="$dc->closing_date->isToday()">
                    @if ($dc->status === 'pending')
                        <form class="pf-act-form" method="POST" action="{{ route('closings.approve', $dc) }}">
                            @csrf
                            <button type="submit" class="pf-act pf-act-green">Approve</button>
                        </form>
                    @else
                        <span class="pf-act pf-act-green">Approved</span>
                    @endif
                </x-mobile-card>
            @empty
                <div class="pf-empty">No daily closings submitted yet — upar Daily Entries se din ka total dekh kar Generate Daily Closing karen.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $closings->links() }}</div>
    </section>
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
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
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $closings->firstItem() + $loop->index }}</td>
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
                                    <button type="submit" class="btn-action btn-approve">Approve</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Approved</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-4 text-slate-500 text-xs">No daily closings submitted yet — upar Daily Entries se din ka total dekh kar Generate Daily Closing karen.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $closings->links() }}</div>
    </div>
    @endif
@endsection
