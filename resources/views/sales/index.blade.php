@extends('layouts.dashboard')
@section('title', 'POS Sale — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))
@section('hide_sidebar', '1')
@section('content')
<style>
@media (max-width: 767px) {
  #posForm { gap: .5rem; }
  #posForm .rounded-2xl.bg-slate-50 { padding: .6rem .8rem; }
  #posSave { padding-top: .8rem; padding-bottom: .8rem; }
  #posHeader h2 { font-size: 1.1rem; }
}
</style>
@php
    $stationName = $stations->first()?->name ?? auth()->user()->tenant->name;
    $catLabels = ['petrol'=>'Petrol','diesel'=>'Diesel','cng'=>'CNG','lubricant'=>'Lubricants','engine_oil'=>'Engine Oil','other'=>'Other'];
    $cats = $products->pluck('category')->unique()->values();
@endphp
<div id="posPage" class="flex flex-col flex-1 min-h-0 gap-3">
<div id="posHeader" class="shrink-0 bg-white rounded-2xl border border-slate-200 border-b-[3px] border-b-emerald-500 px-4 py-3 space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight">POS Sale — {{ $stationName }} <span class="align-middle inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500 text-white text-[10px] font-extrabold">● Live</span></h2>
            <p class="text-xs sm:text-sm text-slate-400">Petrol Pump Management System · Item card par tap karen, cart mein add ho jayega. Ek invoice par kai items.</p>
        </div>
        @if ($stations->count() > 1)
            <select id="posStation" data-no-search class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold">
                @foreach ($stations as $st)<option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>@endforeach
            </select>
        @endif
    </div>
    <div class="flex flex-col lg:flex-row lg:items-center gap-2.5">
        <input id="posSearch" type="search" placeholder="🔍 Search petrol, diesel, lubricant..." class="w-full flex-1 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm">
        <div class="flex flex-wrap gap-2 lg:ml-auto" id="posChips">
            <button type="button" data-cat="all" class="pos-chip px-4 py-2 rounded-full text-xs font-extrabold bg-emerald-600 text-white">All Items</button>
            @foreach ($cats as $cat)
                <button type="button" data-cat="{{ $cat }}" class="pos-chip px-4 py-2 rounded-full text-xs font-extrabold bg-slate-100 text-slate-800">{{ $catLabels[$cat] ?? ucfirst($cat) }}</button>
            @endforeach
        </div>
    </div>
</div>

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

<div class="flex flex-col xl:grid xl:grid-cols-[1fr_380px] gap-3 xl:gap-5 flex-1 min-h-0">
    <section class="min-w-0 min-h-0 flex-1 overflow-y-auto pr-1">
        <div id="posGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
            @forelse ($products as $p)
                @php $isFuel = in_array($p->category, ['petrol','diesel','cng'], true); @endphp
                <article class="pos-card min-w-0 bg-white rounded-2xl border border-slate-200 overflow-hidden" data-station="{{ $p->station_id }}" data-cat="{{ $p->category }}" data-search="{{ strtolower($p->name.' '.$p->category.' '.$p->station->name) }}">
                    <button type="button" class="pos-add block w-full text-left" data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $p->selling_price }}" data-unit="{{ $p->unit }}" data-stock="{{ $p->current_stock }}" data-station="{{ $p->station_id }}">
                        @if ($p->image_path)
                            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" class="m-2 mb-0 w-[calc(100%-1rem)] rounded-xl h-20 sm:h-24 object-cover">
                        @else
                            <div class="m-2 mb-0 rounded-xl h-20 sm:h-24 bg-gradient-to-br {{ $p->category==='petrol' ? 'from-emerald-400 to-emerald-600' : ($p->category==='diesel' ? 'from-amber-600 to-amber-800' : ($p->category==='cng' ? 'from-sky-400 to-blue-600' : 'from-blue-500 to-indigo-600')) }} flex flex-col items-center justify-center text-white">
                                <span class="text-5xl">{{ $isFuel ? '⛽' : '🛢️' }}</span>
                                <span class="mt-2 text-[11px] font-extrabold uppercase tracking-widest">{{ $catLabels[$p->category] ?? $p->category }}</span>
                            </div>
                        @endif
                        <div class="p-3 text-center">
                            <div class="font-extrabold text-sm text-slate-900 leading-tight break-words">{{ $p->name }}</div>
                            <div class="mt-1 text-sm font-extrabold text-emerald-600">Rs {{ number_format($p->selling_price,2) }}<span class="text-[11px]"> / {{ $p->unit }}</span></div>
                            <div class="text-[11px] font-semibold text-slate-400">Stock {{ number_format($p->current_stock,2) }} {{ $p->unit }}</div>
                        </div>
                    </button>
                    <div class="px-3 pb-3 grid grid-cols-4 gap-1.5">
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
    </section>

    <aside class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col min-h-0 shrink-0 max-h-[54dvh] xl:max-h-none xl:shrink overflow-hidden">
        <h3 class="text-lg font-extrabold text-slate-900">🛒 Current Sale</h3>
        <form id="posForm" method="POST" action="{{ route('sales.store') }}" class="mt-3 flex flex-col flex-1 min-h-0 gap-3 text-xs [&>*]:shrink-0">
            @csrf
            <div id="cartInputs"></div>
            <div>
                <label class="font-extrabold text-navy-800">Customer</label>
                <div class="mt-1.5 flex gap-2">
                    <select name="customer_id" id="posCustomer" data-no-search class="min-w-0 flex-1 px-3 py-2.5 rounded-xl border border-slate-300">
                        <option value="">Walk-in Customer</option>
                        @foreach ($customers as $cust)
                            @php $remaining = (float)$cust->credit_limit > 0 ? max(0,(float)$cust->credit_limit-(float)$cust->balance) : null; @endphp
                            <option value="{{ $cust->id }}" data-station="{{ $cust->station_id }}" data-balance="{{ number_format((float)$cust->balance,2) }}" data-remaining="{{ $remaining===null?'Unlimited':number_format($remaining,2) }}">{{ $cust->name }}{{ $cust->vehicle_no ? ' ('.$cust->vehicle_no.')' : '' }}</option>
                        @endforeach
                    </select>
                    <button type="button" onclick="document.getElementById('quickCustomer').classList.remove('hidden')" class="px-3 py-2.5 rounded-xl bg-slate-900 text-white font-extrabold whitespace-nowrap">+ Add New Customer</button>
                </div>
                <div id="customerInfo" class="hidden mt-2 px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold"></div>
            </div>

            <div id="cartItems" class="space-y-2 flex-1 min-h-[64px] overflow-y-auto pr-1 !shrink">
                <div id="cartEmpty" class="rounded-2xl border border-dashed border-slate-300 p-5 text-center text-slate-500 font-semibold">Cart khali hai — item card par tap karen.</div>
            </div>

            <div class="grid grid-cols-1 gap-2">
                <label class="flex items-center justify-between gap-3 font-bold text-slate-600">Discount (Rs.)<input id="posDiscount" name="discount" type="number" step="0.01" min="0" value="0" class="w-32 px-3 py-2 rounded-xl border border-slate-300 text-right"></label>
                <div class="font-bold text-slate-600">Payment
                    <select name="payment_method" id="posPayment" data-no-search class="hidden">
                        <option value="cash">Cash</option><option value="bank_transfer">Bank</option><option value="card">Card</option><option value="credit">Credit (Udhar)</option>
                    </select>
                    <div class="mt-1 grid grid-cols-4 gap-1.5" id="posPayBtns">
                        <button type="button" data-pay="cash" class="pos-pay py-2 rounded-lg border border-emerald-500 bg-emerald-50 text-emerald-700 font-extrabold">💵 Cash</button>
                        <button type="button" data-pay="bank_transfer" class="pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold">🏦 Bank</button>
                        <button type="button" data-pay="card" class="pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold">💳 Card</button>
                        <button type="button" data-pay="credit" class="pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold">📒 Credit</button>
                    </div>
                </div>
            </div>
            <label class="block font-bold text-slate-600">Received Amount (Rs.)<input id="posReceived" name="received_amount" type="number" step="0.01" min="0" value="0" class="mt-1 w-full px-3 py-3 rounded-xl border border-slate-300 text-base font-extrabold"></label>

            <div class="space-y-2 font-bold text-slate-600">
                <div class="flex justify-between"><span>Subtotal</span><span id="posSubtotal">Rs. 0.00</span></div>
                <div class="flex justify-between"><span>Discount</span><span id="posDiscountView">Rs. 0.00</span></div>
                <div class="flex justify-between text-lg font-extrabold text-slate-900 border-t border-slate-200 pt-2"><span>Grand Total</span><span id="posTotal">Rs. 0.00</span></div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-2xl bg-blue-100 p-3"><div class="text-[10px] font-extrabold uppercase text-slate-600">Received</div><div id="boxReceived" class="font-extrabold text-slate-900">Rs. 0</div></div>
                <div class="rounded-2xl bg-rose-100 p-3"><div class="text-[10px] font-extrabold uppercase text-slate-600">Due</div><div id="boxDue" class="font-extrabold text-slate-900">Rs. 0</div></div>
                <div class="rounded-2xl bg-emerald-100 p-3"><div class="text-[10px] font-extrabold uppercase text-slate-600">Change</div><div id="boxChange" class="font-extrabold text-slate-900">Rs. 0</div></div>
            </div>
            <button id="posSave" type="submit" disabled class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 disabled:opacity-40 text-white text-sm font-extrabold">✓ Save Sale</button>
            <div class="grid grid-cols-3 gap-2">
                @if (session('receipt_id'))
                    <a href="{{ route('sales.receipt', session('receipt_id')) }}?auto=1&paper=thermal" target="_blank" class="text-center whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-slate-900 text-white font-extrabold">🧾 Print Receipt</a>
                    <a href="{{ route('sales.receipt', session('receipt_id')) }}?auto=1" target="_blank" class="text-center whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-blue-100 text-slate-800 font-extrabold">📄 A4 Invoice</a>
                @else
                    <button type="button" disabled title="Sale save karne ke baad print hoga" class="whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-slate-900 text-white font-extrabold opacity-40">🧾 Print Receipt</button>
                    <button type="button" disabled title="Sale save karne ke baad print hoga" class="whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-blue-100 text-slate-800 font-extrabold opacity-60">📄 A4 Invoice</button>
                @endif
                <button type="button" id="posClear" class="whitespace-nowrap text-[11px] px-2 py-2.5 rounded-xl bg-amber-100 text-slate-800 font-extrabold">↺ Clear / New Sale</button>
            </div>
        </form>
    </aside>
