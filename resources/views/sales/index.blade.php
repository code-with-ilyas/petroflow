@extends('layouts.dashboard')
@section('title', 'POS Sale — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))
@section('hide_sidebar', '1')
@section('content')
<style>
/* POS fit-screen: 1366x768 par bhi 4 cards/line + pura Current Sale card (print row samet) visible, page no-scroll */
header { min-height: 54px !important; padding-top: .35rem !important; padding-bottom: .35rem !important; }
main { padding: .6rem .75rem !important; }
#posPage { gap: .55rem !important; }
#posSearch { padding-top: .5rem !important; padding-bottom: .5rem !important; }
.pos-chip { padding: .45rem .9rem !important; }
.pos-card .pos-img { height: 46px !important; }
.pos-card .pos-img span { font-size: 1.5rem !important; }
.pos-card .pos-body { padding: .45rem .5rem .35rem !important; }
.pos-card .pos-quickrow { padding: 0 .5rem .5rem !important; gap: .3rem !important; }
.pos-quick { padding-top: .32rem !important; padding-bottom: .32rem !important; }
#posCart { padding: .8rem .9rem !important; }
#posForm { margin-top: .5rem !important; gap: .5rem !important; }
#cartItems { flex: 1 1 auto !important; min-height: 38px !important; max-height: none !important; }
#cartEmpty { padding: .7rem !important; }
#posCustomer, #posForm .pos-addcust { padding-top: .5rem !important; padding-bottom: .5rem !important; }
.pos-pay { padding-top: .42rem !important; padding-bottom: .42rem !important; }
#posSave { padding-top: .65rem !important; padding-bottom: .65rem !important; }
.pos-printrow > * { padding-top: .55rem !important; padding-bottom: .55rem !important; }

/* Cart bara: products area mahdood, cart items 6-8 saaf visible bina scroll */
#posCart h3 { font-size: 1rem !important; }
#posForm { gap: .38rem !important; margin-top: .35rem !important; }
#cartItems { space-y: 0 !important; }
#cartItems > div { margin-bottom: .25rem !important; }
.cart-row { padding: .38rem .55rem !important; border-radius: .65rem !important; }
.cart-row .cart-name { font-size: .82rem !important; line-height: 1.15 !important; }
.cart-row .cart-sub { font-size: .68rem !important; line-height: 1.15 !important; }
.cart-row button { width: 1.45rem !important; height: 1.45rem !important; }
.cart-row input { width: 2.9rem !important; font-size: .82rem !important; }
#posCart label.font-extrabold { display: none !important; }
#posCustomer, #posForm .pos-addcust { padding-top: .42rem !important; padding-bottom: .42rem !important; }
.pos-totals > * { margin-top: .22rem !important; }
#posCart .grid-cols-3 > div { padding-top: .32rem !important; padding-bottom: .32rem !important; }
header { min-height: 46px !important; }
.cart-row { padding-top: .3rem !important; padding-bottom: .3rem !important; }
.pos-totals input { padding-top: .25rem !important; padding-bottom: .25rem !important; }
.pos-totals .border-t { padding-top: .35rem !important; } 
.pos-pay { padding-top: .36rem !important; padding-bottom: .36rem !important; }
#posSave { padding-top: .55rem !important; padding-bottom: .55rem !important; }
.pos-printrow > * { padding-top: .48rem !important; padding-bottom: .48rem !important; }

/* Half/Half: aadha page products, aadha page cart — cart me 10+ items bina scroll */
#posProducts { display:flex; flex-direction:column; min-height:0; }
#posHeader { flex-direction:column !important; align-items:stretch !important; gap:.45rem !important; margin-bottom:.55rem; }
#posSearch { width:100% !important; }
#posChips { flex-wrap:wrap; }
.pos-chip { padding:.38rem .8rem !important; }
.pos-card .pos-img { height:40px !important; }
.pos-card .pos-body { padding:.35rem .3rem .25rem !important; }
.pos-card .pos-body .font-extrabold { font-size:.78rem !important; }
.pos-card .pos-quickrow { padding:0 .35rem .4rem !important; gap:.25rem !important; }
.pos-quick { font-size:10px !important; padding-left:0 !important; padding-right:0 !important; }
#cartItems > div { margin-bottom:.18rem !important; }
.cart-row { padding:.16rem .5rem !important; }
.cart-row button { width:1.3rem !important; height:1.3rem !important; }
.cart-row .cart-name { font-size:.8rem !important; }
#posCart { padding:.65rem .8rem !important; }
#posForm { gap:.32rem !important; }

/* 10+ cart items: rows aur fixed hisse mazeed compact */
header { min-height: 40px !important; }
main { padding-top:.45rem !important; padding-bottom:.45rem !important; }
.cart-row { padding:.1rem .5rem !important; }
.cart-row button { width:1.15rem !important; height:1.15rem !important; font-size:.7rem !important; }
.cart-row .cart-name { font-size:.78rem !important; }
#cartItems > div { margin-bottom:.14rem !important; }
#posCart { padding:.55rem .75rem !important; }
#posCustomer, #posForm .pos-addcust { padding-top:.36rem !important; padding-bottom:.36rem !important; }
.pos-pay { padding-top:.3rem !important; padding-bottom:.3rem !important; }
#posCart .grid-cols-3 > div { padding-top:.22rem !important; padding-bottom:.22rem !important; }
#posSave { padding-top:.48rem !important; padding-bottom:.48rem !important; }
.pos-printrow > * { padding-top:.42rem !important; padding-bottom:.42rem !important; }
#posForm { gap:.28rem !important; }
@media (min-width: 768px) {
  #posLayout { display: grid !important; grid-template-columns: minmax(0,1fr) minmax(0,1fr) !important; gap: .75rem !important; }
  #posGrid { grid-template-columns: repeat(5, minmax(0,1fr)) !important; gap: .5rem !important; }
  #posCart { max-height: none !important; height: 100%; }
}
@media (max-width: 767px) {
  #posForm { gap: .5rem; }
  #posSave { padding-top: .8rem; padding-bottom: .8rem; }
}

/* Header/cards adjust: chips search ke side by side, 4 cards/row (Add clear), cart untouched */
#posHeader { flex-direction:row !important; align-items:center !important; gap:.5rem !important; }
#posSearch { flex:1 1 auto !important; width:auto !important; min-width:110px !important; }
#posChips { flex-wrap:nowrap !important; flex-shrink:0; }
.pos-chip { padding:.42rem .7rem !important; font-size:11px !important; white-space:nowrap !important; }
.pos-card .pos-img { height:52px !important; }
.pos-card .pos-body { padding:.45rem .4rem .3rem !important; }
.pos-card .pos-body .font-extrabold { font-size:.84rem !important; }
.pos-card .pos-quickrow { padding:0 .45rem .5rem !important; gap:.35rem !important; }
.pos-card .pos-quickrow { grid-template-columns:1fr 1fr 1fr 1.5fr !important; }
.pos-quick { font-size:11px !important; padding-top:.42rem !important; padding-bottom:.42rem !important; white-space:nowrap !important; }
@media (min-width: 768px) {
  #posGrid { grid-template-columns: repeat(4, minmax(0,1fr)) !important; gap: .6rem !important; }
}
.pos-dd { position:absolute; left:0; right:0; top:calc(100% + 4px); z-index:80; background:#fff; border:1px solid #cbd5e1; border-radius:.85rem; box-shadow:0 18px 40px rgba(15,42,74,.22); max-height:264px; overflow-y:auto; padding:.3rem; }
.pos-dd-item { display:flex; align-items:center; justify-content:space-between; gap:.6rem; width:100%; text-align:left; padding:.5rem .65rem; border-radius:.6rem; cursor:pointer; }
.pos-dd-item:hover, .pos-dd-item.active { background:#ecfdf5; }
.pos-dd-item .dd-name { font-weight:800; color:#0f172a; font-size:12px; }
.pos-dd-item .dd-sub { color:#64748b; font-size:11px; font-weight:600; }
.pos-dd-item .dd-price { color:#059669; font-weight:800; font-size:12px; white-space:nowrap; }
.pos-dd-empty { padding:.6rem .65rem; color:#64748b; font-size:12px; font-weight:700; }
#posCustomerSearch { padding-top:.36rem !important; padding-bottom:.36rem !important; }
@media (max-width: 767px) {
  #posHeader { flex-wrap:wrap !important; }
  #posChips { flex-wrap:wrap !important; }
}

/* ===== Mobile POS (zyada tar mobile use): bottom cart bar + bottom sheet, desktop unchanged ===== */
#posMobileBar, #posSheetOverlay, #posCartClose { display:none; }
@media (max-width: 767px) {
  html, body { overflow-x:hidden !important; }
  header { min-height:52px !important; padding:.45rem .7rem !important; gap:.5rem !important; }
  header h1 { font-size:15px !important; }
  header a[href*="dashboard"] { padding:.3rem .8rem .3rem .3rem !important; font-size:11px !important; }
  #userDropdownWrapper button { padding:.25rem !important; }
  #userDropdownWrapper svg { display:none !important; }
  main { padding:.55rem .6rem 0 !important; }
  /* Products scroll: height chain barqarar rakho warna grid main ke overflow-hidden me cut ho jata hai aur sirf pehli row dikhti hai */
  #posPage, #posLayout { display:flex !important; flex-direction:column !important; flex:1 1 auto !important; min-height:0 !important; }
  #posProducts { display:flex !important; flex-direction:column !important; flex:1 1 auto !important; min-height:0 !important; padding-right:0 !important; }
  #posGridWrap { flex:1 1 auto !important; min-height:0 !important; overflow-y:auto !important; -webkit-overflow-scrolling:touch; overscroll-behavior:contain; padding-right:0 !important; padding-bottom:calc(98px + env(safe-area-inset-bottom)) !important; }
  #posHeader { position:sticky !important; top:0; z-index:40; background:#f8fafc; padding:.35rem 0 .5rem; margin-bottom:.45rem; flex-direction:column !important; align-items:stretch !important; gap:.45rem !important; }
  #posSearch { width:100% !important; min-height:48px; font-size:16px !important; border-radius:14px !important; background:#fff !important; box-shadow:0 2px 10px rgba(15,42,74,.06); }
  #posChips { flex-wrap:nowrap !important; overflow-x:auto; scrollbar-width:none; padding-bottom:2px; }
  #posChips::-webkit-scrollbar { display:none; }
  .pos-chip { min-height:40px; padding:.5rem 1rem !important; font-size:12px !important; flex-shrink:0; }
  #posStation { min-height:44px; font-size:16px !important; width:100%; }
  #posGrid { grid-template-columns:repeat(2,minmax(0,1fr)) !important; gap:.6rem !important; }
  .pos-card { border-radius:18px !important; box-shadow:0 3px 12px rgba(15,42,74,.07); }
  .pos-card .pos-img { height:76px !important; margin:.45rem .45rem 0 !important; width:calc(100% - .9rem) !important; border-radius:13px !important; }
  .pos-card .pos-img span { font-size:2.1rem !important; }
  .pos-card .pos-body { padding:.5rem .45rem .35rem !important; }
  .pos-card .pos-body .font-extrabold { font-size:.9rem !important; }
  .pos-card .pos-quickrow { padding:0 .45rem .55rem !important; gap:.35rem !important; }
  .pos-quick { min-height:42px; font-size:12px !important; border-radius:10px !important; }
  .pos-dd { max-height:46dvh; }
  .pos-dd-item { min-height:52px; padding:.65rem .7rem; }
  .pos-dd-item .dd-name { font-size:14px; }
  .pos-dd-item .dd-sub, .pos-dd-item .dd-price { font-size:12px; }
  /* Bottom cart bar */
  #posMobileBar { display:flex; align-items:center; gap:.6rem; position:fixed; left:.6rem; right:.6rem; bottom:calc(.6rem + env(safe-area-inset-bottom)); z-index:70;
    background:linear-gradient(135deg,#0f2a4a,#065f46); color:#fff; border-radius:20px; padding:.65rem .7rem .65rem 1rem;
    box-shadow:0 16px 38px rgba(15,42,74,.38); }
  #posMobileBar .bar-count { display:inline-flex; align-items:center; justify-content:center; min-width:26px; height:26px; padding:0 7px; border-radius:999px; background:#f59e0b; color:#111827; font-size:13px; font-weight:900; }
  #posMobileBar .bar-total { font-size:17px; font-weight:900; line-height:1.1; white-space:nowrap; }
  #posMobileBar .bar-label { font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#a7f3d0; }
  #posViewCart { flex:1; min-height:50px; border-radius:14px; background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.35); color:#fff; font-size:14px; font-weight:900; }
  #posBarSave { min-height:50px; padding:0 1.05rem; border-radius:14px; background:#10b981; color:#fff; font-size:14px; font-weight:900; box-shadow:0 8px 20px rgba(16,185,129,.45); }
  /* Cart bottom sheet */
  #posSheetOverlay { display:block; position:fixed; inset:0; z-index:84; background:rgba(8,25,47,.55); backdrop-filter:blur(2px); opacity:0; pointer-events:none; transition:opacity .25s ease; }
  #posSheetOverlay.open { opacity:1; pointer-events:auto; }
  #posCart { position:fixed !important; left:0; right:0; bottom:0; z-index:86; height:96dvh; max-height:96dvh !important;
    border-radius:26px 26px 0 0 !important; border:none !important; padding:.55rem 1rem calc(.8rem + env(safe-area-inset-bottom)) !important;
    transform:translateY(106%); transition:transform .32s cubic-bezier(.32,.72,.24,1); box-shadow:0 -18px 50px rgba(8,25,47,.35); }
  #posCart.open { transform:translateY(0); }
  #posCart::before { content:''; display:block; width:46px; height:5px; border-radius:999px; background:#cbd5e1; margin:0 auto .55rem; }
  #posCart h3 { font-size:1.1rem !important; }
  #posCartClose { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; border-radius:12px; background:#f1f5f9; color:#0f172a; font-size:17px; font-weight:900; }
  #posForm { gap:.42rem !important; margin-top:.4rem !important; font-size:13px !important; overflow-y:auto; }
  #posCustomerSearch { min-height:46px; font-size:16px !important; border-radius:14px !important; }
  #posForm .pos-addcust { min-height:46px; padding:0 .8rem !important; border-radius:14px !important; font-size:12px; }
  #cartItems { flex:1 1 auto !important; min-height:64px !important; overflow-y:auto !important; -webkit-overflow-scrolling:touch; }
  #cartItems > div { margin-bottom:.4rem !important; }
  .cart-row { padding:.38rem .6rem !important; border-radius:14px !important; }
  .cart-row .cart-name { font-size:.92rem !important; }
  .cart-row .cart-sub { font-size:.75rem !important; }
  .cart-row button { width:2.15rem !important; height:2.15rem !important; font-size:1rem !important; border-radius:10px !important; }
  .cart-row input { width:3.4rem !important; font-size:16px !important; }
  .pos-totals input { min-height:42px; font-size:16px !important; width:6rem !important; }
  .pos-pay { min-height:44px; font-size:13px !important; border-radius:13px !important; padding:.6rem 0 !important; }
  #posCart .grid-cols-3 > div { padding:.55rem .3rem !important; border-radius:14px !important; }
  #posReceived { font-size:16px !important; min-height:30px; }
  #posSave { min-height:50px; font-size:16px !important; border-radius:16px !important; padding:.8rem 0 !important; }
  .pos-printrow { gap:.5rem !important; }
  .pos-printrow > * { min-height:44px; display:flex; align-items:center; justify-content:center; font-size:12px !important; border-radius:14px !important; padding:.6rem .2rem !important; }
  #posToast { bottom:calc(96px + env(safe-area-inset-bottom)) !important; max-width:92vw; text-align:center; }
  #quickCustomer > form { max-height:92dvh; overflow-y:auto; border-radius:24px !important; }
  #quickCustomer input { min-height:48px; font-size:16px !important; }
  #quickCustomer button { min-height:50px; font-size:14px; }
  #invoiceDialog > div { border-radius:24px !important; }
  #invoiceDialog a, #invoiceDialog button { min-height:52px; display:flex; align-items:center; justify-content:center; font-size:13px !important; }

  /* Layout ki mobile grid-1fr rule POS par override: 3 boxes + print row ek line me */
  #posCart .grid-cols-3 { grid-template-columns:repeat(3,minmax(0,1fr)) !important; }
  .pos-printrow { grid-template-columns:repeat(3,minmax(0,1fr)) !important; }
  #posHeader > div { width:100% !important; min-width:0 !important; }
  #posSearch { box-sizing:border-box !important; }
  #posCart .grid-cols-3 > div { min-width:0; }
  #posReceived { width:100% !important; }
}
</style>
@php
    $stationName = $stations->first()?->name ?? auth()->user()->tenant->name;
    $catLabels = ['petrol'=>'Petrol','diesel'=>'Diesel','cng'=>'CNG','lubricant'=>'Lubricants','engine_oil'=>'Engine Oil','other'=>'Other'];
    $cats = $products->pluck('category')->unique()->values();
@endphp
<div id="posPage" class="flex flex-col flex-1 min-h-0 gap-3">
@if (session('receipt_id'))
    <div id="invoiceDialog" class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-navy-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-6 text-center space-y-4">
            <div class="text-4xl">✅</div>
            <h3 class="text-lg font-extrabold text-navy-800">Sale Record Ho Gayi</h3>
            <p class="text-xs text-slate-500">Receipt print karen ya POS par wapas ja kar agli sale banayen.</p>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('sales.receipt', session('receipt_id')) }}?auto=1&paper=thermal" target="_blank" onclick="document.getElementById('invoiceDialog').remove()" class="px-4 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold">Print Receipt</a>
                <a href="{{ route('sales.receipt', session('receipt_id')) }}?auto=1" target="_blank" onclick="document.getElementById('invoiceDialog').remove()" class="px-4 py-3 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-extrabold">A4 Invoice</a>
            </div>
            <button type="button" onclick="document.getElementById('invoiceDialog').remove()" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-xs font-extrabold text-navy-800">New Sale (POS)</button>
        </div>
    </div>
@endif

<div id="posLayout" class="flex flex-col gap-3 flex-1 min-h-0">
    <section id="posProducts" class="min-w-0 min-h-0 flex-1 pr-1">
<div id="posHeader" class="shrink-0 flex flex-col lg:flex-row lg:items-center gap-2.5">
    <div class="relative flex-1 min-w-0 flex">
        <input id="posSearch" type="search" autocomplete="off" placeholder="🔍 Product search karen..." class="w-full flex-1 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
        <div id="posSearchList" class="pos-dd hidden"></div>
    </div>
    @if ($stations->count() > 1)
        <select id="posStation" data-no-search class="px-3 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold">
            @foreach ($stations as $st)<option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>@endforeach
        </select>
    @endif
    <div class="flex flex-wrap gap-2" id="posChips">
        <button type="button" data-cat="all" class="pos-chip px-4 py-2 rounded-full text-xs font-extrabold bg-emerald-600 text-white">All Items</button>
        @foreach ($cats as $cat)
            <button type="button" data-cat="{{ $cat }}" class="pos-chip px-4 py-2 rounded-full text-xs font-extrabold bg-slate-100 text-slate-800">{{ $catLabels[$cat] ?? ucfirst($cat) }}</button>
        @endforeach
    </div>
</div>

<div id="posGridWrap" class="flex-1 min-h-0 overflow-y-auto pr-1">
        <div id="posGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3.5">
            @forelse ($products as $p)
                @php $isFuel = in_array($p->category, ['petrol','diesel','cng'], true); @endphp
                <article class="pos-card min-w-0 bg-white rounded-2xl border border-slate-200 overflow-hidden" data-station="{{ $p->station_id }}" data-cat="{{ $p->category }}" data-search="{{ strtolower($p->name.' '.$p->category.' '.$p->station->name) }}">
                    <button type="button" class="pos-add block w-full text-left" data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $p->selling_price }}" data-unit="{{ $p->unit }}" data-stock="{{ $p->current_stock }}" data-station="{{ $p->station_id }}">
                        @if ($p->image_path)
                            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" class="pos-img m-2 mb-0 w-[calc(100%-1rem)] rounded-xl h-[62px] object-cover">
                        @else
                            @php
                                $palettes = [['from-emerald-400','to-emerald-600','⛽'],['from-amber-600','to-amber-800','🛢️'],['from-red-400','to-red-600','🔥'],['from-blue-400','to-blue-600','🧴'],['from-indigo-500','to-blue-700','🛢️'],['from-cyan-400','to-sky-600','💧'],['from-violet-500','to-purple-600','🧪'],['from-slate-500','to-slate-700','⚙️'],['from-teal-500','to-teal-700','🔩'],['from-fuchsia-500','to-purple-600','🔧']];
                                $pal = $p->category==='petrol' ? $palettes[0] : ($p->category==='diesel' ? $palettes[1] : ($p->category==='cng' ? $palettes[3] : $palettes[abs(crc32($p->name)) % count($palettes)]));
                            @endphp
                            <div class="pos-img m-2 mb-0 rounded-xl h-[62px] bg-gradient-to-br {{ $pal[0] }} {{ $pal[1] }} flex items-center justify-center text-white">
                                <span class="text-5xl drop-shadow">{{ $pal[2] }}</span>
                            </div>
                        @endif
                        <div class="pos-body p-3 text-center">
                            <div class="font-extrabold text-sm text-slate-900 leading-tight break-words">{{ $p->name }}</div>
                            <div class="mt-1 text-sm font-extrabold text-emerald-600">Rs {{ number_format($p->selling_price,2) }}<span class="text-[11px]"> / {{ $p->unit }}</span></div>
                            <div class="text-[11px] font-semibold text-slate-400">Stock {{ rtrim(rtrim(number_format($p->current_stock,2),'0'),'.') }} {{ $p->unit }}</div>
                        </div>
                    </button>
                    <div class="pos-quickrow px-3 pb-3 grid grid-cols-4 gap-1.5">
                            @foreach ([5,10,20] as $q)
                                <button type="button" class="pos-quick py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 text-[11px] font-extrabold" data-id="{{ $p->id }}" data-qty="{{ $q }}">{{ $q }}L</button>
                            @endforeach
                            <button type="button" class="pos-quick py-1.5 rounded-lg bg-emerald-500 text-white text-[11px] font-extrabold" data-id="{{ $p->id }}" data-qty="1">+ Add</button>
                        </div>
                </article>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-6 text-sm text-slate-500">No active products for selected types.</div>
            @endforelse
        </div>
        </div>
    </section>

    <aside id="posCart" class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col min-h-0 shrink-0 max-h-[54dvh] xl:max-h-none xl:shrink overflow-hidden">
        <div class="flex items-center justify-between gap-2"><h3 class="text-lg font-extrabold text-slate-900">🛒 Current Sale</h3><span class="flex items-center gap-2">@if($lastSale)<span class="text-xs font-extrabold text-emerald-600">{{ $lastSale->invoice_no }}</span>@endif<button type="button" id="posCartClose" aria-label="Cart band karen" onclick="closePosCart()">✕</button></span></div>
        <form id="posForm" method="POST" action="{{ route('sales.store') }}" class="mt-3 flex flex-col flex-1 min-h-0 gap-3 text-xs [&>*]:shrink-0">
            @csrf
            <div id="cartInputs"></div>
            <div>
                <label class="font-extrabold text-navy-800">Customer</label>
                <div class="mt-1.5 flex gap-2">
                    <div class="relative min-w-0 flex-1 flex">
                        <input type="hidden" name="customer_id" id="posCustomer" value="">
                        <input id="posCustomerSearch" type="search" autocomplete="off" placeholder="🔍 Walk-in Customer — name / phone search karen..." class="min-w-0 w-full px-3 py-2.5 rounded-xl border border-slate-300">
                        <div id="posCustomerList" class="pos-dd hidden"></div>
                    </div>
                    <button type="button" onclick="document.getElementById('quickCustomer').classList.remove('hidden')" class="pos-addcust px-3 py-2.5 rounded-xl bg-slate-900 text-white font-extrabold whitespace-nowrap">+ Add Customer</button>
                </div>
                <div id="customerInfo" class="hidden mt-2 px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold"></div>
            </div>

            <div id="cartItems" class="space-y-2 min-h-[64px] max-h-[300px] overflow-y-auto pr-1">
                <div id="cartEmpty" class="rounded-2xl border border-dashed border-slate-300 p-5 text-center text-slate-500 font-semibold">Cart khali hai — item card par tap karen.</div>
            </div>

            <div class="pos-totals space-y-2 font-bold text-slate-700">
                <div class="flex items-center justify-between gap-3"><span>Subtotal <span id="posSubtotal" class="font-extrabold text-slate-900">Rs. 0.00</span></span><label class="flex items-center gap-2">Discount<input id="posDiscount" name="discount" type="number" step="0.01" min="0" value="0" class="w-20 px-2 py-1 rounded-lg border border-slate-300 text-right"></label></div>
                <span id="posDiscountView" class="hidden">Rs. 0.00</span>
                <div class="flex justify-between items-center text-base font-extrabold text-slate-900 border-t border-slate-200 pt-2.5"><span>Grand Total</span><span id="posTotal" class="text-lg">Rs. 0.00</span></div>
            </div>
            <div>
                <select name="payment_method" id="posPayment" data-no-search class="hidden">
                    <option value="cash">Cash</option><option value="bank_transfer">Bank</option><option value="card">Card</option><option value="credit">Credit (Udhar)</option>
                </select>
                <div class="grid grid-cols-4 gap-1.5" id="posPayBtns">
                    <button type="button" data-pay="cash" class="pos-pay py-2 rounded-lg border border-emerald-500 bg-emerald-50 text-emerald-700 font-extrabold">💵 Cash</button>
                    <button type="button" data-pay="bank_transfer" class="pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold">🏦 Bank</button>
                    <button type="button" data-pay="card" class="pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold">💳 Card</button>
                    <button type="button" data-pay="credit" class="pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold">📒 Credit</button>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-blue-100 px-2 py-2"><div class="text-[10px] font-extrabold uppercase text-slate-600">Received</div><input id="posReceived" name="received_amount" type="number" step="0.01" min="0" value="0" class="w-full bg-transparent text-center font-extrabold text-slate-900 outline-none"><span id="boxReceived" class="hidden"></span></div>
                <div class="rounded-xl bg-rose-100 px-2 py-2"><div class="text-[10px] font-extrabold uppercase text-slate-600">Due</div><div id="boxDue" class="font-extrabold text-slate-900 py-0.5">Rs. 0</div></div>
                <div class="rounded-xl bg-emerald-100 px-2 py-2"><div class="text-[10px] font-extrabold uppercase text-slate-600">Change</div><div id="boxChange" class="font-extrabold text-slate-900 py-0.5">Rs. 0</div></div>
            </div>
            <button id="posSave" type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-extrabold">✓ Save Sale</button>
            <div class="pos-printrow grid grid-cols-3 gap-2">
                @if (session('receipt_id') || $lastSale)
                    <a href="{{ route('sales.receipt', session('receipt_id') ?? $lastSale?->id) }}?auto=1&paper=thermal" target="_blank" class="text-center whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold">🧾 Print Receipt</a>
                    <a href="{{ route('sales.receipt', session('receipt_id') ?? $lastSale?->id) }}?auto=1" target="_blank" class="text-center whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-blue-100 hover:bg-blue-200 text-slate-800 font-extrabold">📄 A4 Invoice</a>
                @else
                    <button type="button" onclick="posToast('Pehle sale save karen, phir print hoga')" class="whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold">🧾 Print Receipt</button>
                    <button type="button" onclick="posToast('Pehle sale save karen, phir print hoga')" class="whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-blue-100 hover:bg-blue-200 text-slate-800 font-extrabold">📄 A4 Invoice</button>
                @endif
                <button type="button" id="posClear" class="whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-slate-800 font-extrabold">↺ Clear / New Sale</button>
            </div>
        </form>
    </aside>
</div>

</div>


<div id="posSheetOverlay" onclick="closePosCart()"></div>
<div id="posMobileBar">
    <span class="bar-count" id="posBarCount">0</span>
    <span class="min-w-0"><span class="bar-label block">Total</span><span class="bar-total block" id="posBarTotal">Rs. 0.00</span></span>
    <button type="button" id="posViewCart" onclick="openPosCart()">🛒 View Cart</button>
    <button type="submit" form="posForm" id="posBarSave">✓ Save</button>
</div>
<div id="quickCustomer" class="hidden fixed inset-0 z-[95] flex items-center justify-center p-4 bg-navy-900/60 backdrop-blur-sm">
    <form method="POST" action="{{ route('customers.store') }}" class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-6 space-y-3 text-xs">
        @csrf
        <input type="hidden" name="station_id" id="quickStation" value="{{ $stations->first()?->id }}">
        <h3 class="text-base font-extrabold text-navy-800">+ Add Customer Manually</h3>
        <input name="name" required placeholder="Customer Name" class="w-full px-3 py-2.5 rounded-xl border border-slate-300">
        <input name="phone" placeholder="Phone / WhatsApp" class="w-full px-3 py-2.5 rounded-xl border border-slate-300">
        <input name="vehicle_no" placeholder="Vehicle No" class="w-full px-3 py-2.5 rounded-xl border border-slate-300">
        <input name="cnic" placeholder="CNIC (optional)" class="w-full px-3 py-2.5 rounded-xl border border-slate-300">
        <input name="address" placeholder="Address (optional)" class="w-full px-3 py-2.5 rounded-xl border border-slate-300">
        <div class="grid grid-cols-2 gap-2">
            <input name="credit_limit" type="number" step="0.01" min="0" placeholder="Credit Limit" class="px-3 py-2.5 rounded-xl border border-slate-300">
            <input name="opening_balance" type="number" step="0.01" min="0" placeholder="Opening Udhar" class="px-3 py-2.5 rounded-xl border border-slate-300">
        </div>
        <div class="grid grid-cols-2 gap-2 pt-1">
            <button type="button" onclick="document.getElementById('quickCustomer').classList.add('hidden')" class="py-3 rounded-xl border border-slate-200 font-extrabold">Cancel</button>
            <button type="submit" class="py-3 rounded-xl bg-emerald-500 text-white font-extrabold">Save Customer</button>
        </div>
    </form>
</div>


<div id="posToast" class="hidden fixed bottom-5 left-1/2 -translate-x-1/2 z-[120] px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold shadow-2xl"></div>
<script>

function openPosCart(){document.getElementById('posCart').classList.add('open');document.getElementById('posSheetOverlay').classList.add('open');}
function closePosCart(){document.getElementById('posCart').classList.remove('open');document.getElementById('posSheetOverlay').classList.remove('open');}
document.addEventListener('keydown',e=>{if(e.key==='Escape')closePosCart();});
function posToast(msg){const t=document.getElementById('posToast');t.textContent=msg;t.classList.remove('hidden');clearTimeout(t._h);t._h=setTimeout(()=>t.classList.add('hidden'),2600);}
document.getElementById('posForm').addEventListener('submit',e=>{if(!cart.size){e.preventDefault();posToast('Cart khali hai — pehle item add karen');}});
const cart = new Map();
const money = n => 'Rs. ' + Number(n||0).toLocaleString('en-PK',{minimumFractionDigits:2,maximumFractionDigits:2});
let activeCat='all';
function currentStation(){ const s=document.getElementById('posStation'); return s ? s.value : document.querySelector('.pos-card')?.dataset.station; }
function filterCards(){
  const q=document.getElementById('posSearch').value.trim().toLowerCase(), st=currentStation();
  document.querySelectorAll('.pos-card').forEach(c=>{ c.style.display=(!st||c.dataset.station===st)&&(activeCat==='all'||c.dataset.cat===activeCat)&&(!q||c.dataset.search.includes(q))?'':'none'; });
  const qs=document.getElementById('quickStation'); if(qs&&st) qs.value=st;
}
function addToCart(btn,qty=1){
  const id=btn.dataset.id;
  if(cart.size && [...cart.values()][0].station!==btn.dataset.station){ cart.clear(); }
  const item=cart.get(id)||{id,name:btn.dataset.name,price:+btn.dataset.price,unit:btn.dataset.unit,stock:+btn.dataset.stock,station:btn.dataset.station,qty:0};
  item.qty=Math.round((item.qty+qty)*100)/100; cart.set(id,item); renderCart();
}
function renderCart(){
  const wrap=document.getElementById('cartItems'), inputs=document.getElementById('cartInputs');
  wrap.innerHTML=''; inputs.innerHTML='';
  if(!cart.size) wrap.innerHTML='<div class="rounded-2xl border border-dashed border-slate-300 p-5 text-center text-slate-500 font-semibold">Cart khali hai — item card par tap karen.</div>';
  let subtotal=0,i=0;
  cart.forEach(item=>{
    const line=item.qty*item.price; subtotal+=line;
    wrap.insertAdjacentHTML('beforeend',`<div class="cart-row rounded-xl border border-slate-200 px-3 py-2.5">
      <div class="flex items-center gap-2">
        <div class="min-w-0 flex-1 truncate"><span class="cart-name font-extrabold text-slate-900">${item.name}</span> <span class="cart-sub text-[11px] text-slate-400">${item.qty} ${item.unit} × ${Number(item.price).toLocaleString('en-PK')}</span></div>
        <button type="button" class="w-6 h-6 rounded-md bg-slate-100 font-extrabold" onclick="changeQty('${item.id}',-1)">−</button>
        <input type="number" step="0.01" min="0.01" value="${item.qty}" onchange="setQty('${item.id}',this.value)" class="w-12 text-center font-extrabold outline-none">
        <button type="button" class="w-6 h-6 rounded-md bg-slate-100 font-extrabold" onclick="changeQty('${item.id}',1)">+</button>
        <span class="font-extrabold text-slate-900 whitespace-nowrap">${Number(line).toLocaleString('en-PK')}</span>
        <button type="button" class="w-6 h-6 rounded-md bg-rose-100 text-rose-600 font-extrabold" onclick="removeItem('${item.id}')">✕</button>
      </div></div>`);
    inputs.insertAdjacentHTML('beforeend',`<input type="hidden" name="items[${i}][product_id]" value="${item.id}"><input type="hidden" name="items[${i}][quantity]" value="${item.qty}"><input type="hidden" name="items[${i}][unit_price]" value="${item.price}">`);
    i++;
  });
  const discount=Math.min(+document.getElementById('posDiscount').value||0,subtotal);
  const total=Math.max(subtotal-discount,0), payment=document.getElementById('posPayment').value;
  const receivedInput=document.getElementById('posReceived');
  if(payment==='credit') receivedInput.value=0;
  else if(document.activeElement!==receivedInput && (+receivedInput.value===0 || receivedInput.dataset.auto==='1')) { receivedInput.value=total.toFixed(2); receivedInput.dataset.auto='1'; }
  const received=+receivedInput.value||0;
  document.getElementById('posSubtotal').textContent=money(subtotal);
  document.getElementById('posDiscountView').textContent=money(discount);
  document.getElementById('posTotal').textContent=money(total);
  document.getElementById('boxReceived').textContent=money(received);
  document.getElementById('boxDue').textContent=money(Math.max(total-received,0));
  document.getElementById('boxChange').textContent=money(Math.max(received-total,0));
  const barCount=document.getElementById('posBarCount'), barTotal=document.getElementById('posBarTotal');
  if(barCount) barCount.textContent=cart.size;
  if(barTotal) barTotal.textContent=money(total);
}
function removeItem(id){cart.delete(id);renderCart();}
function changeQty(id,d){const it=cart.get(id); if(it){it.qty=Math.round((it.qty+d)*100)/100; if(it.qty<=0)cart.delete(id); renderCart();}}
function setQty(id,v){const it=cart.get(id); if(it){it.qty=+v||0; if(it.qty<=0)cart.delete(id); renderCart();}}
document.querySelectorAll('.pos-add').forEach(b=>b.addEventListener('click',()=>addToCart(b,1)));
document.querySelectorAll('.pos-quick').forEach(b=>b.addEventListener('click',()=>addToCart(document.querySelector(`.pos-add[data-id="${b.dataset.id}"]`),+b.dataset.qty)));
document.getElementById('posSearch').addEventListener('input',filterCards);
document.querySelectorAll('.pos-chip').forEach(b=>b.addEventListener('click',()=>{activeCat=b.dataset.cat;document.querySelectorAll('.pos-chip').forEach(x=>x.className='pos-chip px-4 py-2 rounded-full text-xs font-extrabold bg-slate-100 text-slate-800');b.className='pos-chip px-4 py-2 rounded-full text-xs font-extrabold bg-emerald-600 text-white';filterCards();}));
document.getElementById('posStation')?.addEventListener('change',()=>{cart.clear();renderCart();filterCards();});
['posDiscount','posPayment'].forEach(id=>document.getElementById(id).addEventListener('input',renderCart));
document.getElementById('posReceived').addEventListener('input',e=>{e.target.dataset.auto='0';renderCart();});
document.querySelectorAll('.pos-pay').forEach(b=>b.addEventListener('click',()=>{document.getElementById('posPayment').value=b.dataset.pay;document.querySelectorAll('.pos-pay').forEach(x=>x.className='pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold');b.className='pos-pay py-2 rounded-lg border border-emerald-500 bg-emerald-50 text-emerald-700 font-extrabold';renderCart();}));
document.getElementById('posClear').addEventListener('click',()=>{cart.clear();if(typeof selectCustomer==='function')selectCustomer(null);document.getElementById('posDiscount').value=0;const r=document.getElementById('posReceived');r.value=0;r.dataset.auto='1';renderCart();});
@php $posCustomersData = $customers->map(fn($c) => ['id'=>(string)$c->id,'name'=>$c->name,'phone'=>$c->phone,'vehicle'=>$c->vehicle_no,'station'=>(string)$c->station_id,'balance'=>number_format((float)$c->balance,2),'remaining'=>(float)$c->credit_limit>0 ? number_format(max(0,(float)$c->credit_limit-(float)$c->balance),2) : 'Unlimited'])->values(); @endphp
const posCustomers = @json($posCustomersData);

/* Searchable dropdowns: customer (name/phone) + product list select */
function ddKeyNav(input,listId,onPick){
  let idx=-1;
  const items=()=>[...document.querySelectorAll('#'+listId+' .pos-dd-item')];
  input.addEventListener('keydown',e=>{
    const list=document.getElementById(listId), its=items();
    if(e.key==='Escape'){list.classList.add('hidden');return;}
    if(list.classList.contains('hidden')||!its.length) return;
    if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();idx=e.key==='ArrowDown'?Math.min(idx+1,its.length-1):Math.max(idx-1,0);its.forEach((x,i)=>x.classList.toggle('active',i===idx));its[idx]?.scrollIntoView({block:'nearest'});}
    else if(e.key==='Enter'){e.preventDefault();(its[idx>=0?idx:0])?.dispatchEvent(new MouseEvent('mousedown',{bubbles:true,cancelable:true}));}
  });
  input.addEventListener('input',()=>{idx=-1;});
  return ()=>{idx=-1;};
}
const custInput=document.getElementById('posCustomerSearch'), custList=document.getElementById('posCustomerList'), custHidden=document.getElementById('posCustomer');
function selectCustomer(c){
  custHidden.value=c?c.id:''; custInput.value=c?c.name+(c.phone?' — '+c.phone:''):'';
  custList.classList.add('hidden');
  const box=document.getElementById('customerInfo');
  if(!c){box.classList.add('hidden');return;}
  box.textContent=`Udhar: Rs. ${c.balance} • Remaining Limit: ${c.remaining==='Unlimited'?'Unlimited':'Rs. '+c.remaining}`;
  box.classList.remove('hidden');
}
function showCustomers(){
  const q=custInput.value.trim().toLowerCase(), st=currentStation();
  const matched=posCustomers.filter(c=>(!st||c.station===String(st))&&(!q||c.name.toLowerCase().includes(q)||(c.phone||'').toLowerCase().includes(q)||(c.vehicle||'').toLowerCase().includes(q)));
  custList.innerHTML='<button type="button" class="pos-dd-item" data-cust=""><span><span class="dd-name">Walk-in Customer</span><br><span class="dd-sub">Bina account sale</span></span></button>'
    + matched.map(c=>`<button type="button" class="pos-dd-item" data-cust="${c.id}"><span class="min-w-0"><span class="dd-name">${c.name}</span><br><span class="dd-sub">${[c.phone,c.vehicle].filter(Boolean).join(' • ')||'—'}</span></span><span class="dd-price">Udhar Rs. ${c.balance}</span></button>`).join('')
    + (matched.length?'':'<div class="pos-dd-empty">Koi customer nahi mila — + Add Customer dabayen</div>');
  custList.classList.remove('hidden');
  custList.querySelectorAll('[data-cust]').forEach(b=>b.addEventListener('mousedown',e=>{e.preventDefault();selectCustomer(posCustomers.find(c=>c.id===b.dataset.cust)||null);}));
}
custInput.addEventListener('focus',showCustomers);
custInput.addEventListener('click',showCustomers);
custInput.addEventListener('input',()=>{custHidden.value='';document.getElementById('customerInfo').classList.add('hidden');showCustomers();});
custInput.addEventListener('blur',()=>setTimeout(()=>{custList.classList.add('hidden');if(!custHidden.value)custInput.value='';},150));
ddKeyNav(custInput,'posCustomerList');

const prodList=document.getElementById('posSearchList'), prodInput=document.getElementById('posSearch');
function showProducts(){
  const q=prodInput.value.trim().toLowerCase(), st=currentStation();
  const btns=[...document.querySelectorAll('.pos-add')].filter(b=>(!st||b.dataset.station===String(st))&&(activeCat==='all'||b.closest('.pos-card').dataset.cat===activeCat)&&(!q||b.dataset.name.toLowerCase().includes(q)));
  prodList.innerHTML=btns.length?btns.map(b=>`<button type="button" class="pos-dd-item" data-prod="${b.dataset.id}"><span class="min-w-0"><span class="dd-name">${b.dataset.name}</span><br><span class="dd-sub">Stock ${Number(b.dataset.stock).toLocaleString('en-PK')} ${b.dataset.unit}</span></span><span class="dd-price">Rs ${Number(b.dataset.price).toLocaleString('en-PK')} / ${b.dataset.unit} &nbsp;+ Add</span></button>`).join('')
    :'<div class="pos-dd-empty">Koi product nahi mila</div>';
  prodList.classList.remove('hidden');
  prodList.querySelectorAll('[data-prod]').forEach(el=>el.addEventListener('mousedown',e=>{e.preventDefault();const b=document.querySelector(`.pos-add[data-id="${el.dataset.prod}"]`);if(b){addToCart(b,1);posToast(b.dataset.name+' cart mein add ho gaya');}prodInput.value='';filterCards();prodList.classList.add('hidden');}));
}
prodInput.addEventListener('focus',showProducts);
prodInput.addEventListener('input',showProducts);
prodInput.addEventListener('blur',()=>setTimeout(()=>prodList.classList.add('hidden'),150));
ddKeyNav(prodInput,'posSearchList');
document.addEventListener('click',e=>{if(!e.target.closest('#posSearch,#posSearchList'))prodList.classList.add('hidden');if(!e.target.closest('#posCustomerSearch,#posCustomerList'))custList.classList.add('hidden');});

filterCards(); renderCart();
</script>
@endsection
