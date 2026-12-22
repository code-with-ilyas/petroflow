@extends('layouts.print')

@section('title', 'Balance Sheet — Print')
@section('doc_title', 'Balance Sheet')
@section('doc_subtitle')
    As of <strong>{{ $asOfDate }}</strong>
@endsection

@section('content')
    <table class="w-full text-left text-xs border border-slate-200">
        <tbody class="divide-y divide-slate-200">
            <tr class="bg-slate-100"><td colspan="2" class="p-2 font-extrabold uppercase tracking-wide">Assets</td></tr>
            @foreach ($assetRows as $row)
                <tr>
                    <td class="p-2">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="font-extrabold">
                <td class="p-2">Total Assets</td>
                <td class="p-2 text-right">Rs. {{ number_format($assetTotal, 2) }}</td>
            </tr>
            <tr class="bg-slate-100"><td colspan="2" class="p-2 font-extrabold uppercase tracking-wide">Liabilities</td></tr>
            @foreach ($liabilityRows as $row)
                <tr>
                    <td class="p-2">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="font-bold">
                <td class="p-2">Total Liabilities</td>
                <td class="p-2 text-right">Rs. {{ number_format($liabilityTotal, 2) }}</td>
            </tr>
            <tr class="bg-slate-100"><td colspan="2" class="p-2 font-extrabold uppercase tracking-wide">Equity</td></tr>
            @foreach ($equityRows as $row)
                <tr>
                    <td class="p-2">{{ $row['account']->code }} — {{ $row['account']->name }}</td>
                    <td class="p-2 text-right">Rs. {{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
            <tr>
                <td class="p-2">Retained Earnings (profit to date)</td>
                <td class="p-2 text-right">Rs. {{ number_format($retainedEarnings, 2) }}</td>
            </tr>
            <tr class="font-extrabold">
                <td class="p-2">Total Liabilities + Equity</td>
                <td class="p-2 text-right">Rs. {{ number_format($liabilitiesAndEquity, 2) }}</td>
            </tr>
        </tbody>
    </table>
    <p class="text-[11px] text-slate-500 mt-2">Stock value at weighted-average cost: Rs. {{ number_format($stockValueAtAvgCost, 2) }}. {{ abs($difference) < 0.01 ? 'Balance sheet balances.' : 'Difference: Rs. ' . number_format($difference, 2) }}</p>
@endsection