</div>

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


<script>
const cart = new Map();
const money = n => 'Rs. ' + Number(n||0).toLocaleString('en-PK',{minimumFractionDigits:2,maximumFractionDigits:2});
let activeCat='all';
function currentStation(){ const s=document.getElementById('posStation'); return s ? s.value : document.querySelector('.pos-card')?.dataset.station; }
function filterCards(){
  const q=document.getElementById('posSearch').value.trim().toLowerCase(), st=currentStation();
  document.querySelectorAll('.pos-card').forEach(c=>{ c.style.display=(!st||c.dataset.station===st)&&(activeCat==='all'||c.dataset.cat===activeCat)&&(!q||c.dataset.search.includes(q))?'':'none'; });
  const qs=document.getElementById('quickStation'); if(qs&&st) qs.value=st;
  document.querySelectorAll('#posCustomer option[data-station]').forEach(o=>o.hidden=!!st&&o.dataset.station!==st);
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
    wrap.insertAdjacentHTML('beforeend',`<div class="rounded-2xl border border-slate-200 p-3">
      <div class="flex justify-between gap-2"><div class="font-extrabold text-navy-800">${item.name}</div><button type="button" class="text-red-600 font-extrabold" onclick="removeItem('${item.id}')">✕</button></div>
      <div class="text-slate-500 mt-0.5">${money(item.price)}/${item.unit} • Stock ${item.stock}</div>
      <div class="mt-2 flex items-center gap-2"><button type="button" class="px-2.5 py-1.5 rounded-lg bg-slate-100 font-extrabold" onclick="changeQty('${item.id}',-1)">−</button>
      <input type="number" step="0.01" min="0.01" value="${item.qty}" onchange="setQty('${item.id}',this.value)" class="w-24 px-2 py-1.5 rounded-lg border border-slate-300 text-center font-extrabold">
      <span class="font-bold text-slate-500">${item.unit}</span><button type="button" class="px-2.5 py-1.5 rounded-lg bg-slate-100 font-extrabold" onclick="changeQty('${item.id}',1)">+</button>
      <span class="ml-auto font-extrabold text-navy-800">${money(line)}</span></div></div>`);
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
  document.getElementById('posSave').disabled=!cart.size;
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
document.getElementById('posCustomer').addEventListener('change',e=>{
  const o=e.target.selectedOptions[0], box=document.getElementById('customerInfo');
  if(!o?.value){box.classList.add('hidden');return;}
  box.textContent=`Udhar: Rs. ${o.dataset.balance} • Remaining Limit: ${o.dataset.remaining==='Unlimited'?'Unlimited':'Rs. '+o.dataset.remaining}`;
  box.classList.remove('hidden');
});
document.querySelectorAll('.pos-pay').forEach(b=>b.addEventListener('click',()=>{document.getElementById('posPayment').value=b.dataset.pay;document.querySelectorAll('.pos-pay').forEach(x=>x.className='pos-pay py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-extrabold');b.className='pos-pay py-2 rounded-lg border border-emerald-500 bg-emerald-50 text-emerald-700 font-extrabold';renderCart();}));
document.getElementById('posClear').addEventListener('click',()=>{cart.clear();document.getElementById('posDiscount').value=0;const r=document.getElementById('posReceived');r.value=0;r.dataset.auto='1';renderCart();});
filterCards(); renderCart();
</script>
@endsection
