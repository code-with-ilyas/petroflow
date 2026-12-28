@extends('layouts.dashboard')

@section('hide_sidebar', '1')
@section('flow_title', 'Daily Entry')
@section('title', 'Daily Entry — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('flow_header')
<span class="px-2.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-extrabold whitespace-nowrap">Active {{ $nozzles->count() }}/{{ $totalNozzles }}</span>
<form method="POST" action="{{ route('nozzle-entry.add') }}" class="flex items-center gap-1">
    @csrf
    <input type="hidden" name="station_id" value="{{ $station->id }}">
    <select name="product_id" required class="px-2 py-1.5 rounded-lg border border-slate-300 text-[11px] font-bold bg-white max-w-[150px]">
        @foreach ($fuelProducts as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach
    </select>
    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 text-white text-[11px] font-extrabold whitespace-nowrap">+ Add Nozzle</button>
</form>
<form method="POST" action="{{ route('nozzle-entry.add-hobc') }}">
    @csrf
    <input type="hidden" name="station_id" value="{{ $station->id }}">
    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-extrabold whitespace-nowrap" title="HOBC ka alag nozzle add karen">+ HOBC Nozzle</button>
</form>
<button type="button" onclick="document.getElementById('manageNozzles').classList.remove('hidden')" class="px-2.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-[11px] font-extrabold whitespace-nowrap">Manage Nozzles</button>
@if ($totalNozzles < 12)<form method="POST" action="{{ route('nozzle-entry.setup') }}">
    @csrf
    <input type="hidden" name="station_id" value="{{ $station->id }}">
    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-[11px] font-extrabold whitespace-nowrap">Setup 12</button>
</form>@endif
<form method="POST" action="{{ route('nozzle-entry.mode') }}" class="flex items-center gap-1.5 text-[11px] px-2 py-1 rounded-full bg-slate-100">
    @csrf
    <input type="hidden" name="station_id" value="{{ $station->id }}">
    <label class="inline-flex items-center gap-1 font-bold whitespace-nowrap cursor-pointer" title="One Shift — roz ek entry"><input type="radio" name="nozzle_entry_mode" value="one_shift" @checked($mode === 'one_shift')> One Shift</label>
    <label class="inline-flex items-center gap-1 font-bold whitespace-nowrap cursor-pointer" title="Shift Wise — Morning / Evening / Night"><input type="radio" name="nozzle_entry_mode" value="shift_wise" @checked($mode === 'shift_wise')> Shift Wise</label>
    <label class="inline-flex items-center gap-1 font-bold whitespace-nowrap cursor-pointer" title="Approved Closing Lock — tick ho to approved closing wali date par entry band hogi">
        <input type="hidden" name="closing_lock_enabled" value="0">
        <input type="checkbox" name="closing_lock_enabled" value="1" @checked($closingLock)> Lock
    </label>
    <button type="submit" class="px-2.5 py-1 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold whitespace-nowrap">Save Setting</button>
</form>
@if (! $nozzles->isEmpty())
    <input type="date" name="reading_date" form="nozzleEntryForm" value="{{ old('reading_date', date('Y-m-d')) }}" required class="px-2 py-1.5 rounded-lg border border-slate-300 text-[11px] font-bold" title="Date">
    @if ($mode === 'shift_wise')
        <select name="shift_label" form="nozzleEntryForm" class="px-2 py-1.5 rounded-lg border border-slate-300 text-[11px] font-bold" title="Shift">
            @foreach (['Morning', 'Evening', 'Night'] as $shift)<option value="{{ $shift }}" @selected(old('shift_label') === $shift)>{{ $shift }}</option>@endforeach
        </select>
    @endif
@endif
@endsection

@section('content')
<div class="flex-1 min-h-0 flex flex-col overflow-hidden">
    @if ($nozzles->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-8 text-center">
            <p class="font-extrabold text-navy-800">Abhi koi Active nozzle nahi hai.</p>
            <p class="text-xs text-slate-500 mt-1">Upar product select karke “+ Add Nozzle” dabayen — nozzle ki koi limit nahi, jitne chahiye add karen.</p>
            <button type="button" onclick="document.getElementById('manageNozzles').classList.remove('hidden')" class="inline-block mt-4 px-4 py-2 rounded-xl bg-emerald-500 text-white text-xs font-extrabold">Manage Nozzles</button>
        </div>
    @else
    <form id="nozzleEntryForm" method="POST" action="{{ route('nozzle-entry.store') }}" data-enter-next class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden flex-1 min-h-0 flex flex-col">
        @csrf
        <input type="hidden" name="station_id" value="{{ $station->id }}">
        <div class="overflow-auto flex-1 min-h-0">
            <table class="w-full text-xs min-w-[900px]">
                <thead>
                    <tr class="bg-navy-800 text-white text-left">
                        <th class="px-4 py-2 whitespace-nowrap">Nozzle</th>
                        <th class="px-4 py-2 whitespace-nowrap">Product</th>
                        <th class="px-4 py-2 text-right whitespace-nowrap">Opening</th>
                        <th class="px-4 py-2 text-right whitespace-nowrap">Closing</th>
                        <th class="px-4 py-2 text-right whitespace-nowrap">Sales Litre</th>
                        <th class="px-4 py-2 text-right whitespace-nowrap">Test Litre</th>
                        <th class="px-4 py-2 text-right whitespace-nowrap">Net Litre</th>
                        <th class="px-4 py-2 text-right whitespace-nowrap">Rate</th>
                        <th class="px-4 py-2 text-right whitespace-nowrap">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($nozzles->groupBy(fn ($n) => $n->product->category) as $category => $group)
                        <tr class="bg-emerald-50">
                            <td colspan="9" class="px-4 py-2 font-extrabold text-emerald-700 uppercase tracking-wide whitespace-nowrap">{{ $category === 'hobc' ? 'HOBC' : ucfirst($category) }}</td>
                        </tr>
                        @foreach ($group as $i => $nozzle)
                            @php $idx = $nozzles->search($nozzle); @endphp
                            <tr class="border-t border-slate-100 nozzle-row" data-opening="{{ (float) $nozzle->current_reading }}" data-rate="{{ (float) $nozzle->product->selling_price }}">
                                <td class="px-4 py-1.5 font-bold text-navy-800 whitespace-nowrap">{{ $nozzle->name }} <span class="text-slate-400 font-semibold">#{{ $nozzle->nozzle_number }}</span></td>
                                <td class="px-4 py-1.5 text-slate-600 whitespace-nowrap">{{ $nozzle->product->name }}</td>
                                <td class="px-4 py-1.5 text-right font-bold text-slate-600 whitespace-nowrap">{{ number_format((float) $nozzle->current_reading, 2) }}</td>
                                <td class="px-4 py-2">
                                    <input type="hidden" name="entries[{{ $idx }}][nozzle_id]" value="{{ $nozzle->id }}">
                                    <input type="number" step="0.01" min="0" name="entries[{{ $idx }}][closing_reading]" value="{{ old("entries.$idx.closing_reading") }}" placeholder="Closing" class="closing-input w-32 px-3 py-2 rounded-xl border border-slate-300 text-right font-bold">
                                </td>
                                <td class="px-4 py-1.5 text-right font-bold text-slate-600 sales-cell whitespace-nowrap">0.00</td>
                                <td class="px-4 py-2">
                                    <input type="number" step="0.01" min="0" name="entries[{{ $idx }}][test_quantity]" value="{{ old("entries.$idx.test_quantity", 0) }}" class="test-input w-24 px-3 py-2 rounded-xl border border-slate-300 text-right">
                                </td>
                                <td class="px-4 py-1.5 text-right font-extrabold text-emerald-700 net-cell whitespace-nowrap">0.00</td>
                                <td class="px-4 py-1.5 text-right text-slate-600 whitespace-nowrap">Rs. {{ number_format((float) $nozzle->product->selling_price, 2) }}</td>
                                <td class="px-4 py-1.5 text-right font-extrabold text-navy-800 amount-cell whitespace-nowrap">Rs. 0</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-slate-50 border-t-2 border-slate-200 font-extrabold text-navy-800">
                        <td colspan="6" class="px-4 py-2 text-right whitespace-nowrap">Total</td>
                        <td class="px-4 py-2 text-right text-emerald-700 whitespace-nowrap" id="totalNet">0.00 Litre</td>
                        <td></td>
                        <td class="px-4 py-2 text-right whitespace-nowrap" id="totalAmount">Rs. 0</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Ek hi page: Lub + Payment + Kharchay — alag Cash Sale / Cash Book entries khatam --}}
        <div class="grid lg:grid-cols-3 gap-3 px-3 py-3 border-t border-slate-100 bg-slate-50/60 overflow-y-auto">
            <div class="bg-white rounded-2xl border border-slate-200 p-3">
                <h3 class="text-xs font-extrabold text-navy-800 uppercase tracking-wide mb-2">Lubricant Sale</h3>
                @forelse ($lubProducts as $i => $lub)
                    <div class="flex items-center gap-2 py-1 text-xs lub-row" data-price="{{ (float) $lub->selling_price }}">
                        <span class="flex-1 font-bold text-slate-700">{{ $lub->name }} <span class="text-slate-400 font-semibold">Rs. {{ number_format((float) $lub->selling_price, 0) }} · Stock {{ number_format((float) $lub->current_stock, 0) }}</span></span>
                        <input type="hidden" name="lub[{{ $i }}][product_id]" value="{{ $lub->id }}">
                        <input type="number" step="0.01" min="0" name="lub[{{ $i }}][quantity]" value="{{ old("lub.$i.quantity", 0) }}" class="lub-qty w-20 px-2 py-1.5 rounded-lg border border-slate-300 text-right font-bold" title="Quantity">
                        <span class="lub-amount w-24 text-right font-extrabold text-navy-800">Rs. 0</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Lubricants select nahi hain.</p>
                @endforelse
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-3">
                <h3 class="text-xs font-extrabold text-navy-800 uppercase tracking-wide mb-2">Payment — paisa kahan gaya</h3>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <label class="font-bold text-slate-600">PSO Card<input type="number" step="0.01" min="0" name="pso_card_amount" id="psoAmount" value="{{ old('pso_card_amount', 0) }}" class="pay-input mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-300 text-right font-bold"></label>
                    <label class="font-bold text-slate-600">Bank / Online<input type="number" step="0.01" min="0" name="bank_amount" id="bankAmount" value="{{ old('bank_amount', 0) }}" class="pay-input mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-300 text-right font-bold"></label>
                    <label class="font-bold text-slate-600">Udhar (Baqaya)<input type="number" step="0.01" min="0" name="udhar_amount" id="udharAmount" value="{{ old('udhar_amount', 0) }}" class="pay-input mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-300 text-right font-bold"></label>
                    <label class="font-bold text-slate-600">Udhar Customer
                        <select name="customer_id" class="mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-300 font-bold">
                            <option value="">Customer select karen</option>
                            @foreach ($customers as $customer)<option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->name }}</option>@endforeach
                        </select>
                    </label>
                    <label class="font-extrabold text-emerald-700">Cash (auto)<input type="number" step="0.01" min="0" name="cash_amount" id="cashAmount" value="{{ old('cash_amount', 0) }}" readonly class="mt-1 w-full px-2 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 text-right font-extrabold"></label>
                    <div class="font-extrabold text-navy-800">Total Sale<div id="totalSale" class="mt-1 px-2 py-1.5 rounded-lg bg-navy-800 text-white text-right">Rs. 0</div></div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-3">
                <h3 class="text-xs font-extrabold text-navy-800 uppercase tracking-wide mb-2">Roz ke Kharchay</h3>
                @for ($i = 0; $i < 3; $i++)
                    <div class="flex items-center gap-2 py-1 text-xs">
                        <input name="expenses[{{ $i }}][party_name]" value="{{ old("expenses.$i.party_name") }}" placeholder="Kharcha naam (chai, bijli...)" class="flex-1 px-2 py-1.5 rounded-lg border border-slate-300 font-bold">
                        <input type="number" step="0.01" min="0" name="expenses[{{ $i }}][amount]" value="{{ old("expenses.$i.amount") }}" placeholder="Amount" class="w-28 px-2 py-1.5 rounded-lg border border-slate-300 text-right font-bold">
                    </div>
                @endfor
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 px-3 py-2 border-t border-slate-100">
            <span></span>
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold whitespace-nowrap">Save Daily Entry</button>
        </div>
    </form>
    @endif
