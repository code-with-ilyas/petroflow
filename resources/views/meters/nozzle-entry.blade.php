@extends('layouts.dashboard')

@section('hide_sidebar', '1')
@section('flow_title', 'Daily Nozzle Entry')
@section('title', 'Daily Nozzle Entry — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
<div class="flex-1 min-h-0 flex flex-col gap-2 overflow-hidden">
    <div class="flex flex-wrap items-center justify-end gap-2">
        <span class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-extrabold whitespace-nowrap">Active Nozzles {{ $nozzles->count() }} / {{ $totalNozzles }}</span>
        <form method="POST" action="{{ route('nozzle-entry.add') }}" data-enter-next class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="station_id" value="{{ $station->id }}">
            <select name="product_id" required class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white">
                @foreach ($fuelProducts as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-extrabold whitespace-nowrap">+ Add Nozzle</button>
        </form>
        <button type="button" onclick="document.getElementById('manageNozzles').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold whitespace-nowrap">Manage Nozzles</button>
        <form method="POST" action="{{ route('nozzle-entry.setup') }}">
            @csrf
            <input type="hidden" name="station_id" value="{{ $station->id }}">
            <button type="submit" class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-extrabold whitespace-nowrap">Setup 12 Nozzles</button>
        </form>
    </div>

    {{-- Entry Setting: clear option --}}
    <div class="rounded-2xl bg-gradient-to-r from-navy-800 via-navy-700 to-emerald-600 shadow-lg p-2.5">
        <form method="POST" action="{{ route('nozzle-entry.mode') }}" data-enter-next class="flex flex-wrap items-center gap-3 text-xs">
            @csrf
            <input type="hidden" name="station_id" value="{{ $station->id }}">
            <span class="font-extrabold text-white whitespace-nowrap">⚙ Entry Setting</span>
            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border {{ $mode === 'one_shift' ? 'border-emerald-300 bg-white text-emerald-700 shadow' : 'border-white/30 bg-white/10 text-white' }} font-bold whitespace-nowrap cursor-pointer">
                <input type="radio" name="nozzle_entry_mode" value="one_shift" @checked($mode === 'one_shift')> One Shift — roz ek entry
            </label>
            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border {{ $mode === 'shift_wise' ? 'border-emerald-300 bg-white text-emerald-700 shadow' : 'border-white/30 bg-white/10 text-white' }} font-bold whitespace-nowrap cursor-pointer">
                <input type="radio" name="nozzle_entry_mode" value="shift_wise" @checked($mode === 'shift_wise')> Shift Wise — Morning / Evening / Night
            </label>
            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border {{ $closingLock ? 'border-red-300 bg-white text-red-700 shadow' : 'border-white/30 bg-white/10 text-white' }} font-bold whitespace-nowrap cursor-pointer" title="Tick ho to approved daily closing wali date par entry band hogi. Tick na ho to lock nahi lagega.">
                <input type="hidden" name="closing_lock_enabled" value="0">
                <input type="checkbox" name="closing_lock_enabled" value="1" @checked($closingLock)> Approved Closing Lock
            </label>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold whitespace-nowrap">Save Setting</button>
            <span class="ml-auto px-3 py-1.5 rounded-full bg-white/15 text-white font-bold whitespace-nowrap">⛽ {{ $station->name }}</span>
        </form>
    </div>

    @if ($nozzles->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-8 text-center">
            <p class="font-extrabold text-navy-800">Abhi koi Active nozzle nahi hai.</p>
            <p class="text-xs text-slate-500 mt-1">Upar product select karke “+ Add Nozzle” dabayen — nozzle ki koi limit nahi, jitne chahiye add karen.</p>
            <a href="{{ route('dispensers.index') }}" class="inline-block mt-4 px-4 py-2 rounded-xl bg-emerald-500 text-white text-xs font-extrabold">Dispensers &amp; Nozzles</a>
        </div>
    @else
    <form method="POST" action="{{ route('nozzle-entry.store') }}" data-enter-next class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden flex-1 min-h-0 flex flex-col">
        @csrf
        <input type="hidden" name="station_id" value="{{ $station->id }}">
        <div class="flex flex-wrap items-center gap-3 p-2.5 border-b border-slate-100 text-xs">
            <label class="font-extrabold text-navy-800 whitespace-nowrap">Date
                <input type="date" name="reading_date" value="{{ old('reading_date', date('Y-m-d')) }}" required class="ml-2 px-3 py-2 rounded-xl border border-slate-300">
            </label>
            @if ($mode === 'shift_wise')
                <label class="font-extrabold text-navy-800 whitespace-nowrap">Shift
                    <select name="shift_label" class="ml-2 px-3 py-2 rounded-xl border border-slate-300">
                        @foreach (['Morning', 'Evening', 'Night'] as $shift)
                            <option value="{{ $shift }}" @selected(old('shift_label') === $shift)>{{ $shift }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <span class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold whitespace-nowrap">One Shift — Daily Entry</span>
            @endif
            <span class="ml-auto text-slate-400 whitespace-nowrap">Test litre sale se minus hoga, wapas tank mein jata hai.</span>
        </div>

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

        <div class="flex flex-wrap items-center justify-between gap-3 p-2.5 border-t border-slate-100">
            <p class="text-[11px] text-slate-400">Save karne se stock aur sale khud update honge. Ek date/shift ki entry dobara save nahi hogi.</p>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-extrabold whitespace-nowrap">Save Nozzle Entry → Cash Sale</button>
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
                const tn = document.getElementById('totalNet');
                const ta = document.getElementById('totalAmount');
                if (tn) tn.textContent = fmt(totalNet, 2) + ' Litre';
                if (ta) ta.textContent = 'Rs. ' + fmt(totalAmount, 0);
            }
            rows.forEach(function (row) {
                row.querySelectorAll('input').forEach(function (input) { input.addEventListener('input', recalc); });
            });
            recalc();
        })();
    </script>
@endsection
