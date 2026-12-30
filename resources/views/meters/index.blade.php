@extends('layouts.dashboard')

@section('title', ((auth()->user()?->tenant?->hasFuelType('cng') ?? true) ? 'Meter Readings & CNG' : 'Meter Readings') . ' — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Meter-Based Sales{{ (auth()->user()->tenant?->hasFuelType('cng') ?? true) ? ' & CNG Readings' : '' }}</h2>
            <p class="text-xs sm:text-sm text-slate-500">Record nozzle meter readings with automatic litre/amount calculation, rollover support, and duplicate protection.</p>
        </div>
        @if ($simpleMode !== 'index')
            <a href="{{ route('meters.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-navy-800 text-xs font-bold hover:bg-slate-50">Back to Meter Readings</a>
        @endif
    </div>

    @if ($simpleMode === 'reading')
        {{-- Petrol/Diesel Nozzle Meter Reading --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Record Nozzle Meter Reading</h3>
            <form method="POST" action="{{ route('meters.reading') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <select name="nozzle_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($nozzles as $n)
                        <option value="{{ $n->id }}">
                            {{ $n->station->code }} • {{ $n->dispenser->name }} — {{ $n->name }} ({{ $n->product->name }} | Prev: {{ $n->current_reading }})
                        </option>
                    @endforeach
                </select>
                <div class="grid grid-cols-3 gap-2">
                    <input type="number" step="0.01" name="current_reading" required placeholder="Current Reading" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="date" name="reading_date" value="{{ date('Y-m-d') }}" required class="px-3 py-2 rounded-xl border border-slate-300">
                    <select name="shift_label" class="px-3 py-2 rounded-xl border border-slate-300">
                        <option value="Morning">Morning</option>
                        <option value="Evening">Evening</option>
                        <option value="Night">Night</option>
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600">
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="is_rollover" value="1" class="rounded border-slate-300"> Meter Rollover
                    </label>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="is_replacement" value="1" class="rounded border-slate-300"> Meter Replacement
                    </label>
                </div>
                <input type="text" name="notes" placeholder="Optional notes" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">
                    Submit Meter Reading
                </button>
            </form>
        </div>
    @endif

    @if ($simpleMode === 'cng' && auth()->user()->tenant?->hasFuelType('cng'))
        {{-- CNG Compressor & Meter Reading --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Record CNG Meter &amp; Compressor Reading</h3>
            @if ($cngProducts->isNotEmpty())
                <form method="POST" action="{{ route('meters.cng') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                    @csrf
                    <select name="product_id" id="cngProduct" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($cngProducts as $cp)
                            <option value="{{ $cp->id }}">{{ $cp->station->name }} — {{ $cp->name }} (Rs. {{ $cp->selling_price }}/Kg)</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-3">
                        <input type="text" name="compressor_name" id="cngCompressor" list="cngCompressors" required placeholder="Compressor Name (e.g. Comp-1)" class="px-3 py-2 rounded-xl border border-slate-300">
                        <datalist id="cngCompressors">
                            @foreach ($cngCompressors as $compressor)
                                <option value="{{ $compressor }}"></option>
                            @endforeach
                        </datalist>
                        <input type="number" step="0.01" name="pressure_bar" placeholder="Pressure (Bar)" class="px-3 py-2 rounded-xl border border-slate-300">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="number" step="0.01" name="previous_meter" id="cngPrevious" required placeholder="Prev Meter (Kg)" class="px-3 py-2 rounded-xl border border-slate-300">
                        <input type="number" step="0.01" name="current_meter" required placeholder="Curr Meter (Kg)" class="px-3 py-2 rounded-xl border border-slate-300">
                        <input type="date" name="reading_date" value="{{ date('Y-m-d') }}" required class="px-3 py-2 rounded-xl border border-slate-300">
                    </div>
                    <p id="cngChainHint" class="text-[11px] text-slate-500">Previous meter continues from the last reading of the same compressor (chain). For a new compressor, enter its opening meter.</p>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold">
                        Submit CNG Reading
                    </button>
                </form>
            @else
                <p class="text-xs text-slate-500">No CNG products configured for the selected station(s).</p>
            @endif
        </div>

        <script>
            // CNG chain prefill: previous meter = last current meter for
            // the selected product + compressor (locked when a chain exists).
            (function () {
                var lastReadings = @json($lastCngReadings);
                var product = document.getElementById('cngProduct');
                var compressor = document.getElementById('cngCompressor');
                var previous = document.getElementById('cngPrevious');
                var hint = document.getElementById('cngChainHint');
                if (!product || !compressor || !previous) return;

                function refresh() {
                    var match = lastReadings.find(function (r) {
                        return String(r.product_id) === String(product.value)
                            && r.compressor_name === compressor.value.trim();
                    });
                    if (match) {
                        previous.value = match.current_meter;
                        previous.readOnly = true;
                        previous.classList.add('bg-slate-100');
                        hint.textContent = 'Chain: previous meter locked to last reading (' + match.current_meter + ' Kg on ' + match.reading_date + '). Enter only the current meter.';
                    } else {
                        previous.readOnly = false;
                        previous.classList.remove('bg-slate-100');
                        hint.textContent = 'New compressor chain: enter its opening meter as previous. Next readings will continue from here automatically.';
                    }
                }

                product.addEventListener('change', refresh);
                compressor.addEventListener('input', refresh);
                compressor.addEventListener('change', refresh);
                refresh();
            })();
        </script>
    @endif

    @if ($simpleMode === 'index')
        @can('sales.create')
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('meters.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">+ Record Meter Reading</a>
                @if (auth()->user()->tenant?->hasFuelType('cng'))
                    <a href="{{ route('meters.cng.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold">+ Record CNG Reading</a>
                @endif
            </div>
        @endcan

        {{-- Meter History Table --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Recent Nozzle Readings', 'subtitle' => 'Meter readings aur litres sold', 'chips' => [['all', 'All'], ['morning', 'Morning'], ['evening', 'Evening'], ['night', 'Night']]])
            <div class="pf-cards" data-pf-cards>
                @forelse ($readings as $r)
                    <x-mobile-card :title="$r->nozzle->name" :subtitle="$r->reading_date->format('d M Y') . ' (' . $r->shift_label . ') • ' . $r->station->code . ' • ' . $r->previous_reading . ' → ' . $r->current_reading . ' • ' . number_format($r->quantity_sold, 2) . ' L'" :amount="'Rs. ' . number_format($r->total_amount, 2)" :pill="$r->shift_label" pill-type="blue" :status="strtolower($r->shift_label)" :today="$r->reading_date->isToday()"></x-mobile-card>
                @empty
                    <div class="pf-empty">No meter readings recorded yet.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $readings->links() }}</div>
        </section>
        <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Recent Nozzle Readings</h3>
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 text-xs">
                        <th class="pb-2.5 font-bold w-10">S.No</th>
                        <th class="pb-2.5 font-bold">Date / Shift</th>
                        <th class="pb-2.5 font-bold">Nozzle</th>
                        <th class="pb-2.5 font-bold">Prev → Curr</th>
                        <th class="pb-2.5 font-bold">Litres Sold</th>
                        <th class="pb-2.5 font-bold text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($readings as $r)
                        <tr>
                            <td class="py-2.5 text-slate-400 font-semibold">{{ $readings->firstItem() + $loop->index }}</td>
                            <td class="py-2.5">{{ $r->reading_date->format('d M Y') }} <span class="text-xs text-slate-500">({{ $r->shift_label }})</span></td>
                            <td class="py-2.5 font-bold text-navy-800">{{ $r->nozzle->name }} • {{ $r->station->code }}</td>
                            <td class="py-2.5 text-slate-600">{{ $r->previous_reading }} → {{ $r->current_reading }}</td>
                            <td class="py-2.5 font-semibold text-emerald-600">{{ number_format($r->quantity_sold, 2) }} L</td>
                            <td class="py-2.5 text-right font-extrabold text-navy-800">Rs. {{ number_format($r->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No meter readings recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $readings->links() }}</div>
        </div>
        @if (auth()->user()->tenant?->hasFuelType('cng'))
        {{-- CNG History Table --}}
        <section class="pf-mobile" data-pf-list>
            @include('partials.mobile-list-head', ['title' => 'Recent CNG Readings', 'subtitle' => 'Compressor meter aur Kg sold', 'chips' => [['all', 'All'], ['today', 'Today']]])
            <div class="pf-cards" data-pf-cards>
                @forelse ($cngReadings as $r)
                    <x-mobile-card :title="$r->compressor_name" :subtitle="$r->reading_date->format('d M Y') . ' • ' . $r->station->code . ' • ' . number_format($r->previous_meter, 2) . ' → ' . number_format($r->current_meter, 2) . ' Kg • ' . number_format($r->kg_sold, 2) . ' Kg Sold'" :amount="'Rs. ' . number_format($r->total_amount, 2)" pill="CNG" pill-type="blue" :status="$r->reading_date->isToday() ? 'today' : 'older'" :today="$r->reading_date->isToday()"></x-mobile-card>
                @empty
                    <div class="pf-empty">No CNG readings recorded yet.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $cngReadings->links() }}</div>
        </section>
        <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Recent CNG Readings</h3>
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 text-xs">
                        <th class="pb-2.5 font-bold w-10">S.No</th>
                        <th class="pb-2.5 font-bold">Date</th>
                        <th class="pb-2.5 font-bold">Compressor</th>
                        <th class="pb-2.5 font-bold">Prev → Curr (Kg)</th>
                        <th class="pb-2.5 font-bold">Kg Sold</th>
                        <th class="pb-2.5 font-bold text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cngReadings as $r)
                        <tr>
                            <td class="py-2.5 text-slate-400 font-semibold">{{ $cngReadings->firstItem() + $loop->index }}</td>
                            <td class="py-2.5">{{ $r->reading_date->format('d M Y') }}</td>
                            <td class="py-2.5 font-bold text-navy-800">{{ $r->compressor_name }} • {{ $r->station->code }}</td>
                            <td class="py-2.5 text-slate-600">{{ number_format($r->previous_meter, 2) }} → {{ number_format($r->current_meter, 2) }}</td>
                            <td class="py-2.5 font-semibold text-emerald-600">{{ number_format($r->kg_sold, 2) }} Kg</td>
                            <td class="py-2.5 text-right font-extrabold text-navy-800">Rs. {{ number_format($r->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No CNG readings recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $cngReadings->links() }}</div>
        </div>
        @endif
    @endif
@endsection