</div>

{{-- Manage Nozzles: pura CRUD — add, edit, activate/deactivate, delete --}}
<div id="manageNozzles" class="hidden fixed inset-0 z-[90] bg-navy-900/60 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl max-h-[88vh] flex flex-col overflow-hidden">
    <div class="flex items-center justify-between px-5 py-3 bg-gradient-to-r from-navy-800 to-emerald-600 text-white">
      <h3 class="font-extrabold whitespace-nowrap">Manage Nozzles — {{ $station->name }}</h3>
      <button type="button" onclick="document.getElementById('manageNozzles').classList.add('hidden')" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 font-extrabold">✕</button>
    </div>
    <div class="overflow-y-auto p-3 space-y-2">
      @forelse ($allNozzles as $n)
      <div class="flex flex-wrap items-center gap-2 rounded-2xl border {{ $n->is_active ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50 opacity-80' }} px-3 py-2 text-xs">
        <span class="px-2 py-1 rounded-full font-extrabold whitespace-nowrap {{ $n->is_active ? 'bg-emerald-500 text-white' : 'bg-slate-300 text-slate-600' }}">{{ $n->is_active ? 'Active' : 'Deactive' }}</span>
        <form method="POST" action="{{ route('nozzles.update', $n) }}" class="flex flex-wrap items-center gap-2 flex-1">
          @csrf
          <input type="hidden" name="dispenser_id" value="{{ $n->dispenser_id }}">
          <input type="hidden" name="tank_id" value="{{ $n->tank_id }}">
          <input name="name" value="{{ $n->name }}" required class="px-2 py-1.5 rounded-lg border border-slate-300 font-bold w-36">
          <input name="nozzle_number" value="{{ $n->nozzle_number }}" required class="px-2 py-1.5 rounded-lg border border-slate-300 w-16 text-center font-bold" title="Nozzle number">
          <select name="product_id" class="px-2 py-1.5 rounded-lg border border-slate-300 font-bold">
            @foreach ($fuelProducts as $product)<option value="{{ $product->id }}" @selected($n->product_id === $product->id)>{{ $product->name }}</option>@endforeach
          </select>
          <input type="number" step="0.01" min="0" name="current_reading" value="{{ $n->current_reading }}" class="px-2 py-1.5 rounded-lg border border-slate-300 w-28 text-right" title="Current reading">
          <button class="px-3 py-1.5 rounded-lg bg-navy-800 text-white font-extrabold whitespace-nowrap">Save</button>
        </form>
        <form method="POST" action="{{ route('nozzles.toggle', $n) }}">@csrf
          <button class="px-3 py-1.5 rounded-lg font-extrabold whitespace-nowrap {{ $n->is_active ? 'bg-amber-100 text-amber-700' : 'bg-emerald-500 text-white' }}">{{ $n->is_active ? 'Deactivate' : 'Activate' }}</button>
        </form>
        <form method="POST" action="{{ route('nozzles.destroy', $n) }}" onsubmit="return confirm('Ye nozzle delete karen?')">@csrf
          <button class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 font-extrabold whitespace-nowrap">Delete</button>
        </form>
      </div>
      @empty
      <p class="text-center text-slate-500 py-6 text-sm">Koi nozzle nahi hai — upar se + Add Nozzle karen.</p>
      @endforelse
    </div>
    <p class="px-5 py-2.5 text-[11px] text-slate-400 border-t border-slate-100">Deactive nozzle entry sheet par nazar nahi ayega. History wala nozzle delete nahi hoga, deactivate karen.</p>
  </div>
