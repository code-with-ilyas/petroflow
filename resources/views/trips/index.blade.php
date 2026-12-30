@extends('layouts.dashboard')

@section('title', 'Driver Trips & Fuel Sales — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Driver Trips &amp; Fleet Fuel Sales</h2>
            <p class="text-xs sm:text-sm text-slate-500">Dispatch driver trips, issue fuel directly with automatic POS sale &amp; stock deduction, and print trip slips.</p>
        </div>
        @if (($simpleMode ?? 'index') === 'index')
            <div class="flex flex-wrap gap-2 self-start sm:self-auto">
                <a href="{{ route('trips.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">+ Add Trip</a>
                <a href="{{ route('drivers.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">
                    Manage Saved Drivers →
                </a>
            </div>
        @else
            <a href="{{ route('trips.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-bold shadow-sm self-start sm:self-auto">Back to Trips</a>
        @endif
    </div>

    {{-- KPI Strip --}}
    @if (($simpleMode ?? 'index') === 'index')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Total Trips</div>
            <div class="text-2xl font-extrabold text-navy-800 mt-1">{{ $totalTripsCount }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Ongoing Trips</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $ongoingTripsCount }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Total Fuel Issued</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($totalLitresIssued, 2) }} L</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4">
            <div class="text-xs font-bold text-slate-400 uppercase">Linked Trip Sales</div>
            <div class="text-2xl font-extrabold text-navy-800 mt-1">Rs. {{ number_format($totalTripSales, 2) }}</div>
        </div>
    </div>
    @endif

    {{-- Create Driver Trip + Auto Fuel Sale --}}
    @if (($simpleMode ?? 'index') === 'create')
    @can('sales.create')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Dispatch New Driver Trip (Auto-Records Fuel Sale)</h3>
            <form method="POST" action="{{ route('trips.store') }}" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs" data-pf-mode="create">
                @csrf
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Station</label>
                    <select id="trip_station_id" name="station_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}" {{ ($activeStation && $activeStation->id === $st->id) ? 'selected' : '' }}>{{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Saved Driver (Auto-Fill)</label>
                    <select id="trip_driver_id" name="driver_id" onchange="fillTripDriver(this)" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        <option value="">One-time / Custom Driver</option>
                        @foreach ($drivers as $drv)
                            <option value="{{ $drv->id }}"
                                data-name="{{ $drv->name }}"
                                data-phone="{{ $drv->phone ?? '' }}"
                                data-vehicle="{{ $drv->vehicle_no ?? '' }}"
                                data-station="{{ $drv->station_id }}"
                                data-route-from="{{ $drv->default_route_from ?? '' }}"
                                data-route-to="{{ $drv->default_route_to ?? '' }}"
                                data-allowance="{{ $drv->default_allowance ?? 0 }}">
                                {{ $drv->name }} ({{ $drv->vehicle_no ?: ($drv->phone ?: 'Saved') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Driver Name</label>
                    <input id="trip_driver_name" type="text" name="driver_name" required placeholder="e.g. Muhammad Usman" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Driver Phone</label>
                    <input id="trip_driver_phone" type="text" name="driver_phone" placeholder="0300-1234567" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Vehicle / Tanker No</label>
                    <input id="trip_vehicle_no" type="text" name="vehicle_no" required placeholder="e.g. TLP-452" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>

                <div>
                    <label class="block font-bold text-slate-600 mb-1">Route From</label>
                    <input id="trip_route_from" type="text" name="route_from" required placeholder="e.g. Lahore Pump" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Route To</label>
                    <input id="trip_route_to" type="text" name="route_to" required placeholder="e.g. Multan Depot" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Trip Date</label>
                    <input type="date" name="trip_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Fleet Customer (Optional / Udhar)</label>
                    <select name="customer_id" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        <option value="">Walk-in / Company Vehicle</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} (Udhar: Rs. {{ number_format($c->balance) }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-600 mb-1">Fuel Product</label>
                    <select id="trip_product_id" name="product_id" onchange="syncTripFuelPrice()" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        <option value="">No Fuel Issued</option>
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}">{{ $p->name }} (Rs. {{ $p->selling_price }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Fuel Litres / Qty Issued</label>
                    <input id="trip_litres" type="number" step="0.01" min="0" name="litres_issued" value="0" oninput="calcTripTotal()" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Unit Price (Rs.)</label>
                    <input id="trip_unit_price" type="number" step="0.01" min="0" name="unit_price" value="0" oninput="calcTripTotal()" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Payment Method <span id="tripTotalBadge" class="text-emerald-600 ml-1"></span></label>
                    <select name="payment_method" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        <option value="cash">Cash</option>
                        <option value="credit">Credit (Udhar)</option>
                        <option value="card">Card / POS</option>
                        <option value="bank_transfer">Bank Transfer</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-600 mb-1">Driver Allowance / Bhatta (Rs.)</label>
                    <input id="trip_allowance" type="number" step="0.01" min="0" name="trip_allowance" value="0" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1">Notes</label>
                    <input type="text" name="notes" placeholder="Optional cargo or dispatch remarks..." class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Dispatch Trip &amp; Sale</button>
                </div>
            </form>
        </div>
    @endcan
    @endif

    {{-- Trips Table --}}
    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Driver Trips Ledger', 'subtitle' => 'Route, fuel aur allowance', 'chips' => [['all', 'All'], ['ongoing', 'Ongoing'], ['completed', 'Completed'], ['cancelled', 'Cancelled']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($trips as $trip)
                @php
                    $pfSubtitle = collect([
                        $trip->trip_no,
                        $trip->trip_date->format('d M Y') . ' • ' . $trip->station->code,
                        $trip->vehicle_no . ($trip->driver_phone ? ' • ' . $trip->driver_phone : ''),
                        $trip->route_from . ' → ' . $trip->route_to,
                        $trip->customer ? 'Client: ' . $trip->customer->name : null,
                        $trip->litres_issued > 0 ? number_format($trip->litres_issued, 2) . ' L • ' . ($trip->sale?->invoice_no ?? 'Linked') . ' (' . strtoupper($trip->payment_method) . ')' : 'No fuel issued',
                        'Allowance Rs. ' . number_format($trip->trip_allowance, 2),
                    ])->filter()->implode(' • ');
                @endphp
                <x-mobile-card :title="$trip->driver_name" :subtitle="$pfSubtitle" :amount="$trip->litres_issued > 0 ? 'Rs. ' . number_format($trip->fuel_amount, 2) : null" :pill="ucfirst($trip->status)" :pill-type="$trip->status === 'completed' ? 'green' : ($trip->status === 'cancelled' ? 'red' : 'orange')" :status="$trip->status" :today="$trip->trip_date->isToday()">
                    @if ($trip->status === 'ongoing')
                        <form class="pf-act-form" method="POST" action="{{ route('trips.status', $trip) }}">
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="pf-act pf-act-green">Complete</button>
                        </form>
                    @endif
                    <a href="{{ route('trips.print', ['trip' => $trip, 'auto' => 1]) }}" target="_blank" class="pf-act pf-act-blue">Print Slip</a>
                </x-mobile-card>
            @empty
                <div class="pf-empty">No driver trips recorded yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $trips->links() }}</div>
    </section>
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Driver Trips Ledger</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Trip # &amp; Date</th>
                    <th class="pb-2.5 font-bold">Driver &amp; Vehicle</th>
                    <th class="pb-2.5 font-bold">Route</th>
                    <th class="pb-2.5 font-bold">Fuel &amp; Linked Sale</th>
                    <th class="pb-2.5 font-bold">Allowance</th>
                    <th class="pb-2.5 font-bold">Status</th>
                    <th class="pb-2.5 font-bold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($trips as $trip)
                    <tr>
                        <td class="py-3 text-slate-400 font-semibold">{{ $trips->firstItem() + $loop->index }}</td>
                        <td class="py-3">
                            <div class="font-bold text-navy-800">{{ $trip->trip_no }}</div>
                            <div class="text-[11px] text-slate-400">{{ $trip->trip_date->format('d M Y') }} &bull; {{ $trip->station->code }}</div>
                        </td>
                        <td class="py-3">
                            <div class="font-bold text-navy-800">{{ $trip->driver_name }}</div>
                            <div class="text-xs text-slate-500">{{ $trip->vehicle_no }} {{ $trip->driver_phone ? '• ' . $trip->driver_phone : '' }}</div>
                        </td>
                        <td class="py-3 text-xs">
                            <span class="font-semibold text-navy-800">{{ $trip->route_from }}</span> → <span class="font-semibold text-emerald-700">{{ $trip->route_to }}</span>
                            @if ($trip->customer)
                                <div class="text-[11px] text-slate-500">Client: {{ $trip->customer->name }}</div>
                            @endif
                        </td>
                        <td class="py-3 text-xs">
                            @if ($trip->litres_issued > 0)
                                <div class="font-bold text-navy-800">{{ number_format($trip->litres_issued, 2) }} L &bull; Rs. {{ number_format($trip->fuel_amount, 2) }}</div>
                                <div class="text-[11px] text-emerald-600 font-semibold">{{ $trip->sale?->invoice_no ?? 'Linked' }} ({{ strtoupper($trip->payment_method) }})</div>
                            @else
                                <span class="text-slate-400">No fuel issued</span>
                            @endif
                        </td>
                        <td class="py-3 text-xs font-semibold text-slate-600">Rs. {{ number_format($trip->trip_allowance, 2) }}</td>
                        <td class="py-3">
                            @php
                                $badgeClass = match($trip->status) {
                                    'completed' => 'bg-emerald-50 text-emerald-700',
                                    'cancelled' => 'bg-red-50 text-red-700',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                {{ ucfirst($trip->status) }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if ($trip->status === 'ongoing')
                                    <form method="POST" action="{{ route('trips.status', $trip) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="btn-action btn-approve">Complete</button>
                                    </form>
                                @endif
                                <a href="{{ route('trips.print', ['trip' => $trip, 'auto' => 1]) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold">Print Slip</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-4 text-slate-500 text-xs">No driver trips recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $trips->links() }}</div>
    </div>
    @endif

    @if (($simpleMode ?? 'index') === 'create')
    <script>
        function fillTripDriver(sel) {
            const opt = sel.options[sel.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('trip_driver_name').value = opt.dataset.name || '';
            document.getElementById('trip_driver_phone').value = opt.dataset.phone || '';
            document.getElementById('trip_vehicle_no').value = opt.dataset.vehicle || '';
            if (opt.dataset.routeFrom) {
                document.getElementById('trip_route_from').value = opt.dataset.routeFrom;
            }
            if (opt.dataset.routeTo) {
                document.getElementById('trip_route_to').value = opt.dataset.routeTo;
            }
            if (opt.dataset.allowance) {
                document.getElementById('trip_allowance').value = opt.dataset.allowance;
            }
            if (opt.dataset.station) {
                const stSel = document.getElementById('trip_station_id');
                stSel.value = opt.dataset.station;
                stSel.dispatchEvent(new Event('change'));
            }
        }
        function syncTripFuelPrice() {
            const sel = document.getElementById('trip_product_id');
            const opt = sel.options[sel.selectedIndex];
            const priceInput = document.getElementById('trip_unit_price');
            priceInput.value = opt && opt.dataset.price ? opt.dataset.price : 0;
            calcTripTotal();
        }
        function calcTripTotal() {
            const qty = parseFloat(document.getElementById('trip_litres').value) || 0;
            const price = parseFloat(document.getElementById('trip_unit_price').value) || 0;
            const total = qty * price;
            document.getElementById('tripTotalBadge').textContent = total > 0 ? '(Total: Rs. ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ')' : '';
        }
    </script>
    @endif
@endsection
