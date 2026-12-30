@extends('layouts.dashboard')

@section('title', 'Customer Udhar & Credit — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="pf-page-head flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Customer Credit (Udhar) &amp; Recovery</h2>
            <p class="text-xs sm:text-sm text-slate-500">One-time customer registration, {{ collect(auth()->user()->tenant->fuelTypes())->map(fn ($t) => ['petrol' => 'Petrol', 'diesel' => 'Diesel', 'hobc' => 'HOBC', 'cng' => 'CNG', 'lubricants' => 'Lubricant'][$t])->implode('/') }} credit ledger, balances, and payment receipts.</p>
        </div>
        @if (($simpleMode ?? 'index') === 'index')
        <div class="flex flex-wrap gap-2 print:hidden">
            <a href="{{ route('customers.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">+ Add Customer</a>
            <a href="{{ route('customers.pay.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">Receive Payment</a>
            <a href="{{ route('customers.export-xlsx', ['customer_id' => $filterCustomerId ?: null]) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                Export Excel
            </a>
            <a href="{{ route('customers.print', ['customer_id' => $filterCustomerId ?: null, 'auto' => 1]) }}" target="_blank" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">
                Print Udhar Ledger
            </a>
        </div>
        @else
            <a href="{{ route('customers.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-bold shadow-sm print:hidden">Back to Customers</a>
        @endif
    </div>

    {{-- One-Time Customer Entry & Receive Payment --}}
    @if (in_array(($simpleMode ?? 'index'), ['create', 'pay']))
    <div class="grid lg:grid-cols-2 gap-5 print:hidden">
        @if (($simpleMode ?? 'index') === 'create')
        <div id="add-customer" class="bg-white rounded-2xl border-2 border-emerald-200 card-shadow p-5 scroll-mt-24 lg:col-span-2">
            <h3 class="text-base font-extrabold text-navy-800 mb-1">+ Add Customer Manually</h3>
            <p class="text-[11px] text-slate-500 mb-3">Walk-in ke ilawa regular/udhar customer yahan register karen — phir woh sale screen ke customer dropdown mein foran nazar ayega.</p>
            <form method="POST" action="{{ route('customers.store') }}" class="pf-entry-form grid grid-cols-2 gap-3 text-xs" data-pf-mode="create">
                @csrf
                <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($stations as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="name" required placeholder="Customer / Fleet Name" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="text" name="phone" placeholder="Phone Number" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="email" name="email" placeholder="Customer Email (for Udhar Khata)" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="text" name="vehicle_no" placeholder="Vehicle No. (e.g. LEA-9988)" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="text" name="cnic" placeholder="CNIC (optional)" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="text" name="address" placeholder="Address (optional)" class="col-span-2 px-3 py-2 rounded-xl border border-slate-300">
                <input type="number" step="0.01" min="0" name="credit_limit" required placeholder="Credit Limit (Rs.)" class="px-3 py-2 rounded-xl border border-slate-300">
                <input type="number" step="0.01" min="0" name="opening_balance" placeholder="Opening Udhar (Rs., optional)" class="px-3 py-2 rounded-xl border border-slate-300">
                @error('phone')<p class="col-span-2 text-red-600 font-bold">{{ $message }}</p>@enderror
                <button type="submit" class="col-span-2 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Add Customer</button>
            </form>
        </div>
        @endif

        @if (($simpleMode ?? 'index') === 'pay')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 lg:col-span-2">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Receive Udhar Payment</h3>
            <form method="POST" action="{{ route('customers.pay') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <select name="customer_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($allCustomers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} (Udhar: Rs. {{ number_format($c->balance) }})</option>
                        @endforeach
                    </select>
                    <select name="account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" step="0.01" name="amount" required placeholder="Amount (Rs.)" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="text" name="reference_no" placeholder="Receipt / Ref No." class="px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold">Record Payment</button>
            </form>
        </div>
        @endif
    </div>
    @endif

    {{-- Mobile: Design 1 Customer Khata Cards picture same-to-same --}}
    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Customer Udhar', 'subtitle' => 'Baqaya wale customers', 'chips' => [['all', 'All'], ['baqaya', 'Baqaya'], ['paid', 'Paid'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($customers as $c)
                <x-mobile-card :title="$c->name" :subtitle="'Customer khata' . ($c->phone ? ' • ' . $c->phone : '') . ($c->vehicle_no ? ' • ' . $c->vehicle_no : '')" :amount="'Rs ' . number_format($c->balance)" :pill="$c->balance > 0 ? 'Baqaya' : 'Paid'" :pill-type="$c->balance > 0 ? 'red' : 'green'" :status="$c->balance > 0 ? 'baqaya' : 'paid'" :today="$c->created_at?->isToday() ?? false">
                    @if ($c->phone)
                        <a class="pf-act pf-act-green" target="_blank" href="https://wa.me/{{ preg_replace('/\D+/', '', $c->phone) }}">WhatsApp</a>
                    @endif
                    <a class="pf-act pf-act-blue" target="_blank" href="{{ route('customers.print', ['customer_id' => $c->id, 'auto' => 1]) }}">PDF</a>
                    <a class="pf-act pf-act-orange" href="{{ route('customers.pay.create') }}">Payment</a>
                    <a class="pf-act pf-act-blue" href="{{ route('customers.edit', $c) }}">Edit</a>
                    <form class="pf-act-form" method="POST" action="{{ route('customers.destroy', $c) }}" onsubmit="return confirm('Customer {{ addslashes($c->name) }} delete karen? History ya udhar ho to delete nahi hoga, deactivate ho jayega.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="pf-act pf-act-red">Delete</button>
                    </form>
                    <form class="pf-card-form" method="POST" action="{{ route('customers.limit', $c) }}">
                        @csrf
                        <input type="number" step="0.01" name="credit_limit" value="{{ $c->credit_limit }}" aria-label="Credit Limit">
                        <button type="submit" class="pf-act pf-act-green">Save Limit</button>
                    </form>
                    <form class="pf-card-form" method="POST" action="{{ route('customers.email', $c) }}">
                        @csrf
                        <input type="email" name="email" value="{{ $c->email }}" required placeholder="email@..." aria-label="Customer Email">
                        <button type="submit" class="pf-act pf-act-blue">Email Khata</button>
                    </form>
                </x-mobile-card>
            @empty
                <div class="pf-empty">No customers registered yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $customers->links() }}</div>
    </section>
    @endif

    {{-- Registered Customers & Balances (Paginated) --}}
    @if (($simpleMode ?? 'index') === 'index')
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 class="text-base font-extrabold text-navy-800">Registered Customers &amp; Outstanding Udhar</h3>
            <div class="flex flex-wrap items-center gap-2 text-xs print:hidden">
                <input type="text" oninput="filterCustomerTable(this.value)" placeholder="Search name, phone, vehicle..." class="px-3 py-1.5 rounded-xl border border-slate-200 bg-surface">
                <form method="GET" action="{{ route('customers.index') }}" class="flex items-center gap-2">
                    <select name="customer_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200">
                        <option value="">All Customers</option>
                        @foreach ($allCustomers as $c)
                            <option value="{{ $c->id }}" {{ $filterCustomerId === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Customer</th>
                    <th class="pb-2 font-bold">Phone / Vehicle</th>
                    <th class="pb-2 font-bold">Station</th>
                    <th class="pb-2 font-bold">Credit Limit</th>
                    <th class="pb-2 font-bold text-right">Outstanding Udhar</th>
                    <th class="pb-2 font-bold text-right print:hidden">Send Khata</th>
                    <th class="pb-2 font-bold text-right print:hidden">Actions</th>
                </tr>
            </thead>
            <tbody id="customersTableBody" class="divide-y divide-slate-100">
                @forelse ($customers as $c)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $customers->firstItem() + $loop->index }}</td>
                        <td class="py-2.5 font-bold text-navy-800">{{ $c->name }}@unless($c->is_active) <span class="px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-extrabold">Inactive</span>@endunless</td>
                        <td class="py-2.5 text-xs text-slate-500">{{ $c->phone ?? '—' }} • {{ $c->vehicle_no ?? '—' }}</td>
                        <td class="py-2.5">{{ $c->station->name }}</td>
                        <td class="py-2.5">
                            <form method="POST" action="{{ route('customers.limit', $c) }}" class="action-row print:hidden">
                                @csrf
                                <input type="number" step="0.01" name="credit_limit" value="{{ $c->credit_limit }}" class="w-24 px-2 py-1 rounded-lg border border-slate-200 text-xs font-semibold">
                                <button type="submit" class="btn-action btn-save">Save</button>
                            </form>
                            <span class="hidden print:inline">Rs. {{ number_format($c->credit_limit, 2) }}</span>
                        </td>
                        <td class="py-2.5 text-right font-extrabold {{ $c->balance > 0 ? 'text-amber-600' : 'text-emerald-600' }}">Rs. {{ number_format($c->balance, 2) }}</td>
                        <td class="py-2.5 text-right print:hidden">
                            <form method="POST" action="{{ route('customers.email', $c) }}" class="action-row">
                                @csrf
                                <input type="email" name="email" value="{{ $c->email }}" required placeholder="email@..." class="w-36 px-2 py-1 rounded-lg border border-slate-200 text-xs">
                                <button type="submit" class="btn-action btn-email">Email</button>
                            </form>
                        </td>
                        <td class="py-2.5 text-right print:hidden">
                            <div class="action-row justify-end">
                                <a href="{{ route('customers.edit', $c) }}" class="btn-action btn-edit">Edit</a>
                                <form method="POST" action="{{ route('customers.destroy', $c) }}" onsubmit="return confirm('Customer {{ addslashes($c->name) }} delete karen? History ya udhar ho to delete nahi hoga, deactivate ho jayega.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No customers registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4 print:hidden">{{ $customers->links() }}</div>
    </div>
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        <div class="pf-section-label">Udhar Sales History</div>
        @include('partials.mobile-list-head', ['title' => '', 'subtitle' => '', 'chips' => [['all', 'All'], ['baqaya', 'Baqaya'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            @foreach ($creditSales as $cs)
                <x-mobile-card :title="$cs->customer?->name ?? ($cs->customer_name ?? 'Credit Customer')" :subtitle="$cs->product->name . ' • ' . number_format($cs->quantity, 2) . ' ' . $cs->product->unit . ' • ' . $cs->sold_at->format('d M Y')" :amount="'Rs ' . number_format($cs->total_amount)" pill="Baqaya" pill-type="red" status="baqaya" :today="$cs->sold_at->isToday()" />
            @endforeach
            @foreach (($dailyUdhar ?? collect()) as $du)
                <x-mobile-card :title="$du->customer?->name ?? 'Credit Customer'" :subtitle="'Daily Sale (Baqaya) • ' . \Illuminate\Support\Carbon::parse($du->sale_date)->format('d M Y')" :amount="'Rs ' . number_format($du->udhar_amount)" pill="Baqaya" pill-type="red" status="baqaya" :today="\Illuminate\Support\Carbon::parse($du->sale_date)->isToday()" />
            @endforeach
            @if ($creditSales->isEmpty() && ($dailyUdhar ?? collect())->isEmpty())
                <div class="pf-empty">No credit (udhar) sales recorded yet.</div>
            @endif
        </div>
    </section>
    @endif

    {{-- Udhar Fuel Sales History (Paginated) --}}
    @if (($simpleMode ?? 'index') === 'index')
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Udhar (Credit) Sales History</h3>
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500">
                    <th class="pb-2 font-bold">Date / Invoice</th>
                    <th class="pb-2 font-bold">Customer</th>
                    <th class="pb-2 font-bold">Fuel / Product</th>
                    <th class="pb-2 font-bold">Qty</th>
                    <th class="pb-2 font-bold text-right">Amount</th>
                </tr>
            </thead>
            <tbody id="customersTableBody" class="divide-y divide-slate-100">
                @foreach ($creditSales as $cs)
                    <tr>
                        <td class="py-2.5">
                            <span class="font-bold text-navy-800">{{ $cs->invoice_no }}</span>
                            <span class="block text-[10px] text-slate-400">{{ $cs->sold_at->format('d M Y H:i') }}</span>
                        </td>
                        <td class="py-2.5 font-semibold text-navy-800">{{ $cs->customer?->name ?? ($cs->customer_name ?? 'Credit Customer') }}</td>
                        <td class="py-2.5">{{ $cs->product->name }}</td>
                        <td class="py-2.5">{{ number_format($cs->quantity, 2) }} {{ $cs->product->unit }}</td>
                        <td class="py-2.5 text-right font-extrabold text-amber-600">Rs. {{ number_format($cs->total_amount, 2) }}</td>
                    </tr>
                @endforeach
                @foreach (($dailyUdhar ?? collect()) as $du)
                    <tr>
                        <td class="py-2.5">
                            <span class="font-bold text-navy-800">Daily Entry Udhar</span>
                            <span class="block text-[10px] text-slate-400">{{ \Illuminate\Support\Carbon::parse($du->sale_date)->format('d M Y') }} · {{ $du->shift_label }}</span>
                        </td>
                        <td class="py-2.5 font-semibold text-navy-800">{{ $du->customer?->name ?? 'Credit Customer' }}</td>
                        <td class="py-2.5">Daily Sale (Baqaya)</td>
                        <td class="py-2.5">—</td>
                        <td class="py-2.5 text-right font-extrabold text-amber-600">Rs. {{ number_format($du->udhar_amount, 2) }}</td>
                    </tr>
                @endforeach
                @if ($creditSales->isEmpty() && ($dailyUdhar ?? collect())->isEmpty())
                    <tr><td colspan="5" class="py-4 text-slate-500">No credit (udhar) sales recorded yet. Udhar Daily Entry page se record hota hai.</td></tr>
                @endif
            </tbody>
        </table>
        <div class="mt-4 print:hidden">{{ $creditSales->links() }}</div>
    </div>
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        <div class="pf-section-label">Payments Received</div>
        @include('partials.mobile-list-head', ['title' => '', 'subtitle' => '', 'chips' => [['all', 'All'], ['paid', 'Paid'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($payments as $pay)
                <x-mobile-card :title="$pay->customer->name" :subtitle="strtoupper($pay->payment_method) . ($pay->reference_no ? ' • ' . $pay->reference_no : '') . ' • ' . $pay->paid_at->format('d M Y')" :amount="'Rs ' . number_format($pay->amount)" pill="Paid" pill-type="green" status="paid" :today="$pay->paid_at->isToday()" />
            @empty
                <div class="pf-empty">No customer payments recorded yet.</div>
            @endforelse
        </div>
    </section>
    @endif

    {{-- Customer Payments History (Paginated) --}}
    @if (($simpleMode ?? 'index') === 'index')
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Customer Payments Received</h3>
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500">
                    <th class="pb-2 font-bold">Date</th>
                    <th class="pb-2 font-bold">Customer</th>
                    <th class="pb-2 font-bold">Method / Ref</th>
                    <th class="pb-2 font-bold text-right">Amount Paid</th>
                </tr>
            </thead>
            <tbody id="customersTableBody" class="divide-y divide-slate-100">
                @forelse ($payments as $pay)
                    <tr>
                        <td class="py-2.5 text-slate-500">{{ $pay->paid_at->format('d M Y H:i') }}</td>
                        <td class="py-2.5 font-bold text-navy-800">{{ $pay->customer->name }}</td>
                        <td class="py-2.5 uppercase">{{ $pay->payment_method }} {{ $pay->reference_no ? '• ' . $pay->reference_no : '' }}</td>
                        <td class="py-2.5 text-right font-extrabold text-emerald-600">Rs. {{ number_format($pay->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-slate-500">No customer payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4 print:hidden">{{ $payments->links() }}</div>
    </div>
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    <script>
        function filterCustomerTable(query) {
            const q = query.toLowerCase();
            document.querySelectorAll('#customersTableBody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        }
    </script>
    @endif
@endsection
