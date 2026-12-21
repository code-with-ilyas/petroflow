<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PSO Sales Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f2942; }
        h1 { color: #0b2545; margin-bottom: 4px; }
        .meta { color: #64748b; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #0b2545; color: #ffffff; }
        .right { text-align: right; }
        .total { font-weight: bold; background-color: #f1f5f9; }
    </style>
</head>
<body>
    <h1>{{ $tenant->name }} — Sales Report</h1>
    <div class="meta">Period: {{ $fromDate }} to {{ $toDate }} | Generated: {{ now()->format('d M Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>S.No</th>
                <th>Invoice</th>
                <th>Station</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Payment</th>
                <th class="right">Amount (Rs.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sales as $s)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $s->invoice_no }}</td>
                    <td>{{ $s->station->name }}</td>
                    <td>{{ $s->product->name }}</td>
                    <td>{{ number_format($s->quantity, 2) }} {{ $s->product->unit }}</td>
                    <td>{{ strtoupper($s->payment_method) }}</td>
                    <td class="right">{{ number_format($s->total_amount, 2) }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="6">Total Sales</td>
                <td class="right">Rs. {{ number_format($salesTotal, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
