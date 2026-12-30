@extends('layouts.dashboard')

@section('title', 'Purchases & Suppliers — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="pf-page-head flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Purchases &amp; Supplier Ledgers</h2>
            <p class="text-xs sm:text-sm text-slate-500">Record fuel purchases (auto-updates tank stock), register suppliers, and track payable balances.</p>
        </div>
        @if (($simpleMode ?? 'index') === 'index')
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('purchases.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">+ Add Purchase</a>
                <a href="{{ route('purchases.suppliers.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">+ Add Supplier</a>
                <a href="{{ route('purchases.pay.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">Pay Supplier</a>
                <a href="{{ route('purchases.returns.create') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm">Purchase Return</a>
            </div>
        @else
            <a href="{{ route('purchases.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-bold shadow-sm self-start sm:self-auto">Back to Purchases</a>
        @endif
    </div>

    @if (in_array(($simpleMode ?? 'index'), ['create', 'pay', 'supplier']))
    <div class="grid lg:grid-cols-2 gap-5">
        {{-- Record Purchase --}}
        @if (($simpleMode ?? 'index') === 'create')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 lg:col-span-2">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Record Fuel / Product Purchase</h3>
            <form method="POST" action="{{ route('purchases.store') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <select name="supplier_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }} ({{ $sup->station->code }})</option>
                        @endforeach
                    </select>
                    <select name="product_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">{{ $p->station->code }} • {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <input type="number" step="0.01" name="quantity" required placeholder="Qty" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="rate" required placeholder="Rate" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="tax_amount" value="0" placeholder="Tax" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="paid_amount" value="0" placeholder="Paid Now" class="px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Record Purchase</button>
            </form>
        </div>
        @endif

        {{-- Pay Supplier & Register Supplier --}}
        @if (in_array(($simpleMode ?? 'index'), ['pay', 'supplier']))
        <div class="space-y-5 lg:col-span-2">
            @if (($simpleMode ?? 'index') === 'pay')
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
                <h3 class="text-base font-extrabold text-navy-800 mb-3">Pay Supplier</h3>
                <form method="POST" action="{{ route('purchases.pay') }}" class="pf-entry-form grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs" data-pf-mode="create">
                    @csrf
                    <select name="supplier_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }} (Due: {{ number_format($sup->balance) }})</option>
                        @endforeach
                    </select>
                    <select name="account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.01" name="amount" required placeholder="Amount" class="px-3 py-2 rounded-xl border border-slate-300">
                    <button type="submit" class="px-3 py-2 rounded-xl bg-navy-800 text-white font-bold">Pay</button>
                </form>
            </div>
            @endif

            @if (($simpleMode ?? 'index') === 'supplier')
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
                <h3 class="text-base font-extrabold text-navy-800 mb-3">Register New Supplier</h3>
                <form method="POST" action="{{ route('purchases.suppliers.store') }}" class="pf-entry-form grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs" data-pf-mode="create">
                    @csrf
                    <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" required placeholder="Supplier Name" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="text" name="phone" placeholder="Phone" class="px-3 py-2 rounded-xl border border-slate-300">
                    <button type="submit" class="px-3 py-2 rounded-xl bg-emerald-500 text-white font-bold">+ Add</button>
                </form>
            </div>
            @endif
        </div>
        @endif
    </div>
    @endif

    {{-- Mobile: Design 1 Purchases cards picture same-to-same --}}
    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Purchases', 'subtitle' => 'Suppliers ka hisaab', 'chips' => [['all', 'All'], ['purchase', 'Purchases'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($purchases as $pur)
                <x-mobile-card :title="$pur->supplier->name" :subtitle="$pur->product->name . ' ' . number_format($pur->quantity) . ' ' . $pur->product->unit . ' • ' . $pur->invoice_no" :amount="'Rs ' . number_format($pur->total_amount)" pill="Purchase" pill-type="orange" status="purchase" :today="$pur->created_at?->isToday() ?? false">
                    <a class="pf-act pf-act-green" href="{{ route('purchases.index') }}">View</a>
                    <a class="pf-act pf-act-blue" href="{{ route('purchases.pay.create') }}">Payment</a>
                    <a class="pf-act pf-act-orange" href="{{ route('purchases.returns.create') }}">Return</a>
                </x-mobile-card>
            @empty
                <div class="pf-empty">No purchases recorded yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $purchases->links() }}</div>
    </section>
    @endif

    {{-- Purchases Table --}}
    @if (($simpleMode ?? 'index') === 'index')
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Recent Purchases</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Invoice</th>
                    <th class="pb-2 font-bold">Supplier</th>
                    <th class="pb-2 font-bold">Product</th>
                    <th class="pb-2 font-bold">Qty</th>
                    <th class="pb-2 font-bold text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($purchases as $pur)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $purchases->firstItem() + $loop->index }}</td>
                        <td class="py-2.5 font-bold text-navy-800">{{ $pur->invoice_no }}</td>
                        <td class="py-2.5">{{ $pur->supplier->name }}</td>
                        <td class="py-2.5">{{ $pur->product->name }}</td>
                        <td class="py-2.5 font-semibold text-emerald-600">+{{ number_format($pur->quantity, 2) }} {{ $pur->product->unit }}</td>
                        <td class="py-2.5 text-right font-extrabold text-navy-800">Rs. {{ number_format($pur->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No purchases recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $purchases->links() }}</div>
    </div>
    @endif
{{-- Phase 4 (4.1): Purchase Returns --}}
    @if (in_array(($simpleMode ?? 'index'), ['index', 'return']))
    <div class="grid lg:grid-cols-2 gap-5">
        @if (($simpleMode ?? 'index') === 'return')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 lg:col-span-2">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Record Purchase Return</h3>
            <form method="POST" action="{{ route('purchases.returns.store') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <select name="purchase_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    @foreach ($allPurchases as $pur)
                        @php $left = (float) $pur->quantity - (float) ($returnedQty[$pur->id] ?? 0); @endphp
                        @if ($left > 0)
                            <option value="{{ $pur->id }}">{{ $pur->invoice_no }} • {{ $pur->supplier->name }} • {{ $pur->product->name }} (returnable {{ number_format($left, 2) }} {{ $pur->product->unit }})</option>
                        @endif
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" step="0.01" name="quantity" required placeholder="Return Qty" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="text" name="reason" placeholder="Reason (optional)" class="px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold">Record Return</button>
            </form>
            <p class="text-[11px] text-slate-400 mt-2">Stock, supplier balance and accounting update automatically. Return cannot exceed the purchased quantity or current stock.</p>
        </div>
        @endif

        @if (($simpleMode ?? 'index') === 'index')
        @if (($simpleMode ?? 'index') === 'index')
        <section class="pf-mobile" data-pf-list>
            <div class="pf-section-label">Purchase Returns</div>
            @include('partials.mobile-list-head', ['title' => '', 'subtitle' => '', 'chips' => [['all', 'All'], ['today', 'Today']]])
            <div class="pf-cards" data-pf-cards>
                @forelse ($returns as $ret)
                    <x-mobile-card :title="$ret->supplier->name" :subtitle="$ret->product->name . ' • -' . number_format($ret->quantity) . ' ' . $ret->product->unit . ' • ' . $ret->return_no" :amount="'Rs ' . number_format($ret->total_amount)" pill="Return" pill-type="orange" status="return" :today="$ret->created_at?->isToday() ?? false">
                        <a class="pf-act pf-act-orange" target="_blank" href="{{ route('purchases.returns.print', $ret) }}">Print</a>
                    </x-mobile-card>
                @empty
                    <div class="pf-empty">No purchase returns recorded yet.</div>
                @endforelse
            </div>
        </section>
        @endif
        <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto lg:col-span-2">
            <div class="flex items-center justify-between gap-3 mb-3">
                <h3 class="text-base font-extrabold text-navy-800">Recent Purchase Returns</h3>
                <input type="text" id="returnSearch" placeholder="Search returns..."
                    class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs w-44">
            </div>
            <table class="w-full text-left text-xs sm:text-sm" id="returnsTable">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 text-xs">
                        <th class="pb-2 font-bold">Return No</th>
                        <th class="pb-2 font-bold">Supplier</th>
                        <th class="pb-2 font-bold">Product</th>
                        <th class="pb-2 font-bold">Qty</th>
                        <th class="pb-2 font-bold text-right">Amount</th>
                        <th class="pb-2 font-bold text-right">Print</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($returns as $ret)
                        <tr data-search="{{ strtolower($ret->return_no . ' ' . $ret->supplier->name . ' ' . $ret->product->name . ' ' . $ret->purchase->invoice_no) }}">
                            <td class="py-2.5 font-bold text-navy-800">{{ $ret->return_no }}<div class="text-[10px] text-slate-400 font-medium">against {{ $ret->purchase->invoice_no }}</div></td>
                            <td class="py-2.5">{{ $ret->supplier->name }}</td>
                            <td class="py-2.5">{{ $ret->product->name }}</td>
                            <td class="py-2.5 font-semibold text-amber-600">-{{ number_format($ret->quantity, 2) }} {{ $ret->product->unit }}</td>
                            <td class="py-2.5 text-right font-extrabold text-navy-800">Rs. {{ number_format($ret->total_amount, 2) }}</td>
                            <td class="py-2.5 text-right">
                                <a href="{{ route('purchases.returns.print', $ret) }}" target="_blank" class="btn-action btn-print">Print Note</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No purchase returns recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        <div class="mt-4">{{ $returns->links() }}</div>
        </div>
        @endif
    </div>
    @endif
    @if (($simpleMode ?? 'index') === 'index')
    <script>
        document.getElementById('returnSearch')?.addEventListener('input', function () {
            const term = this.value.toLowerCase();
            document.querySelectorAll('#returnsTable tbody tr[data-search]').forEach(function (row) {
                row.style.display = row.dataset.search.includes(term) ? '' : 'none';
            });
        });
    </script>
    @endif
@endsection
