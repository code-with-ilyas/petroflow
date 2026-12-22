@extends('layouts.dashboard')

@section('title', 'Profit & Loss — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Profit &amp; Loss</h2>
            <p class="text-xs sm:text-sm text-slate-500">Revenue − Cost of Goods Sold (weighted-average cost) − Expenses, straight from the journals.</p>
        </div>
        <div class="flex gap-2 text-xs font-bold">
            <a href="{{ route('accounting.profit-loss.print', request()->query()) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white">Print</a>
            <a href="{{ route('accounting.profit-loss.pdf', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white">PDF</a>
            <a href="{{ route('accounting.profit-loss.csv', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">CSV</a>
            <a href="{{ route('accounting.profit-loss.xlsx', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white">Excel</a>
        </div>
    </div>

    <form method="GET" action="{{ route('accounting.profit-loss') }}" class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4 flex flex-wrap gap-3 text-xs">
        <label class="flex items-center gap-2 text-slate-500 font-semibold">From
            <input type="date" name="from_date" value="{{ $fromDate }}" class="px-3 py-2 rounded-xl border border-slate-300" onchange="this.form.submit()">
        </label>
        <label class="flex items-center gap-2 text-slate-500 font-semibold">To
            <input type="date" name="to_date" value="{{ $toDate }}" class="px-3 py-2 rounded-xl border border-slate-300" onchange="this.form.submit()">
        </label>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Total Revenue</div>
            <div class="text-xl font-extrabold text-emerald-600 mt-1">Rs. {{ number_format($revenueTotal, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Cost of Goods Sold</div>
            <div class="text-xl font-extrabold text-red-600 mt-1">Rs. {{ number_format($cogsTotal, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Gross Profit</div>
            <div class="text-xl font-extrabold text-navy-800 mt-1">Rs. {{ number_format($grossProfit, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="text-xs font-bold text-slate-500">Net Profit</div>
            <div class="text-xl font-extrabold {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-red-600' }} mt-1">Rs. {{ number_format($netProfit, 2) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
        <table class="w-full text-left text-xs">
            <tbody class="divide-y divide-slate-100">
                <tr class="bg-slate-50"><td colspan="2" class="px-4 py-3 font-extrabold text-navy-800 uppercase tracking-wide">Revenue</td></tr>
                @foreach ($revenueRows as $row)
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold">Rs. {{ number_format($row['balance'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="font-extrabold text-navy-800">
                    <td class="px-4 py-2.5">Total Revenue</td>
                    <td class="px-4 py-2.5 text-right">Rs. {{ number_format($revenueTotal, 2) }}</td>
                </tr>

                <tr class="bg-slate-50"><td colspan="2" class="px-4 py-3 font-extrabold text-navy-800 uppercase tracking-wide">Cost of Goods Sold</td></tr>
                @foreach ($cogsRows as $row)
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold text-red-600">Rs. {{ number_format($row['balance'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="font-extrabold text-navy-800">
                    <td class="px-4 py-2.5">Gross Profit</td>
                    <td class="px-4 py-2.5 text-right">Rs. {{ number_format($grossProfit, 2) }}</td>
                </tr>

                <tr class="bg-slate-50"><td colspan="2" class="px-4 py-3 font-extrabold text-navy-800 uppercase tracking-wide">Operating Expenses</td></tr>
                @foreach ($expenseRows as $row)
                    <tr>
                        <td class="px-4 py-2.5 text-slate-600">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold text-red-600">Rs. {{ number_format($row['balance'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="font-extrabold text-navy-800">
                    <td class="px-4 py-2.5">Total Expenses</td>
                    <td class="px-4 py-2.5 text-right">Rs. {{ number_format($expenseTotal, 2) }}</td>
                </tr>
                <tr class="{{ $netProfit >= 0 ? 'bg-emerald-50' : 'bg-red-50' }} font-extrabold">
                    <td class="px-4 py-3 text-navy-800">Net Profit</td>
                    <td class="px-4 py-3 text-right {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-red-700' }}">Rs. {{ number_format($netProfit, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
