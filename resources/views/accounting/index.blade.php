@extends('layouts.dashboard')

@section('title', 'Double-Entry Accounting — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Double-Entry Accounting</h2>
            <p class="text-xs sm:text-sm text-slate-500">Chart of Accounts, Balanced Journal Entries, Trial Balance, Profit &amp; Loss, and Balance Sheet.</p>
        </div>
        @if (($simpleMode ?? 'index') !== 'index')
            <a href="{{ route('accounting.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 self-start sm:self-auto">Back</a>
        @else
            @can('accounting.manage')
                <a href="{{ route('accounting.entries.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold self-start sm:self-auto">+ Post Journal Entry</a>
            @endcan
        @endif
    </div>

    @if (($simpleMode ?? 'index') === 'index')

    {{-- Financial Statements Summary --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Total Revenue</div>
            <div class="text-xl font-extrabold text-emerald-600 mt-1">Rs. {{ number_format($revenueTotal, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Total Expenses</div>
            <div class="text-xl font-extrabold text-red-600 mt-1">Rs. {{ number_format($expenseTotal, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Net Profit (P&amp;L)</div>
            <div class="text-xl font-extrabold text-navy-800 mt-1">Rs. {{ number_format($netProfit, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Assets / Liabilities + Equity</div>
            <div class="text-sm font-extrabold text-navy-800 mt-1">
                Rs. {{ number_format($assetTotal, 2) }} / Rs. {{ number_format($liabilityTotal + $equityTotal + $netProfit, 2) }}
            </div>
        </div>
    </div>

    @endif

    @if (($simpleMode ?? 'index') === 'journal-create')
    {{-- Post Balanced Journal Entry --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Post Double-Entry Journal</h3>
        <form method="POST" action="{{ route('accounting.entries.store') }}" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs" data-pf-mode="create">
            @csrf
            <select name="station_id" class="px-3 py-2 rounded-xl border border-slate-300">
                <option value="">Company-Wide</option>
                @foreach ($stations as $st)
                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                @endforeach
            </select>
            <input type="date" name="entry_date" value="{{ old('entry_date', date('Y-m-d')) }}" required class="px-3 py-2 rounded-xl border border-slate-300">
            <select name="debit_account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">Dr: {{ $acc->code }} — {{ $acc->name }}</option>
                @endforeach
            </select>
            <select name="credit_account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">Cr: {{ $acc->code }} — {{ $acc->name }}</option>
                @endforeach
            </select>
            <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" required placeholder="Amount (Rs.)" class="px-3 py-2 rounded-xl border border-slate-300">
            <input type="text" name="description" value="{{ old('description') }}" required placeholder="Description" class="lg:col-span-5 px-3 py-2 rounded-xl border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">Post Entry</button>
        </form>
    </div>
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    <div class="grid lg:grid-cols-12 gap-5">
        {{-- Trial Balance --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Trial Balance', 'subtitle' => 'Account-wise debit and credit', 'chips' => [['all', 'All'], ['debit', 'Debit'], ['credit', 'Credit']]])
            <div class="pf-cards" data-pf-cards>
                @forelse ($trialRows as $row)
                    <x-mobile-card :title="$row['code'] . ' — ' . $row['name']" :subtitle="'Debit ' . number_format($row['debit'], 2) . ' • Credit ' . number_format($row['credit'], 2)" :amount="($row['debit'] > 0 ? 'Dr Rs. ' . number_format($row['debit'], 2) : 'Cr Rs. ' . number_format($row['credit'], 2))" :pill="$row['debit'] > 0 ? 'Debit' : 'Credit'" :pill-type="$row['debit'] > 0 ? 'blue' : 'green'" :status="$row['debit'] > 0 ? 'debit' : 'credit'" :today="false"></x-mobile-card>
                @empty
                    <div class="pf-empty">No posted entries yet.</div>
                @endforelse
                <x-mobile-card title="Total" :subtitle="'Credit Rs. ' . number_format($totalCredit, 2)" :amount="'Dr Rs. ' . number_format($totalDebit, 2)" pill="Total" pill-type="grey" status="all" :today="false"></x-mobile-card>
            </div>
        </section>
        <div class="pf-desktop-only lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Trial Balance</h3>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="pb-2 font-bold w-10">S.No</th>
                        <th class="pb-2 font-bold">Account</th>
                        <th class="pb-2 font-bold text-right">Debit</th>
                        <th class="pb-2 font-bold text-right">Credit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($trialRows as $row)
                        <tr>
                            <td class="py-2 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                            <td class="py-2 font-semibold text-navy-800">{{ $row['code'] }} — {{ $row['name'] }}</td>
                            <td class="py-2 text-right">{{ number_format($row['debit'], 2) }}</td>
                            <td class="py-2 text-right">{{ number_format($row['credit'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-slate-500">No posted entries yet.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-200 font-extrabold text-navy-800">
                        <td class="pt-2" colspan="2">Total</td>
                        <td class="pt-2 text-right">Rs. {{ number_format($totalDebit, 2) }}</td>
                        <td class="pt-2 text-right">Rs. {{ number_format($totalCredit, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Journal Entries --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Journal Entries', 'subtitle' => 'Posted and reversed entries', 'chips' => [['all', 'All'], ['posted', 'Posted'], ['reversed', 'Reversed']]])
            <div class="pf-cards" data-pf-cards>
                @forelse ($entries as $je)
                    @php
                        $pfLines = $je->lines->map(fn ($line) => $line->account->code . ' ' . $line->account->name . ':' . ($line->debit > 0 ? ' Dr ' . number_format($line->debit, 2) : '') . ($line->credit > 0 ? ' Cr ' . number_format($line->credit, 2) : ''))->implode(' • ');
                        $pfSubtitle = collect([$je->description, $je->entry_date->format('d M Y'), $pfLines])->filter()->implode(' • ');
                    @endphp
                    <x-mobile-card :title="$je->entry_no" :subtitle="$pfSubtitle" :amount="'Rs. ' . number_format($je->lines->sum('debit'), 2)" :pill="ucfirst($je->status)" :pill-type="$je->status === 'posted' ? 'green' : 'red'" :status="$je->status" :today="$je->entry_date->isToday()">
                        @if ($je->status === 'posted')
                            <form class="pf-act-form" method="POST" action="{{ route('accounting.entries.reverse', $je) }}">
                                @csrf
                                <button type="submit" class="pf-act pf-act-orange">Reverse</button>
                            </form>
                        @else
                            <span class="pf-act pf-act-red">Reversed</span>
                        @endif
                    </x-mobile-card>
                @empty
                    <div class="pf-empty">No journal entries yet.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $entries->links() }}</div>
        </section>
        <div class="pf-desktop-only lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Journal Entries</h3>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="pb-2 font-bold w-10">S.No</th>
                        <th class="pb-2 font-bold">Entry</th>
                        <th class="pb-2 font-bold">Description &amp; Lines</th>
                        <th class="pb-2 font-bold">Status</th>
                        <th class="pb-2 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($entries as $je)
                        <tr>
                            <td class="py-2.5 text-slate-400 font-semibold">{{ $entries->firstItem() + $loop->index }}</td>
                            <td class="py-2.5 font-bold text-navy-800">
                                {{ $je->entry_no }}
                                <span class="block text-[10px] text-slate-400">{{ $je->entry_date->format('d M Y') }}</span>
                            </td>
                            <td class="py-2.5">
                                <div class="font-semibold text-navy-800">{{ $je->description }}</div>
                                @foreach ($je->lines as $line)
                                    <div class="text-[11px] text-slate-500">
                                        {{ $line->account->code }} {{ $line->account->name }}:
                                        @if ($line->debit > 0) Dr {{ number_format($line->debit, 2) }} @endif
                                        @if ($line->credit > 0) Cr {{ number_format($line->credit, 2) }} @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $je->status === 'posted' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ ucfirst($je->status) }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right">
                                @if ($je->status === 'posted')
                                    <form method="POST" action="{{ route('accounting.entries.reverse', $je) }}">
                                        @csrf
                                        <button type="submit" class="btn-action btn-reverse">Reverse</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">Reversed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-slate-500">No journal entries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        <div class="mt-4">{{ $entries->links() }}</div>
        </div>
    </div>
    @endif
@endsection
