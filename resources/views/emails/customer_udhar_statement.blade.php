<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Udhar Khata Statement</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0f2942; background-color: #f4f7fa; padding: 24px;">
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 24px; border: 1px solid #e2e8f0;">
        <h2 style="color: #0b2545; margin-top: 0;">{{ $customer->station->name }} — Udhar Khata Statement</h2>
        <p style="font-size: 14px; color: #475569;">
            Dear <strong>{{ $customer->name }}</strong> ({{ $customer->vehicle_no ?? 'Account' }}),<br>
            Here is your latest credit (Udhar) summary as of {{ now()->format('d M Y') }}:
        </p>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin: 16px 0;">
            <div style="font-size: 13px; color: #64748b;">Total Outstanding Udhar Balance:</div>
            <div style="font-size: 22px; font-weight: bold; color: #00a859;">Rs. {{ number_format($customer->balance, 2) }}</div>
            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">Credit Limit: Rs. {{ number_format($customer->credit_limit, 2) }}</div>
        </div>

        @if ($creditSales->isNotEmpty())
            <h4 style="color: #0b2545; margin-bottom: 8px;">Recent Credit Fuel Purchases</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                <thead>
                    <tr style="background: #0b2545; color: #ffffff;">
                        <th style="padding: 6px; text-align: left;">Date</th>
                        <th style="padding: 6px; text-align: left;">Product</th>
                        <th style="padding: 6px; text-align: left;">Qty</th>
                        <th style="padding: 6px; text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($creditSales as $sale)
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 6px;">{{ $sale->sold_at->format('d M Y') }}</td>
                            <td style="padding: 6px;">{{ $sale->product->name }}</td>
                            <td style="padding: 6px;">{{ number_format($sale->quantity, 2) }} {{ $sale->product->unit }}</td>
                            <td style="padding: 6px; text-align: right;">Rs. {{ number_format($sale->total_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p style="font-size: 12px; color: #64748b; margin-top: 20px;">
            Thank you for your business!<br>
            <strong>{{ $customer->station->name }}</strong>
        </p>
    </div>
</body>
</html>