</div>
@include('partials.enter-next')
    <script>
        (function () {
            const rows = document.querySelectorAll('.nozzle-row');
            function fmt(n, d) { return n.toLocaleString('en-US', {minimumFractionDigits: d, maximumFractionDigits: d}); }
            function recalc() {
                let totalNet = 0, totalAmount = 0;
                rows.forEach(function (row) {
                    const opening = parseFloat(row.dataset.opening) || 0;
                    const rate = parseFloat(row.dataset.rate) || 0;
                    const closingRaw = row.querySelector('.closing-input').value;
                    const closing = closingRaw === '' ? opening : (parseFloat(closingRaw) || 0);
                    const test = parseFloat(row.querySelector('.test-input').value) || 0;
                    const sales = Math.max(closing - opening, 0);
                    const net = Math.max(sales - test, 0);
                    const amount = net * rate;
                    row.querySelector('.sales-cell').textContent = fmt(sales, 2);
                    row.querySelector('.net-cell').textContent = fmt(net, 2);
                    row.querySelector('.amount-cell').textContent = 'Rs. ' + fmt(amount, 0);
                    totalNet += net; totalAmount += amount;
                });
                let lubTotal = 0;
                document.querySelectorAll('.lub-row').forEach(function (row) {
                    const qty = parseFloat(row.querySelector('.lub-qty').value) || 0;
                    const amt = qty * (parseFloat(row.dataset.price) || 0);
                    lubTotal += amt;
                    row.querySelector('.lub-amount').textContent = 'Rs. ' + fmt(amt, 0);
                });
                const totalSale = totalAmount + lubTotal;
                const other = ['psoAmount','bankAmount','udharAmount'].reduce(function (sum, id) {
                    const el = document.getElementById(id); return sum + (el ? (parseFloat(el.value) || 0) : 0);
                }, 0);
                const cashEl = document.getElementById('cashAmount');
                if (cashEl) cashEl.value = Math.max(totalSale - other, 0).toFixed(2);
                const ts = document.getElementById('totalSale');
                if (ts) ts.textContent = 'Rs. ' + fmt(totalSale, 0);
                const tn = document.getElementById('totalNet');
                const ta = document.getElementById('totalAmount');
                if (tn) tn.textContent = fmt(totalNet, 2) + ' Litre';
                if (ta) ta.textContent = 'Rs. ' + fmt(totalAmount, 0);
            }
            rows.forEach(function (row) {
                row.querySelectorAll('input').forEach(function (input) { input.addEventListener('input', recalc); });
            });
            document.querySelectorAll('.lub-qty, .pay-input').forEach(function (input) { input.addEventListener('input', recalc); });
            recalc();
        })();
    </script>
@endsection
