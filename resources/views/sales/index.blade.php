@extends('layouts.dashboard')

@section('title', 'Manual & Meter Sales — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">Sales &amp; POS Billing</h2>
        <p class="text-xs sm:text-sm text-slate-500">Create manual or credit sales for fuels &amp; lubricants with live customer remaining credit limit and stock updates.</p>
    </div>

    @if (session('receipt_id'))
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-bold text-emerald-800">Sale record ho gayi — receipt print karen?</p>
            <div class="flex items-center gap-2">
                <a href="{{ route('sales.receipt', session('receipt_id')) }}?auto=1" target="_blank" class="px-4 py-2 rounded-xl bg-[#0b2545] hover:bg-[#081c36] text-white text-xs font-bold">Print Receipt (A4)</a>
                <a href="{{ route('sales.receipt', session('receipt_id')) }}?auto=1&paper=thermal" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">Thermal 80mm</a>
            </div>
        </div>
    @endif

    {{-- New Manual Sale --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-3">
        <h3 class="text-base font-extrabold text-navy-800">New Manual Sale</h3>
        <form method="POST" action="{{ route('sales.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            @csrf
            <select name="product_id" id="sale_product_id" required onchange="fillPrice(this)" class="lg:col-span-2 px-3 py-2 rounded-xl border border-slate-300">
                @foreach ($products as $p)
                    <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}">
                        {{ $p->station->code }} • {{ $p->name }} (Rs. {{ $p->selling_price }}/{{ $p->unit }})
                    </option>
                @endforeach
            </select>
            <input type="number" step="0.01" name="quantity" required placeholder="Quantity" class="px-3 py-2 rounded-xl border border-slate-300">
            <input type="number" step="0.01" name="unit_price" id="sale_unit_price" value="{{ $products->first()?->selling_price ?? 0 }}" required placeholder="Unit Price" class="px-3 py-2 rounded-xl border border-slate-300">
            <select name="payment_method" required class="px-3 py-2 rounded-xl border border-slate-300">
                <option value="cash">Cash</option>
                <option value="card">Card</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="credit">Credit (Udhar)</option>
            </select>
            <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                Record Sale
            </button>

            {{-- Searchable Customer Select + Live Remaining Credit Limit --}}
            <div class="sm:col-span-2 lg:col-span-6 grid sm:grid-cols-3 gap-3 items-center pt-1">
                <input
                    type="text"
                    id="customerSearchInput"
                    oninput="filterCustomerOptions(this.value)"
                    placeholder="Search customer by name or vehicle..."
                    class="px-3 py-2 rounded-xl border border-slate-300 bg-surface text-xs"
                >
                <select name="customer_id" id="sale_customer_id" onchange="updateCustomerLimitInfo(this)" class="px-3 py-2 rounded-xl border border-slate-300 text-xs">
                    <option value="" data-remaining="" data-balance="" data-limit="">Walk-in / Optional Customer</option>
                    @foreach ($customers as $cust)
                        @php
                            $remaining = (float) $cust->credit_limit > 0
                                ? max(0, (float) $cust->credit_limit - (float) $cust->balance)
                                : null;
                        @endphp
                        <option
                            value="{{ $cust->id }}"
                            data-search="{{ strtolower($cust->name . ' ' . ($cust->vehicle_no ?? '')) }}"
                            data-remaining="{{ $remaining !== null ? number_format($remaining, 2) : 'Unlimited' }}"
                            data-balance="{{ number_format((float) $cust->balance, 2) }}"
                            data-limit="{{ (float) $cust->credit_limit > 0 ? number_format((float) $cust->credit_limit, 2) : 'Unlimited' }}"
                        >
                            {{ $cust->name }} {{ $cust->vehicle_no ? '(' . $cust->vehicle_no . ')' : '' }} — Remaining: {{ $remaining !== null ? 'Rs. ' . number_format($remaining) : 'Unlimited' }}
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('customers.index') }}#add-customer" class="btn-action btn-save justify-self-start">+ Add New Customer</a>
                <div id="customerLimitBadge" class="hidden px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold">
                    Remaining Limit: <span id="remLimitVal"></span> | Udhar: <span id="currBalVal"></span>
                </div>
            </div>
        </form>
    </div>

    {{-- Sales Ledger --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Sales History</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Invoice</th>
                    <th class="pb-2.5 font-bold">Customer</th>
                    <th class="pb-2.5 font-bold">Product</th>
                    <th class="pb-2.5 font-bold">Qty</th>
                    <th class="pb-2.5 font-bold">Payment</th>
                    <th class="pb-2.5 font-bold">Total</th>
                    <th class="pb-2.5 font-bold">Status</th>
                    <th class="pb-2.5 font-bold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($sales as $s)
                    <tr>
                        <td class="py-3 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
                        <td class="py-3 font-bold text-navy-800">
                            {{ $s->invoice_no }}
                            <span class="block text-[10px] text-slate-400">{{ $s->station->name }} • {{ strtoupper($s->sale_type) }}</span>
                        </td>
                        <td class="py-3 font-semibold text-navy-800">
                            {{ $s->customer?->name ?? ($s->customer_name ?: 'Walk-in') }}
                        </td>
                        <td class="py-3">{{ $s->product->name }}</td>
                        <td class="py-3">{{ number_format($s->quantity, 2) }} {{ $s->product->unit }}</td>
                        <td class="py-3 uppercase text-xs font-semibold text-slate-600">{{ str_replace('_', ' ', $s->payment_method) }}</td>
                        <td class="py-3 font-extrabold text-navy-800">Rs. {{ number_format($s->total_amount, 2) }}</td>
                        <td class="py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $s->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ ucfirst($s->status) }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <div class="action-row">
                            <a href="{{ route('sales.receipt', $s) }}?auto=1" target="_blank" class="btn-action btn-print">Print</a>
                            @if ($s->status === 'completed')
                                <form method="POST" action="{{ route('sales.reverse', $s) }}" class="inline-flex items-center gap-1">
                                    @csrf
                                    <input type="hidden" name="reversal_reason" value="Manual reversal">
                                    <button type="submit" class="btn-action btn-reverse">Reverse</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Reversed</span>
                            @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-4 text-slate-500 text-xs">No sales recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $sales->links() }}</div>
    </div>

    <script>
        function fillPrice(select) {
            const option = select.options[select.selectedIndex];
            if (option && option.dataset.price) {
                document.getElementById('sale_unit_price').value = option.dataset.price;
            }
        }

        function filterCustomerOptions(query) {
            const q = query.trim().toLowerCase();
            const select = document.getElementById('sale_customer_id');
            let firstMatchIndex = -1;

            Array.from(select.options).forEach((opt, idx) => {
                if (idx === 0) {
                    opt.hidden = false;
                    return;
                }
                const text = (opt.dataset.search || opt.textContent).toLowerCase();
                const matches = q === '' || text.includes(q);
                opt.hidden = !matches;
                if (matches && firstMatchIndex === -1) {
                    firstMatchIndex = idx;
                }
            });

            if (q !== '' && firstMatchIndex !== -1) {
                select.selectedIndex = firstMatchIndex;
                updateCustomerLimitInfo(select);
            }
        }

        function updateCustomerLimitInfo(select) {
            const opt = select.options[select.selectedIndex];
            const badge = document.getElementById('customerLimitBadge');
            if (!opt || !opt.value) {
                badge.classList.add('hidden');
                return;
            }
            document.getElementById('remLimitVal').textContent = opt.dataset.remaining === 'Unlimited' ? 'Unlimited' : ('Rs. ' + opt.dataset.remaining);
            document.getElementById('currBalVal').textContent = 'Rs. ' + opt.dataset.balance;
            badge.classList.remove('hidden');
        }
    </script>
@endsection
