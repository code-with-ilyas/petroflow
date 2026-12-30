@extends('layouts.dashboard')
@section('title', 'Cash Book Records')
@section('content')
<div class="space-y-3">
    <div class="pf-page-head flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-lg font-extrabold text-navy-800">Cash Book Records</h1>
        <form method="GET" action="{{ route('cash-book.records') }}" class="flex items-center gap-1.5 text-xs">
            <input type="search" name="search" value="{{ $search }}" placeholder="Live search — party / type…" class="h-10 w-56 px-3 rounded-xl border border-slate-300 font-bold" oninput="clearTimeout(window._cbT);window._cbT=setTimeout(()=>this.form.requestSubmit(),350)">
            <input type="date" name="date" value="{{ $date }}" class="h-10 px-2 rounded-xl border border-slate-300 font-bold" onchange="this.form.requestSubmit()">
            @if ($search || $date)<a href="{{ route('cash-book.records') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 text-navy-800 font-extrabold whitespace-nowrap">Clear</a>@endif
        </form>
    </div>

    <div class="grid grid-cols-3 gap-2 text-center">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-3"><div class="text-[11px] font-bold text-slate-400">Total Debit (Aya)</div><div class="text-base font-extrabold text-emerald-700">Rs. {{ number_format($totals->debit, 0) }}</div></div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-3"><div class="text-[11px] font-bold text-slate-400">Total Credit (Gaya)</div><div class="text-base font-extrabold text-red-600">Rs. {{ number_format($totals->credit, 0) }}</div></div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-3"><div class="text-[11px] font-bold text-slate-400">Balance</div><div class="text-base font-extrabold text-navy-800">Rs. {{ number_format($totals->debit - $totals->credit, 0) }}</div></div>
    </div>

    {{-- Mobile: Design 1 Cash Book cards picture same-to-same --}}
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Cash Book', 'subtitle' => 'Cash in / Cash out', 'chips' => [['all', 'All'], ['cashin', 'Cash In'], ['cashout', 'Cash Out'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($entries as $entry)
                <x-mobile-card :title="$entry->party_name" :subtitle="$entry->entry_type . ($entry->description ? ' • ' . $entry->description : '') . ' • ' . $entry->entry_date->format('d M Y')" :amount="'Rs ' . number_format($entry->debit ?: $entry->credit)" :pill="$entry->debit ? 'Cash In' : 'Cash Out'" pill-type="green" :status="$entry->debit ? 'cashin' : 'cashout'" :today="$entry->entry_date->isToday()">
                    <button class="pf-act pf-act-red" form="deleteRecord{{ $entry->id }}" onclick="return confirm('Ye entry delete karen?')">Delete</button>
                </x-mobile-card>
            @empty
                <div class="pf-empty">Abhi koi Cash Book entry save nahi hui.</div>
            @endforelse
        </div>
        @if ($entries->hasPages())<div class="mt-4">{{ $entries->links() }}</div>@endif
    </section>

    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
        <div class="overflow-auto">
            <table class="w-full text-xs min-w-[860px]">
                <thead><tr class="bg-navy-800 text-white text-left">
                    <th class="px-3 py-2 w-14 whitespace-nowrap">S.No</th><th class="px-3 py-2 whitespace-nowrap">Date</th>
                    <th class="px-3 py-2 whitespace-nowrap">Party / Naam</th><th class="px-3 py-2 whitespace-nowrap">Type</th>
                    <th class="px-3 py-2 text-right whitespace-nowrap">Debit (Aya)</th><th class="px-3 py-2 text-right whitespace-nowrap">Credit (Gaya)</th>
                    <th class="px-3 py-2 whitespace-nowrap">Description</th><th class="px-3 py-2 w-24"></th>
                </tr></thead>
                <tbody>
                    @forelse ($entries as $i => $entry)
                        <tr class="border-t border-slate-100">
                            <td class="px-3 py-2 whitespace-nowrap">{{ $entries->firstItem() + $i }}</td>
                            <td class="px-3 py-2 whitespace-nowrap font-bold">{{ $entry->entry_date->format('d-m-Y') }}</td>
                            <td class="px-3 py-2 font-bold text-navy-800 whitespace-nowrap">{{ $entry->party_name }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $entry->entry_type }}</td>
                            <td class="px-3 py-2 text-right font-bold text-emerald-700 whitespace-nowrap">{{ $entry->debit ? number_format($entry->debit, 0) : '—' }}</td>
                            <td class="px-3 py-2 text-right font-bold text-red-600 whitespace-nowrap">{{ $entry->credit ? number_format($entry->credit, 0) : '—' }}</td>
                            <td class="px-3 py-2 text-slate-500 whitespace-nowrap">{{ $entry->description }}</td>
                            <td class="px-3 py-2 whitespace-nowrap"><button form="deleteRecord{{ $entry->id }}" onclick="return confirm('Ye entry delete karen?')" class="px-3 py-1 rounded-lg bg-red-50 text-red-600 font-extrabold">Delete</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Abhi koi Cash Book entry save nahi hui.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($entries->hasPages())<div class="px-3 py-2 border-t border-slate-100">{{ $entries->links() }}</div>@endif
    </div>
    @foreach ($entries as $entry)
        <form id="deleteRecord{{ $entry->id }}" method="POST" action="{{ route('cash-book.destroy', $entry->id) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
</div>
@endsection
