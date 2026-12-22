@extends('layouts.print')

@section('title', 'Profit & Loss — Print')
@section('doc_title', 'Profit & Loss Statement')
@section('doc_subtitle')
    Period: <strong>{{ $fromDate }}</strong> to <strong>{{ $toDate }}</strong>
@endsection

@section('content')
    <table class="w-full text-left text-xs border border-slate-200">
        <tbody class="divide-y divide-slate-200">
            <tr class="bg-slate-100"><td colspan="2" class="p-2 font-extrabold uppercase tracking-wide">Revenue</td></tr>
            @foreach ($revenueRows as $row)
                <tr>
                    <td class="p-2">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="font-bold">
                <td class="p-2">Total Revenue</td>
                <td class="p-2 text-right">Rs. {{ number_format($revenueTotal, 2) }}</td>
            </tr>
            <tr class="bg-slate-100"><td colspan="2" class="p-2 font-extrabold uppercase tracking-wide">Cost of Goods Sold</td></tr>
            @foreach ($cogsRows as $row)
                <tr>
                    <td class="p-2">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="font-bold">
                <td class="p-2">Gross Profit</td>
                <td class="p-2 text-right">Rs. {{ number_format($grossProfit, 2) }}</td>
            </tr>
            <tr class="bg-slate-100"><td colspan="2" class="p-2 font-extrabold uppercase tracking-wide">Operating Expenses</td></tr>
            @foreach ($expenseRows as $row)
                <tr>
                    <td class="p-2">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="font-bold">
                <td class="p-2">Total Expenses</td>
                <td class="p-2 text-right">Rs. {{ number_format($expenseTotal, 2) }}</td>
            </tr>
            <tr class="bg-slate-100 font-extrabold text-sm">
                <td class="p-2">Net Profit</td>
                <td class="p-2 text-right">Rs. {{ number_format($netProfit, 2) }}</td>
            </tr>
        </tbody>
    </table>
@endsection
