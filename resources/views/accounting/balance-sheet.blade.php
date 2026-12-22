@extends('layouts.dashboard')

@section('title', 'Balance Sheet — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Balance Sheet</h2>
            <p class="text-xs sm:text-sm text-slate-500">Assets = Liabilities + Equity, from the journals. Inventory is carried at weighted-average cost.</p>
        </div>
        <div class="flex gap-2 text-xs font-bold">
            <a href="{{ route('accounting.balance-sheet.print', request()->query()) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white">Print</a>
            <a href="{{ route('accounting.balance-sheet.pdf', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white">PDF</a>
            <a href="{{ route('accounting.balance-sheet.xlsx', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white">Excel</a>
        </div>
    </div>

    <form method="GET" action="{{ route('accounting.balance-sheet') }}" class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4 flex flex-wrap gap-3 text-xs">
        <label class="flex items-center gap-2 text-slate-500 font-semibold">As of
            <input type="date" name="as_of_date" value="{{ $asOfDate }}" class="px-3 py-2 rounded-xl border border-slate-300" onchange="this.form.submit()">
        </label>
        <span class="flex items-center font-bold {{ abs($difference) < 0.01 ? 'text-emerald-600' : 'text-red-600' }}">
            {{ abs($difference) < 0.01 ? '✓ Balanced' : 'Difference: Rs. ' . number_format($difference, 2) }}
        </span>
        <span class="flex items-center text-slate-500">Stock value at average cost: <strong class="text-navy-800 ml-1">Rs. {{ number_format($stockValueAtAvgCost, 2) }}</strong></span>
    </form>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
            <table class="w-full text-left text-xs">
                <tbody class="divide-y divide-slate-100">
                    <tr class="bg-slate-50"><td colspan="2" class="px-4 py-3 font-extrabold text-navy-800 uppercase tracking-wide">Assets</td></tr>
                    @foreach ($assetRows as $row)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-600">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rs. {{ number_format($row['balance'], 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-emerald-50 font-extrabold">
                        <td class="px-4 py-3 text-navy-800">Total Assets</td>
                        <td class="px-4 py-3 text-right text-emerald-700">Rs. {{ number_format($assetTotal, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
            <table class="w-full text-left text-xs">
                <tbody class="divide-y divide-slate-100">
                    <tr class="bg-slate-50"><td colspan="2" class="px-4 py-3 font-extrabold text-navy-800 uppercase tracking-wide">Liabilities</td></tr>
                    @foreach ($liabilityRows as $row)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-600">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rs. {{ number_format($row['balance'], 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="font-extrabold text-navy-800">
                        <td class="px-4 py-2.5">Total Liabilities</td>
                        <td class="px-4 py-2.5 text-right">Rs. {{ number_format($liabilityTotal, 2) }}</td>
                    </tr>
                    <tr class="bg-slate-50"><td colspan="2" class="px-4 py-3 font-extrabold text-navy-800 uppercase tracking-wide">Equity</td></tr>
                    @foreach ($equityRows as $row)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-600">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rs. {{ number_format($row['balance'], 2) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">Retained Earnings (profit to date)</td>
                        <td class="px-4 py-2.5 text-right font-semibold">Rs. {{ number_format($retainedEarnings, 2) }}</td>
                    </tr>
                    <tr class="bg-emerald-50 font-extrabold">
                        <td class="px-4 py-3 text-navy-800">Total Liabilities + Equity</td>
                        <td class="px-4 py-3 text-right text-emerald-700">Rs. {{ number_format($liabilitiesAndEquity, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
