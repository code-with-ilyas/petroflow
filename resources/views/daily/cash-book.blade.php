@extends('layouts.dashboard')
@section('title', 'Cash Book — Daily Sale Flow')
@section('hide_sidebar', '1')
@section('flow_title', 'Cash Book')
@section('flow_step', '3')
@section('flow_date', $date)
@section('flow_shift', $shift)
@section('flow_form_id', 'cashBookForm')
@section('flow_save_label', 'Save ✓ Finish')
@section('flow_header')
<form method="GET" action="{{ route('cash-book.index') }}" class="flex items-center gap-1.5 text-[11px]">
    <input type="date" name="date" value="{{ $date }}" class="px-2 py-1.5 rounded-lg border border-slate-300 font-bold">
    <input type="hidden" name="shift" value="{{ $shift }}">
    <button class="px-3 py-1.5 rounded-lg bg-navy-800 text-white font-extrabold">Show</button>
</form>
@endsection
@section('content')
<div class="flex-1 min-h-0 flex flex-col overflow-hidden">
    {{-- Ek hi table: upar saved entries, neechay khali lines — line wise manual entry, aakhir mein ek Save --}}
    <form id="cashBookForm" method="POST" action="{{ route('cash-book.store') }}" data-enter-next class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden flex-1 min-h-0 flex flex-col">
        @csrf
        <input type="hidden" name="station_id" value="{{ $station->id }}">
        <input type="hidden" name="entry_date" value="{{ $date }}">
        <div class="overflow-auto flex-1 min-h-0">
            <table class="w-full text-xs min-w-[860px]" id="cashBookTable">
                <thead><tr class="bg-navy-800 text-white text-left sticky top-0 z-10">
                    <th class="px-3 py-2 whitespace-nowrap w-14">S.No</th>
                    <th class="px-3 py-2 whitespace-nowrap">Party / Naam</th>
                    <th class="px-3 py-2 whitespace-nowrap w-44">Type</th>
                    <th class="px-3 py-2 text-right whitespace-nowrap w-36">Debit (Aya)</th>
                    <th class="px-3 py-2 text-right whitespace-nowrap w-36">Credit (Gaya)</th>
                    <th class="px-3 py-2 text-right whitespace-nowrap w-32">Balance</th>
                    <th class="px-3 py-2 whitespace-nowrap">Description</th>
                    <th class="px-3 py-2 whitespace-nowrap w-20"></th>
                </tr></thead>
                <tbody>
                    @php $balance = 0; @endphp
                    @foreach ($rows as $i => $row)
                        @php $balance += $row['debit'] - $row['credit']; @endphp
                        <tr class="border-t border-slate-100">
                            <td class="px-3 py-1.5 whitespace-nowrap">{{ $i + 1 }}</td>
                            <td class="px-3 py-1.5 font-bold text-navy-800 whitespace-nowrap">{{ $row['party'] }} @if ($row['auto'])<span class="text-emerald-600 font-semibold">(auto)</span>@endif</td>
                            <td class="px-3 py-1.5 whitespace-nowrap">{{ $row['type'] }}</td>
                            <td class="px-3 py-1.5 text-right font-bold text-emerald-700 whitespace-nowrap">{{ $row['debit'] ? number_format($row['debit'], 0) : '—' }}</td>
                            <td class="px-3 py-1.5 text-right font-bold text-red-600 whitespace-nowrap">{{ $row['credit'] ? number_format($row['credit'], 0) : '—' }}</td>
                            <td class="px-3 py-1.5 text-right font-extrabold text-navy-800 whitespace-nowrap">{{ number_format($balance, 0) }}</td>
                            <td class="px-3 py-1.5 text-slate-500 whitespace-nowrap">{{ $row['desc'] }}</td>
                            <td class="px-3 py-1.5 whitespace-nowrap">
                                @if (! $row['auto'])
                                    <button type="submit" form="deleteEntry{{ $row['id'] }}" onclick="return confirm('Ye entry delete karen?')" class="px-3 py-1 rounded-lg bg-red-50 text-red-600 font-extrabold">Delete</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @for ($r = 0; $r < max(1, count(old('entries', []))); $r++)
                        <tr class="border-t border-slate-100 bg-amber-50/40 entry-row">
                            <td class="px-3 py-1 whitespace-nowrap text-slate-400 row-no">{{ $rows->count() + $r + 1 }}</td>
                            <td class="px-2 py-1 relative">
                                <input type="text" name="entries[{{ $r }}][party_name]" value="{{ old("entries.$r.party_name") }}" autocomplete="off" placeholder="Click karen — list khulegi" class="suggest-input h-9 w-full px-2.5 rounded-lg border border-slate-300 font-bold">
                                <span class="suggest-list hidden absolute left-2 right-2 top-full mt-0.5 bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-52 overflow-y-auto py-1"></span>
                            </td>
                            <td class="px-2 py-1">
                                <select name="entries[{{ $r }}][entry_type]" class="h-9 w-full px-2 rounded-lg border border-slate-300 font-bold">
                                    @foreach (['Cash', 'PSO Card', 'Online Deposit', 'Telenor Receiving', 'Expenses', 'Baqaya (Udhar)', 'Supplier Payment', 'Customer Payment', 'Other'] as $type)
                                        <option value="{{ $type }}" @selected(old("entries.$r.entry_type") === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-1"><input type="number" step="0.01" min="0" name="entries[{{ $r }}][debit]" value="{{ old("entries.$r.debit") }}" placeholder="0" class="h-9 w-full px-2.5 rounded-lg border border-slate-300 text-right font-bold"></td>
                            <td class="px-2 py-1"><input type="number" step="0.01" min="0" name="entries[{{ $r }}][credit]" value="{{ old("entries.$r.credit") }}" placeholder="0" class="h-9 w-full px-2.5 rounded-lg border border-slate-300 text-right font-bold"></td>
                            <td class="px-3 py-1 text-right text-slate-300 whitespace-nowrap">—</td>
                            <td class="px-2 py-1 relative">
                                <input type="text" name="entries[{{ $r }}][description]" value="{{ old("entries.$r.description") }}" autocomplete="off" placeholder="Click karen — list khulegi" class="suggest-input h-9 w-full px-2.5 rounded-lg border border-slate-300">
                                <span class="suggest-list hidden absolute left-2 right-2 top-full mt-0.5 bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-52 overflow-y-auto py-1"></span>
                            </td>
                            <td class="px-2 py-1 whitespace-nowrap"><button type="button" class="clear-row px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 font-extrabold" title="Line saaf karen">✕</button></td>
                        </tr>
                    @endfor
                </tbody>
                <tfoot><tr class="bg-slate-50 border-t-2 border-slate-200 font-extrabold text-navy-800">
                    <td colspan="3" class="px-3 py-2 text-right whitespace-nowrap">Total / Balance</td>
                    <td class="px-3 py-2 text-right text-emerald-700 whitespace-nowrap">{{ number_format($rows->sum('debit'), 0) }}</td>
                    <td class="px-3 py-2 text-right text-red-600 whitespace-nowrap">{{ number_format($rows->sum('credit'), 0) }}</td>
                    <td class="px-3 py-2 text-right whitespace-nowrap">Rs. {{ number_format($balance, 0) }}</td>
                    <td colspan="2"></td>
                </tr></tfoot>
            </table>
        </div>
        <div class="pf-daily-bottom flex items-center justify-between gap-2 px-3 py-2 border-t border-slate-100">
            <span class="flex items-center gap-2"><a href="{{ route('daily-entries-record.index') }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-extrabold whitespace-nowrap">Daily Entries Record</a><span class="text-[11px] text-slate-400 font-semibold whitespace-nowrap">Line poori karke Enter — nayi line khud banegi</span></span>
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold whitespace-nowrap">Save</button>
        </div>
    </form>
    @foreach ($rows as $row)
        @if (! $row['auto'])
            <form id="deleteEntry{{ $row['id'] }}" method="POST" action="{{ route('cash-book.destroy', $row['id']) }}" class="hidden">@csrf @method('DELETE')</form>
        @endif
    @endforeach
</div>
<script>
(function () {
    const suggestions = @json($suggestions);
    function bindSuggest(input) {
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
        input.addEventListener('focus', show);
        input.addEventListener('click', show);
        input.addEventListener('input', show);
        input.addEventListener('blur', function () { setTimeout(() => list.classList.add('hidden'), 150); });
    }
    function bindRow(row) {
        row.querySelectorAll('.suggest-input').forEach(bindSuggest);
        const clear = row.querySelector('.clear-row');
        if (clear) clear.addEventListener('click', function () {
            row.querySelectorAll('input').forEach(i => i.value = '');
            row.querySelector('select').selectedIndex = 0;
        });
    }
    document.querySelectorAll('.entry-row').forEach(bindRow);
    let nextIndex = document.querySelectorAll('.entry-row').length;
    function addLine() {
        const rows = document.querySelectorAll('.entry-row');
        const clone = rows[rows.length - 1].cloneNode(true);
        clone.querySelectorAll('input, select').forEach(function (el) {
            el.name = el.name.replace(/entries\[\d+\]/, 'entries[' + nextIndex + ']');
            if (el.tagName === 'INPUT') el.value = '';
            else el.selectedIndex = 0;
        });
        clone.querySelectorAll('.suggest-list').forEach(l => l.classList.add('hidden'));
        const no = clone.querySelector('.row-no');
        if (no) no.textContent = parseInt(rows[rows.length - 1].querySelector('.row-no').textContent, 10) + 1;
        rows[rows.length - 1].after(clone);
        nextIndex++;
        bindRow(clone);
        clone.querySelector('input').focus();
        clone.scrollIntoView({ block: 'nearest' });
    }
    // Aakhri line ke aakhri field par Enter = nayi line (Save sirf button se hoga, Enter se kabhi nahi)
    document.querySelector('form[data-enter-next]').addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        const row = e.target.closest('.entry-row');
        if (!row) return;
        const rows = document.querySelectorAll('.entry-row');
        const fields = Array.from(row.querySelectorAll('input, select'));
        if (row !== rows[rows.length - 1] || e.target !== fields[fields.length - 1]) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        const party = row.querySelector('input[name$="[party_name]"]');
        const debit = row.querySelector('input[name$="[debit]"]');
        const credit = row.querySelector('input[name$="[credit]"]');
        if (!party.value.trim()) { party.focus(); return; }
        if (!(parseFloat(debit.value) > 0) && !(parseFloat(credit.value) > 0)) { debit.focus(); return; }
        addLine();
    });
})();
</script>
@include('partials.enter-next')
@endsection
