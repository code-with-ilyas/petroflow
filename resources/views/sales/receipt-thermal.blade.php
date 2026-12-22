<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
@php
    $site = \App\Models\SiteSetting::branding($sale->tenant_id);
    $brand = trim(($site['brand_name'] ?? ($sale->tenant->name ?? 'Petrol Pump')) . ' ' . ($site['brand_accent'] ?? ''));
    $tagline = $site['footer_tagline'] ?? $site['brand_tagline'] ?? 'Fueling a Better Tomorrow';
    $customerName = $sale->customer?->name ?? ($sale->customer_name ?: 'Walk-in Customer');
    $isCredit = $sale->payment_method === 'credit';
    $invoiceItems = $invoiceItems ?? collect([$sale]);
    $grandTotal = (float) $invoiceItems->sum('total_amount');
    $discountTotal = (float) $invoiceItems->sum('discount_amount');
    $subtotal = $grandTotal + $discountTotal;
    $received = $sale->received_amount !== null ? (float) $sale->received_amount : ($isCredit ? 0 : $grandTotal);
    $change = max($received - $grandTotal, 0);
    $due = $isCredit ? $grandTotal : max($grandTotal - $received, 0);
@endphp
<title>Receipt {{ $sale->invoice_no }}</title>
<style>
    @page { size: 80mm auto; margin: 3mm; }
    * { box-sizing: border-box; }
    body { margin:0; background:#e5e7eb; font-family:'Courier New',monospace; color:#111; }
    .receipt { width:72mm; margin:10px auto; background:#fff; padding:4mm 3mm; font-size:12px; line-height:1.45; }
    .center{text-align:center}.bold{font-weight:700}.big{font-size:17px}.small{font-size:10.5px}
    .dash{border-top:1px dashed #111;margin:7px 0}.solid{border-top:2px solid #111;margin:7px 0}
    table{width:100%;border-collapse:collapse}th,td{padding:2px 0;vertical-align:top}
    th{text-align:left;border-bottom:1px dashed #111}.r{text-align:right}.item{word-break:break-word}
    .row{display:flex;justify-content:space-between;gap:8px}.row span:last-child{text-align:right;white-space:nowrap}
    .no-print{width:72mm;margin:10px auto;display:flex;gap:8px}.no-print button{flex:1;padding:10px;font-weight:700;cursor:pointer}
    @media print{body{background:#fff}.receipt{margin:0;width:72mm;padding:0}.no-print{display:none!important}}
</style>
</head>
<body>
<div class="no-print"><button onclick="window.print()">Print Receipt</button><button onclick="window.close()">Close</button></div>
<div class="receipt">
    <div class="center">
        <div class="bold big">{{ $brand }}</div>
        <div class="bold">{{ $sale->station?->name }}</div>
        @if(!empty($site['business_address']))<div class="small">{{ $site['business_address'] }}</div>@endif
        @if(!empty($site['support_phone']))<div class="small">Phone: {{ $site['support_phone'] }}</div>@endif
        <div class="bold">SALE RECEIPT</div>
        @if($sale->status !== 'completed')<div class="bold">*** REVERSED ***</div>@endif
    </div>
    <div class="dash"></div>
    <div class="row"><span>Invoice</span><span class="bold">{{ $sale->invoice_no }}</span></div>
    <div class="row"><span>Date</span><span>{{ $sale->sold_at?->format('d-m-Y h:i A') }}</span></div>
    <div class="row"><span>Customer</span><span>{{ $customerName }}</span></div>
    <div class="row"><span>Payment</span><span>{{ strtoupper(str_replace('_',' ',$sale->payment_method)) }}</span></div>
    <div class="row"><span>Sold By</span><span>{{ $sale->creator?->name ?? 'Staff' }}</span></div>
    <div class="dash"></div>
    <div class="row bold"><span>Item</span><span>Amount</span></div>
    @foreach($invoiceItems as $item)
        <div class="bold item">{{ $item->product?->name ?? '—' }}</div>
        <div class="row"><span>&nbsp;&nbsp;{{ number_format((float)$item->quantity,2) }} {{ $item->product?->unit }} x {{ number_format((float)$item->unit_price,2) }}</span><span class="bold">Rs. {{ number_format((float)$item->quantity*(float)$item->unit_price,2) }}</span></div>
    @endforeach
    <div class="dash"></div>
    <div class="row"><span>Subtotal</span><span>Rs. {{ number_format($subtotal,2) }}</span></div>
    @if($discountTotal>0)<div class="row"><span>Discount</span><span>- Rs. {{ number_format($discountTotal,2) }}</span></div>@endif
    <div class="solid"></div>
    <div class="row bold" style="font-size:15px"><span>GRAND TOTAL</span><span>Rs. {{ number_format($grandTotal,2) }}</span></div>
    <div class="row"><span>Received</span><span>Rs. {{ number_format($received,2) }}</span></div>
    @if($change>0)<div class="row"><span>Change</span><span>Rs. {{ number_format($change,2) }}</span></div>@endif
    @if($due>0)<div class="row bold"><span>Due / Udhar</span><span>Rs. {{ number_format($due,2) }}</span></div>@endif
    @if($isCredit && $sale->customer)<div class="row"><span>Total Baqaya</span><span>Rs. {{ number_format((float)$sale->customer->balance,2) }}</span></div>@endif
    <div class="dash"></div>
    <div class="center">
        <div>Shukriya! Aap ki khidmat hamari pehchan hai.</div>
        <div class="bold">{{ $tagline }}</div>
        <div class="small">Computer generated receipt</div>
    </div>
</div>
<script>
window.addEventListener('afterprint',()=>window.close());
window.addEventListener('load',()=>{if(new URLSearchParams(location.search).get('auto')==='1')setTimeout(()=>window.print(),300);});
</script>
</body>
</html>
