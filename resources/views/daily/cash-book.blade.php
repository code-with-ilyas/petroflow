@extends('layouts.dashboard')
@section('title', 'Cash Book — Daily Sale Flow')
@section('hide_sidebar', '1')
@section('flow_title', 'Step 3 — Cash Book')
@section('content')
<div class="overflow-y-auto flex-1 min-h-0 space-y-4 pr-1">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800 whitespace-nowrap">Cash Book</h2>
            <p class="text-xs sm:text-sm text-slate-500">Step 1 Nozzle ✓ → Step 2 Cash Sale ✓ → <b>Step 3 Cash Book</b>. Party field par click karen, default list khud nazar ayegi. Enter dabane se agla field khulega.</p>
        </div>
        <form method="GET" action="{{ route('cash-book.index') }}" data-enter-next class="flex items-center gap-2 text-xs">
            <input type="date" name="date" value="{{ $date }}" class="px-3 py-2 rounded-xl border border-slate-300 font-bold">
            <button class="px-4 py-2 rounded-xl bg-navy-800 text-white font-extrabold">Show</button>
        </form>
    </div>

    {{-- Manual entry form --}}
    <form method="POST" action="{{ route('cash-book.store') }}" data-enter-next class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
        @csrf
        <input type="hidden" name="station_id" value="{{ $station->id }}">
        <input type="hidden" name="entry_date" value="{{ $date }}">
        <div class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <label class="font-extrabold text-navy-800 relative lg:col-span-2">Party / Naam
                <input type="text" name="party_name" value="{{ old('party_name') }}" autocomplete="off" placeholder="Click karen — list khulegi"
                    class="suggest-input mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 font-bold">
                <span class="suggest-list hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-56 overflow-y-auto py-1"></span>
            </label>
            <label class="font-extrabold text-navy-800">Type
                <select name="entry_type" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 font-bold">
                    @foreach (['Cash', 'PSO Card', 'Online Deposit', 'Telenor Receiving', 'Expenses', 'Baqaya (Udhar)', 'Supplier Payment', 'Customer Payment', 'Other'] as $type)
                        <option value="{{ $type }}" @selected(old('entry_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label class="font-extrabold text-navy-800">Debit (Aya)
                <input type="number" step="0.01" min="0" name="debit" value="{{ old('debit') }}" placeholder="0" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 text-right font-bold">
            </label>
            <label class="font-extrabold text-navy-800">Credit (Gaya)
                <input type="number" step="0.01" min="0" name="credit" value="{{ old('credit') }}" placeholder="0" class="mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300 text-right font-bold">
            </label>
            <label class="font-extrabold text-navy-800 relative">Description
                <input type="text" name="description" value="{{ old('description') }}" autocomplete="off" placeholder="Click karen — list khulegi"
                    class="suggest-input mt-1 w-full px-3 py-2.5 rounded-xl border border-slate-300">
                <span class="suggest-list hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-56 overflow-y-auto py-1"></span>
            </label>
        </div>
        <div class="flex justify-end mt-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-extrabold whitespace-nowrap">+ Add Entry</button>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs min-w-[820px]">
                <thead><tr class="bg-navy-800 text-white text-left">
                    <th class="px-4 py-3 whitespace-nowrap">S.No</th>
                    <th class="px-4 py-3 whitespace-nowrap">Party</th>
                    <th class="px-4 py-3 whitespace-nowrap">Type</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Debit</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Credit</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Balance</th>
                    <th class="px-4 py-3 whitespace-nowrap">Description</th>
                    <th class="px-4 py-3 whitespace-nowrap"></th>
                </tr></thead>
                <tbody>
                    @php $balance = 0; @endphp
                    @forelse ($rows as $i => $row)
                        @php $balance += $row['debit'] - $row['credit']; @endphp
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $i + 1 }}</td>
                            <td class="px-4 py-2.5 font-bold text-navy-800 whitespace-nowrap">{{ $row['party'] }} @if ($row['auto'])<span class="text-emerald-600 font-semibold">(auto)</span>@endif</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $row['type'] }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-emerald-700 whitespace-nowrap">{{ $row['debit'] ? number_format($row['debit'], 0) : '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-red-600 whitespace-nowrap">{{ $row['credit'] ? number_format($row['credit'], 0) : '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-extrabold text-navy-800 whitespace-nowrap">{{ number_format($balance, 0) }}</td>
                            <td class="px-4 py-2.5 text-slate-500 whitespace-nowrap">{{ $row['desc'] }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                @if (! $row['auto'])
                                    <form method="POST" action="{{ route('cash-book.destroy', $row['id']) }}" onsubmit="return confirm('Ye entry delete karen?')">
                                        @csrf @method('DELETE')
                                        <button class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 font-extrabold">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-slate-100"><td colspan="8" class="px-4 py-6 text-center text-slate-500">Is date ki koi entry nahi hai. Upar se manual entry add karen.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr class="bg-slate-50 border-t-2 border-slate-200 font-extrabold text-navy-800">
                    <td colspan="3" class="px-4 py-3 text-right whitespace-nowrap">Total / Balance</td>
                    <td class="px-4 py-3 text-right text-emerald-700 whitespace-nowrap">{{ number_format($rows->sum('debit'), 0) }}</td>
                    <td class="px-4 py-3 text-right text-red-600 whitespace-nowrap">{{ number_format($rows->sum('credit'), 0) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">Rs. {{ number_format($balance, 0) }}</td>
                    <td colspan="2"></td>
                </tr></tfoot>
            </table>
        </div>
    </div>
    <a href="{{ route('dashboard') }}" class="inline-block px-5 py-2.5 rounded-xl bg-navy-800 text-white text-xs font-extrabold">← Dashboard</a>
</div>
<script>
(function () {
    const suggestions = @json($suggestions);
    document.querySelectorAll('.suggest-input').forEach(function (input) {
        const list = input.parentElement.querySelector('.suggest-list');
        function show() {
            const q = input.value.trim().toLowerCase();
            const items = suggestions.filter(s => !q || s.toLowerCase().includes(q)).slice(0, 30);
            list.innerHTML = items.map(s =>
                '<button type="button" class="block w-full text-left px-3 py-2 font-semibold text-slate-700 hover:bg-emerald-50 whitespace-nowrap">' +
                s.replace(/</g, '&lt;') + '</button>').join('')
                || '<span class="block px-3 py-2 text-slate-400">Koi match nahi</span>';
            list.classList.remove('hidden');
            list.querySelectorAll('button').forEach(function (btn) {
                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    input.value = btn.textContent.trim();
                    list.classList.add('hidden');
                    input.focus();
                });
            });
        }
        // Field par click/focus karte hi default list nazar aye.
        input.addEventListener('focus', show);
        input.addEventListener('click', show);
        input.addEventListener('input', show);
        input.addEventListener('blur', function () { setTimeout(() => list.classList.add('hidden'), 150); });
    });
})();
</script>
@include('partials.enter-next')
@endsection
