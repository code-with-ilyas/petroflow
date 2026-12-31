@extends('layouts.dashboard')

@section('title', 'Dashboard — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    {{-- 7-Day Grace Period Warning Banner --}}
    @if ($subscription && $subscription->inGracePeriod())
        <div class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm font-semibold flex items-center justify-between gap-3">
            <span>Notice: Your subscription expired on {{ $subscription->expires_at->format('d M Y') }}. You are currently in the 7-day grace period (ends {{ $subscription->grace_ends_at->format('d M Y') }}).</span>
            <span class="px-2.5 py-1 rounded-lg bg-amber-200/70 text-xs font-bold">Grace Period</span>
        </div>
    @endif

    {{-- Mobile only DigiKhata KHATA tiles + TODAY cards (laptop purana dashboard) --}}
    <div class="lg:hidden">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-extrabold tracking-[0.18em] text-[#607d8b]">KHATA</h3>
            <a href="{{ route('reports.index') }}" class="text-sm font-extrabold text-[#ff4d00]">View Dashboard</a>
        </div>
        <div class="bg-white rounded-[1.75rem] p-4 sm:p-5 shadow-[0_8px_30px_rgba(244,81,30,0.08)] border border-orange-50">
            <div class="grid grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
                @foreach ([
                    ['Daily Entry','nozzle-entry.index','#ff4d00','M6 3h7v18H6zM13 7l5 4v7a2 2 0 0 0 4 0V9l-4-4'],
                    ['Khata','customers.index','#ff6d00','M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z'],
                    ['Stock','tanks.index','#e64a19','M12 2l9 5v10l-9 5-9-5V7z'],
                    ['Cash Book','cash-book.index','#fb8c00','M4 6h16v12H4zM12 15a3 3 0 1 0-3-3 3 3 0 0 0 3 3z'],
                    ['Expenses','expenses.index','#d84315','M6 2h12v20l-3-2-3 2-3-2-3 2zM9 7h6M9 11h6'],
                    ['Reports','reports.index','#f4511e','M4 20V10h4v10zM10 20V4h4v16zM16 20v-7h4v7z'],
                ] as [$label,$route,$color,$path])
                <a href="{{ route($route) }}" class="rounded-3xl bg-white border-2 border-orange-300 shadow-[0_6px_20px_rgba(255,77,0,0.14)] py-5 px-2 flex flex-col items-center gap-2.5 hover:bg-orange-50 hover:-translate-y-0.5 transition-all">
                    <svg class="w-10 h-10" fill="{{ $color }}" viewBox="0 0 24 24"><path d="{{ $path }}"/></svg>
                    <span class="text-sm font-bold text-stone-800 text-center">{{ $label }}</span>
                </a>
                @endforeach
            </div>
        </div>
        {{-- 4 boxes Khata 6 boxes ke neeche (user 31Dec) --}}
        {{-- Home Design 1: 4 top boxes (asal data) --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 mt-5 mb-5">
            <div class="rounded-[1.4rem] bg-[#101828] text-white p-4 shadow-lg">
                <div class="text-xs font-bold text-orange-200">Welcome Back</div>
                <div class="text-lg font-extrabold leading-tight mt-1">{{ $user->name }}</div>
                <div class="text-[11px] text-stone-300 mt-1">{{ $activeStation?->name ?? $tenant->name }}</div>
            </div>
            <a href="{{ route('finance.index') }}" class="rounded-[1.4rem] bg-white p-4 shadow-lg border-t-8 border-[#ff6d00]">
                <div class="text-xs font-bold text-slate-500">Cash in Hand</div>
                <div class="text-lg font-extrabold text-stone-900 mt-1 tabular-nums">Rs. {{ number_format($cashInHand, 0) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Aaj ka cash</div>
            </a>
            <a href="{{ route('nozzle-entry.index') }}" class="rounded-[1.4rem] bg-[#00b578] text-white p-4 shadow-lg">
                <div class="text-xs font-bold">Aaj Ki Sale</div>
                <div class="text-lg font-extrabold mt-1 tabular-nums">Rs. {{ number_format($todaySales, 0) }}</div>
                <div class="text-[11px] text-emerald-50 mt-1">Fuel + Lubricant</div>
            </a>
            <a href="{{ route('customers.index') }}" class="rounded-[1.4rem] bg-[#2563eb] text-white p-4 shadow-lg">
                <div class="text-xs font-bold">Baqaya (Udhar)</div>
                <div class="text-lg font-extrabold mt-1 tabular-nums">Rs. {{ number_format($customerReceivables, 0) }}</div>
                <div class="text-[11px] text-blue-100 mt-1">{{ $baqayaCustomersCount }} customers</div>
            </a>
        </div>
        <h3 class="text-sm font-extrabold tracking-[0.18em] text-[#607d8b] mt-6 mb-3">TODAY</h3>
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            <a href="{{ route('nozzle-entry.index') }}" class="rounded-[1.75rem] bg-[#212121] text-white p-5 sm:p-6 shadow-lg hover:-translate-y-0.5 transition-transform">
                <div class="text-3xl mb-6">⛽</div>
                <div class="text-xl sm:text-2xl font-extrabold">Daily Sale</div>
                <div class="text-xs sm:text-sm text-stone-300 mt-1">Nozzle closing se shuru karein</div>
                <div class="text-sm font-extrabold text-[#ffb300] mt-3 tabular-nums">Rs. {{ number_format($todaySales, 0) }}</div>
            </a>
            <a href="{{ route('customers.index') }}" class="rounded-[1.75rem] bg-gradient-to-br from-[#ff7a00] to-[#e63e00] text-white p-5 sm:p-6 shadow-lg shadow-orange-500/30 hover:-translate-y-0.5 transition-transform">
                <svg class="w-10 h-10 mb-4" fill="white" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6z"/></svg>
                <div class="text-xl sm:text-2xl font-extrabold">Baqaya</div>
                <div class="text-xs sm:text-sm text-orange-100 mt-1">Customer khata<br>WhatsApp reminder</div>
            </a>
        </div>
        <a href="{{ route('finance.index') }}" class="mt-3 sm:mt-4 flex items-center justify-between rounded-3xl bg-white border-2 border-orange-300 shadow-[0_6px_20px_rgba(255,77,0,0.14)] px-5 py-4">
            <span class="text-sm font-extrabold tracking-wide text-stone-800">CASH IN HAND</span>
            <span class="text-lg font-extrabold text-[#ff4d00] tabular-nums">Rs {{ number_format($cashInHand, 0) }}</span>
        </a>
        {{-- Aaj Ka Hisaab dark box (asal aaj ka data) --}}
        <div class="mt-4 rounded-[1.75rem] bg-[#101828] text-white p-5 shadow-lg">
            <div class="text-xs font-extrabold tracking-[0.18em] text-[#ffb37a]">AAJ KA HISAAB</div>
            <div class="flex justify-between py-2.5 border-b border-white/15 text-sm"><span>Fuel Sale</span><strong class="tabular-nums">Rs. {{ number_format($todayFuelSales, 0) }}</strong></div>
            <div class="flex justify-between py-2.5 border-b border-white/15 text-sm"><span>Lubricant Sale</span><strong class="tabular-nums">Rs. {{ number_format($todayLubricantSales, 0) }}</strong></div>
            <div class="flex justify-between py-2.5 text-sm"><span>Kharchay</span><strong class="tabular-nums">Rs. {{ number_format($todayExpenses, 0) }}</strong></div>
        </div>
        {{-- Dashboard Design 1: date range + totals + chart --}}
        <h3 class="text-sm font-extrabold tracking-[0.18em] text-[#607d8b] mt-8 mb-3">DASHBOARD</h3>
        <form method="GET" action="{{ route('dashboard') }}" class="mt-6">
            <div class="bg-white rounded-[1.75rem] border border-orange-100 shadow p-4 grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-bold text-slate-500 mb-1">From Date</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="w-full px-3 py-2.5 rounded-xl border border-orange-200 bg-orange-50 font-bold text-sm"></div>
                <div><label class="block text-xs font-bold text-slate-500 mb-1">To Date</label>
                <input type="date" name="to_date" value="{{ $toDate }}" class="w-full px-3 py-2.5 rounded-xl border border-orange-200 bg-orange-50 font-bold text-sm"></div>
            </div>
            <div class="flex gap-3 mt-3">
                <button type="submit" class="flex-[2] py-3 rounded-2xl bg-gradient-to-r from-[#ff7a00] to-[#e63e00] text-white font-extrabold shadow-lg shadow-orange-500/30">Apply / Dekhen</button>
                <a href="{{ route('dashboard') }}" class="flex-1 py-3 rounded-2xl bg-white border-2 border-red-500 text-red-600 font-extrabold text-center">Cancel</a>
            </div>
        </form>
        <div class="grid grid-cols-2 gap-3 mt-4">
            <div class="rounded-[1.4rem] bg-[#00b578] text-white p-4 shadow-lg"><div class="text-xs font-bold">Total Sale</div><div class="text-lg font-extrabold mt-1 tabular-nums">Rs. {{ number_format($rangeSales, 0) }}</div><div class="text-[11px] text-emerald-50 mt-1">{{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} - {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</div></div>
            <div class="rounded-[1.4rem] bg-[#2563eb] text-white p-4 shadow-lg"><div class="text-xs font-bold">Total Purchase</div><div class="text-lg font-extrabold mt-1 tabular-nums">Rs. {{ number_format($rangePurchases, 0) }}</div><div class="text-[11px] text-blue-100 mt-1">Supplier se</div></div>
            <div class="rounded-[1.4rem] bg-[#dc2626] text-white p-4 shadow-lg"><div class="text-xs font-bold">Total Expenses</div><div class="text-lg font-extrabold mt-1 tabular-nums">Rs. {{ number_format($rangeExpenses, 0) }}</div><div class="text-[11px] text-red-100 mt-1">Roz ke kharchay</div></div>
            <div class="rounded-[1.4rem] bg-[#101828] text-white p-4 shadow-lg"><div class="text-xs font-bold">Net Profit</div><div class="text-lg font-extrabold mt-1 tabular-nums">Rs. {{ number_format($rangeNetProfit, 0) }}</div><div class="text-[11px] text-stone-300 mt-1">Sale - Purchase - Kharcha</div></div>
        </div>
        <div class="mt-4 bg-white rounded-[1.75rem] border border-orange-100 shadow p-5">
            <h3 class="font-extrabold text-stone-900 mb-3">Sale vs Purchase</h3>
            <div class="h-48"><canvas id="salePurchaseChart"></canvas></div>
        </div>
    </div>

    {{-- Executive Greeting + Live Clock Banner --}}
    <div class="rounded-2xl bg-gradient-to-r from-navy-900 via-navy-800 to-navy-700 text-white p-5 sm:p-6 shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ $tenant->isSinglePump() ? 'Single Pump Mode' : 'Multi-Pump Mode' }}
                </span>
                @if ($isConsolidated)
                    <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-slate-200 text-[11px] font-semibold">
                        All Branches ({{ $stations->count() }} Stations)
                    </span>
                @elseif ($activeStation)
                    <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-slate-200 text-[11px] font-semibold">
                        {{ $activeStation->name }} ({{ $activeStation->code }})
                    </span>
                @endif
            </div>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ $user->name }}</h2>
            <p class="text-xs sm:text-sm text-slate-300">Real-time fuel inventory, daily sales, shift cash &amp; profit overview.</p>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            {{-- Live Digital Clock Widget --}}
            <div class="px-4 py-2.5 rounded-xl bg-white/10 border border-white/15 backdrop-blur-sm flex items-center gap-3 min-w-[205px]">
                <div class="w-9 h-9 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                    </svg>
                </div>
                <div>
                    <div id="dashboardClockTime" class="text-base sm:text-lg font-extrabold tracking-wide tabular-nums text-white">--:--:-- --</div>
                    <div id="dashboardClockDate" class="text-[11px] font-medium text-slate-300">Loading date...</div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('nozzle-entry.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-md shadow-emerald-500/25 transition-all">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    New Sale
                </a>
                @if (auth()->user()->tenant?->hasFuelType('cng'))<a href="{{ route('meters.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition-all">
                    <x-icon name="meter" class="w-3.5 h-3.5" />
                    Meter
                </a>@endif
                <a href="{{ route('expenses.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition-all">
                    <x-icon name="expense" class="w-3.5 h-3.5" />
                    Expense
                </a>
                <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold transition-all">
                    <x-icon name="credit" class="w-3.5 h-3.5" />
                    Udhar
                </a>
            </div>
        </div>
    </div>

    {{-- KPI Cards (Sales, Net Profit, Cash in Hand, Bank Balance, Purchases, Expenses) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="rounded-2xl p-5 bg-gradient-to-br from-[#0d47a1] to-[#1565c0] text-white shadow-lg shadow-blue-900/15 hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-blue-100">Today's Sales (All Fuels &amp; Oil)</span>
                <span class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0"><x-icon name="sales" class="w-4 h-4" /></span>
            </div>
            <div class="text-2xl font-extrabold mt-2 tabular-nums">Rs. {{ number_format($todaySales, 2) }}</div>
            <div class="text-xs text-emerald-300 font-semibold mt-2.5 pt-2 border-t border-white/15 flex items-center justify-between gap-2">
                <span>Overall: Rs. {{ number_format($totalSales, 2) }}</span>
                @if ($tenant->hasFuelType('lubricants'))<span>Lubricants: Rs. {{ number_format($lubricantSales, 2) }}</span>@endif
            </div>
        </div>

        <div class="rounded-2xl p-5 bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg shadow-emerald-600/15 hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-emerald-50">Net Profit (After Expenses)</span>
                <span class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0"><x-icon name="accounting" class="w-4 h-4" /></span>
            </div>
            <div class="text-2xl font-extrabold mt-2 tabular-nums">Rs. {{ number_format($netProfit, 2) }}</div>
            <div class="text-xs text-white/90 font-semibold mt-2.5 pt-2 border-t border-white/15">Gross Margin: Rs. {{ number_format($grossProfit, 2) }}</div>
        </div>

        <div class="rounded-2xl p-5 bg-white border border-slate-200/80 card-shadow hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Cash in Hand (Pump)</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><x-icon name="wallet" class="w-4 h-4" /></span>
            </div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-2 tabular-nums">Rs. {{ number_format($cashInHand, 2) }}</div>
            <div class="text-xs text-slate-500 font-semibold mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                <span>Pump Cash Drawer</span>
                <a href="{{ route('finance.index') }}" class="underline text-navy-800 hover:text-emerald-600 font-bold shrink-0">View →</a>
            </div>
        </div>

        <div class="rounded-2xl p-5 bg-white border border-slate-200/80 card-shadow hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Bank Balance</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center shrink-0"><x-icon name="wallet" class="w-4 h-4" /></span>
            </div>
            <div class="text-2xl font-extrabold text-navy-800 mt-2 tabular-nums">Rs. {{ number_format($bankBalance, 2) }}</div>
            <div class="text-xs text-slate-500 font-semibold mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                <span>Combined Total: Rs. {{ number_format($cashBankBalance, 2) }}</span>
                <a href="{{ route('finance.index') }}" class="underline text-navy-800 hover:text-emerald-600 font-bold shrink-0">View →</a>
            </div>
        </div>

        <div class="rounded-2xl p-5 bg-white border border-slate-200/80 card-shadow hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Total Purchases</span>
                <span class="w-8 h-8 rounded-lg bg-slate-100 text-navy-800 flex items-center justify-center shrink-0"><x-icon name="purchase" class="w-4 h-4" /></span>
            </div>
            <div class="text-2xl font-extrabold text-navy-800 mt-2 tabular-nums">Rs. {{ number_format($totalPurchases, 2) }}</div>
            <div class="text-xs text-navy-800 font-semibold mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                <span>Stock &amp; Fuel</span>
                <a href="{{ route('purchases.index') }}" class="underline hover:text-emerald-600 font-bold shrink-0">View →</a>
            </div>
        </div>

        <div class="rounded-2xl p-5 bg-white border border-slate-200/80 card-shadow hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Total Expenses</span>
                <span class="w-8 h-8 rounded-lg bg-red-50 text-red-600 flex items-center justify-center shrink-0"><x-icon name="expense" class="w-4 h-4" /></span>
            </div>
            <div class="text-2xl font-extrabold text-red-600 mt-2 tabular-nums">Rs. {{ number_format($totalExpenses, 2) }}</div>
            <div class="text-xs text-red-600 font-semibold mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                <span class="truncate">Today: Rs. {{ number_format($todayExpenses, 2) }}</span>
                <a href="{{ route('expenses.index') }}#expenses-section" class="underline hover:text-red-700 font-bold shrink-0">View →</a>
            </div>
        </div>
    </div>

    {{-- Secondary Pro Metrics Strip --}}
    @php
        $lowStockCount = $tanks->filter(fn ($t) => $t->isLowStock())->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <a href="{{ route('customers.index') }}" class="rounded-2xl p-4 bg-white border border-slate-200/80 card-shadow hover:border-amber-300 transition-all flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Customer Udhar (Receivable)</div>
                <div class="text-lg font-extrabold text-amber-600 mt-0.5 tabular-nums">Rs. {{ number_format($customerReceivables, 2) }}</div>
            </div>
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><x-icon name="credit" class="w-4 h-4" /></span>
        </a>

        <a href="{{ route('purchases.index') }}" class="rounded-2xl p-4 bg-white border border-slate-200/80 card-shadow hover:border-navy-800/30 transition-all flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Supplier Payables</div>
                <div class="text-lg font-extrabold text-navy-800 mt-0.5 tabular-nums">Rs. {{ number_format($supplierPayables, 2) }}</div>
            </div>
            <span class="w-9 h-9 rounded-xl bg-slate-100 text-navy-800 flex items-center justify-center shrink-0"><x-icon name="purchase" class="w-4 h-4" /></span>
        </a>

        <a href="{{ route('nozzle-entry.index') }}" class="rounded-2xl p-4 bg-white border border-slate-200/80 card-shadow hover:border-emerald-300 transition-all flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Today's Activity</div>
                <div class="text-lg font-extrabold text-navy-800 mt-0.5 tabular-nums">{{ $todayTransactionsCount }} Sales</div>
                <div class="text-[11px] text-slate-500 font-semibold">Today Exp: Rs. {{ number_format($todayExpenses, 2) }}</div>
            </div>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><x-icon name="sales" class="w-4 h-4" /></span>
        </a>

        <a href="{{ route('tanks.index') }}" class="rounded-2xl p-4 bg-white border border-slate-200/80 card-shadow hover:border-red-300 transition-all flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Tank Stock Health</div>
                <div class="text-lg font-extrabold mt-0.5 {{ $lowStockCount > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                    {{ $lowStockCount > 0 ? $lowStockCount . ' Low Stock Alert(s)' : 'All Tanks Healthy' }}
                </div>
                <div class="text-[11px] text-slate-500 font-semibold">{{ $tanks->count() }} Active Tank(s)</div>
            </div>
            <span class="w-9 h-9 rounded-xl {{ $lowStockCount > 0 ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center shrink-0"><x-icon name="tank" class="w-4 h-4" /></span>
        </a>
    </div>

    {{-- Category-wise Sales & Profit Breakdown (Petrol, Diesel, CNG, Lubricants) --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h3 class="text-base font-extrabold text-navy-800">Today &amp; Overall Sales + Profit Breakdown</h3>
                <p class="text-[11px] text-slate-400">Category performance across {{ collect($categoryBreakdown)->pluck('label')->implode(', ') }}</p>
            </div>
            <a href="{{ route('products.index') }}" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-emerald-700 transition-colors">Products &amp; Margins →</a>
        </div>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2 pl-2 font-bold w-12">S.No</th>
                    <th class="pb-2 font-bold">Category</th>
                    <th class="pb-2 font-bold">Qty Sold</th>
                    <th class="pb-2 font-bold">Today's Sales</th>
                    <th class="pb-2 font-bold">Overall Sales</th>
                    <th class="pb-2 pr-2 font-bold text-right">Gross Profit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($categoryBreakdown as $row)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-2.5 pl-2 font-semibold text-slate-400">{{ $loop->iteration }}</td>
                        <td class="py-2.5 font-bold text-navy-800">{{ $row['label'] }}</td>
                        <td class="py-2.5 text-slate-600 tabular-nums">{{ number_format($row['qty'], 2) }}</td>
                        <td class="py-2.5 font-semibold text-navy-800 tabular-nums">Rs. {{ number_format($row['today_sales'], 2) }}</td>
                        <td class="py-2.5 font-semibold text-navy-800 tabular-nums">Rs. {{ number_format($row['total_sales'], 2) }}</td>
                        <td class="py-2.5 pr-2 text-right font-extrabold tabular-nums {{ $row['profit'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                            Rs. {{ number_format($row['profit'], 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Fuel Stock Levels & Recent Transactions --}}
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-navy-800">Fuel Tank Levels</h3>
                <a href="{{ route('tanks.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">Dip &amp; Stock →</a>
            </div>
            <div class="space-y-3 text-xs">
                @forelse ($tanks as $tank)
                    @php $pct = $tank->fillPercentage(); @endphp
                    <div>
                        <div class="flex justify-between font-semibold text-slate-700 mb-1">
                            <span>{{ $tank->name }} ({{ $tank->station->code }}) — {{ number_format($tank->current_stock) }} / {{ number_format($tank->capacity) }} L</span>
                            <span class="{{ $tank->isLowStock() ? 'text-red-600 font-bold' : 'text-navy-800' }}">{{ $pct }}%</span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $tank->isLowStock() ? 'bg-red-500' : 'bg-emerald-500' }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-slate-500">No fuel tanks configured yet.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-navy-800">Recent Transactions</h3>
                <a href="{{ route('nozzle-entry.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">View All →</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse ($recentSales as $sale)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-navy-800">{{ $sale->product->name }} ({{ ucfirst($sale->sale_type) }})</div>
                            <div class="text-slate-500">{{ $sale->invoice_no }} • {{ $sale->station->name }} • {{ $sale->quantity }} {{ $sale->product->unit }}</div>
                        </div>
                        <div class="text-right font-extrabold text-navy-800 tabular-nums">Rs. {{ number_format($sale->total_amount, 2) }}</div>
                    </div>
                @empty
                    <p class="text-slate-500 py-4">No sales recorded yet. Record a meter reading or manual sale to see live transactions.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Interactive Sales Overview Chart --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base font-extrabold text-navy-800">Sales Overview ({{ collect($categoryBreakdown)->pluck('label')->implode(', ') }})</h3>
            <span class="text-xs font-semibold text-slate-400">Live Station Chart</span>
        </div>
        <div class="h-56">
            <canvas id="salesOverviewChart"></canvas>
        </div>
    </div>

    {{-- Multi-Pump Branch Table --}}
    @if ($tenant->isMultiPump())
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-extrabold text-navy-800">Assigned Branches ({{ $stations->count() }})</h3>
                <span class="text-xs font-semibold text-slate-400">Assigned by Super Admin</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 text-xs">
                            <th class="pb-2.5 pl-2 font-bold w-12">S.No</th>
                            <th class="pb-2.5 font-bold">Branch</th>
                            <th class="pb-2.5 font-bold">Code</th>
                            <th class="pb-2.5 font-bold">Fuels</th>
                            <th class="pb-2.5 font-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($stations as $st)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 pl-2 font-semibold text-slate-400">{{ $loop->iteration }}</td>
                                <td class="py-3 font-bold text-navy-800">{{ $st->name }}</td>
                                <td class="py-3 text-slate-500">{{ $st->code }}</td>
                                <td class="py-3 text-xs text-slate-600">
                                    {{ collect([$st->has_petrol ? 'Petrol' : null, $st->has_diesel ? 'Diesel' : null, ($st->has_hobc ?? false) ? 'HOBC' : null, $st->has_cng ? 'CNG' : null, ($st->has_lubricants ?? false) ? 'Lubricants' : null])->filter()->implode(', ') }}
                                </td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $st->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $st->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
    <script>
        (function updateDashboardClock() {
            const timeEl = document.getElementById('dashboardClockTime');
            const dateEl = document.getElementById('dashboardClockDate');
            if (!timeEl || !dateEl) return;

            function tick() {
                const now = new Date();
                timeEl.textContent = now.toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                });
                dateEl.textContent = now.toLocaleDateString('en-US', {
                    weekday: 'long',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            }

            tick();
            setInterval(tick, 1000);
        })();

        const ctx = document.getElementById('salesOverviewChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json(collect($categoryBreakdown)->pluck('label')->values()),
                    datasets: [{
                        label: 'Total Sales (Rs.)',
                        data: @json(collect($categoryBreakdown)->pluck('total_sales')->values()),
                        backgroundColor: ['#0b2545', '#00a859', '#f59e0b', '#0d47a1'],
                        borderRadius: 8,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        const spCtx = document.getElementById('salePurchaseChart');
        if (spCtx) {
            new Chart(spCtx, { type: 'bar', data: { labels: @json($chartLabels), datasets: [
                { label: 'Sale', data: @json($chartSales), backgroundColor: '#00b578', borderRadius: 6 },
                { label: 'Purchase', data: @json($chartPurchases), backgroundColor: '#2563eb', borderRadius: 6 } ] },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } } });
        }
    </script>
@endsection
