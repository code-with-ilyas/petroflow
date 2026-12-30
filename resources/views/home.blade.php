@extends('layouts.app')

@section('title', ($site['brand_name'] ?? 'PSO') . ' — Petrol Pump & CNG Management System')

@section('content')
    <style>
        /* Mobile only orange accents, laptop purana style */
        @media (max-width: 1023px) {
            .bg-emerald-500 { background:linear-gradient(135deg,#ff7a00,#e63e00) !important; }
            .text-emerald-600, .text-emerald-500, .text-emerald-400 { color:#e64a19 !important; }
            .text-navy-800 { color:#bf360c !important; }
            .bg-navy-800, .bg-navy-900 { background-color:#212121 !important; }
        }
    </style>

    @php
        $brandTenantId = $brandTenantId ?? null;
        $site = $site ?? ($brandTenantId ? \App\Models\SiteSetting::allAsMap($brandTenantId) : []);
        $homeCustomSections = json_decode($site['custom_sections'] ?? '[]', true) ?: [];
    @endphp
    {{-- Top Navigation --}}
    <header id="top" class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            @include('partials.logo')

            <nav class="hidden lg:flex items-center gap-6 text-sm font-semibold text-slate-600">
                <a href="#top" class="text-navy-800 hover:text-emerald-600 transition-colors">Home</a>
                <a href="#stations" class="hover:text-navy-800 transition-colors">Stations &amp; Fuel</a>
                <a href="#preview" class="hover:text-navy-800 transition-colors">Dashboard</a>
                <a href="#modules" class="hover:text-navy-800 transition-colors">Modules</a>
                <a href="#plans" class="hover:text-navy-800 transition-colors">Plans</a>
                @foreach ($homeCustomSections as $secIdx => $sec)
                    @php $secAnchor = $sec['slug'] ?? ('custom-section-' . ($secIdx + 1)); @endphp
                    <a href="#{{ $secAnchor }}" class="hover:text-emerald-600 transition-colors">
                        {{ ! empty($sec['nav_label']) ? $sec['nav_label'] : \Illuminate\Support\Str::limit($sec['title'], 18) }}
                    </a>
                @endforeach
                <a href="#contact" class="hover:text-navy-800 transition-colors">Contact</a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    @php
                        $dashboardUrl = auth()->user()->isSuperAdmin()
                            ? route('admin.dashboard')
                            : (auth()->user()->tenant_id ? route('dashboard') : route('home'));
                    @endphp
                    <a href="{{ $dashboardUrl }}" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 transition-colors shadow-sm shadow-emerald-500/25">
                        Dashboard
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-navy-800 hover:bg-navy-700 transition-colors shadow-sm">
                            Sign Out
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 transition-colors shadow-sm shadow-emerald-500/25">
                        Sign In
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Flash Status Banner --}}
    @if (session('status'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        </div>
    @endif

    {{-- Hero Section with Real Station Image --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-white to-surface pt-10 pb-16 lg:pt-14 lg:pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                {{-- Left Copy --}}
                <div class="lg:col-span-6 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-navy-800/5 border border-navy-800/10 text-navy-800 text-xs font-bold uppercase tracking-wider">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        {{ $site['hero_badge'] ?? 'Single & Multi-Station SaaS ERP' }}
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-navy-800 tracking-tight leading-[1.12]">
                        {{ $site['hero_title'] ?? 'Complete Petrol Pump & CNG Management System' }}
                    </h1>

                    <p class="text-slate-600 text-base sm:text-lg leading-relaxed">
                        {{ $site['hero_subtitle'] ?? 'Built for modern fuel stations and multi-branch petroleum networks. Control nozzle meter readings, underground tank dip levels, CNG compressors, shift closings, and double-entry accounting from one dashboard.' }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        @auth
                            <a href="{{ $dashboardUrl }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm shadow-lg shadow-emerald-500/25 transition-all">
                                Go to Dashboard
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm shadow-lg shadow-emerald-500/25 transition-all">
                                Sign In
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                </svg>
                            </a>
                        @endauth
                        <a href="#stations" class="inline-flex items-center gap-1.5 px-5 py-3 rounded-xl bg-white border border-slate-200 hover:border-navy-800/30 text-navy-800 font-bold text-sm transition-all">
                            Explore Stations
                        </a>
                    </div>

                    {{-- Quick Stats --}}
                    <div class="grid grid-cols-3 gap-4 pt-5 border-t border-slate-200/80">
                        <div>
                            <div class="text-2xl font-extrabold text-navy-800">{{ $site['stat1_val'] ?? '19' }}</div>
                            <div class="text-xs font-medium text-slate-500">{{ $site['stat1_label'] ?? 'Integrated Modules' }}</div>
                        </div>
                        <div>
                            <div class="text-2xl font-extrabold text-emerald-500">{{ $site['stat2_val'] ?? '100%' }}</div>
                            <div class="text-xs font-medium text-slate-500">{{ $site['stat2_label'] ?? 'Tenant & Branch Isolation' }}</div>
                        </div>
                        <div>
                            <div class="text-2xl font-extrabold text-navy-800">{{ $site['stat3_val'] ?? '24/7' }}</div>
                            <div class="text-xs font-medium text-slate-500">{{ $site['stat3_label'] ?? 'Meter & Tank Sync' }}</div>
                        </div>
                    </div>
                </div>

                {{-- Right Hero Image Card --}}
                <div class="lg:col-span-6">
                    <div class="relative rounded-2xl overflow-hidden shadow-2xl shadow-navy-900/15 border border-slate-200 bg-navy-800">
                        <img
                            src="{{ asset($site['hero_image'] ?? 'images/hero-station.jpg') }}"
                            alt="Modern PSO Petrol Pump & CNG Station"
                            class="w-full h-[320px] sm:h-[380px] object-cover"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-navy-900/80 via-navy-900/15 to-transparent"></div>

                        {{-- Floating Live Metrics Overlay --}}
                        <div class="absolute bottom-4 left-4 right-4 grid grid-cols-2 gap-3">
                            <div class="bg-white/95 backdrop-blur rounded-xl p-3 shadow-lg">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-slate-500 uppercase">{{ $site['hero_card1_label'] ?? "Today's Fuel Sales" }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">Live</span>
                                </div>
                                <div class="text-lg font-extrabold text-navy-800 mt-0.5">@if (! empty($showLiveStats)) Rs. {{ number_format($liveStats['today_sales'] ?? 0) }} @else Private — login to view @endif</div>
                            </div>
                            <div class="bg-navy-800/95 backdrop-blur rounded-xl p-3 shadow-lg border border-white/10 text-white">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-slate-300 uppercase">{{ $site['hero_card2_label'] ?? 'Petrol Tank Level' }}</span>
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                </div>
                                <div class="text-lg font-extrabold text-emerald-400 mt-0.5">@if (! empty($showLiveStats)) {{ $liveStats['petrol']['pct'] ?? 0 }}% Stock Active @else Private — login to view @endif</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Stations & Fuel Operations Photo Showcase --}}
    <section id="stations" class="py-14 bg-white border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-500">{{ $site['stations_eyebrow'] ?? 'Forecourt & Station Operations' }}</span>
                    <h2 class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-navy-800">{{ $site['stations_heading'] ?? 'Built for Petrol, Diesel & CNG Pumps' }}</h2>
                </div>
                <div class="flex flex-wrap gap-3 text-xs font-semibold">
                    <a href="#preview" class="px-3.5 py-2 rounded-lg bg-surface text-navy-800 hover:bg-slate-200/70 transition-colors">Dashboard Preview →</a>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-6">
                {{-- Card 1 --}}
                <div class="group rounded-2xl overflow-hidden bg-surface border border-slate-200/80 card-shadow flex flex-col">
                    <div class="relative h-52 overflow-hidden">
                        <img src="{{ asset($site['card1_image'] ?? 'images/hero-station.jpg') }}" alt="Multi-Branch Petrol Pump Forecourt" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-navy-800/90 text-white text-[11px] font-bold">{{ $site['card1_badge'] ?? 'Forecourt & Branches' }}</span>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                        <div>
                            <h3 class="text-base font-bold text-navy-800">{{ $site['card1_title'] ?? 'Single & Multi-Station Control' }}</h3>
                            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                                {{ $site['card1_desc'] ?? 'Manage one pump or switch across Main, City, and Highway branches with separate stock, cash books, and consolidated owner reports.' }}
                            </p>
                        </div>
                        <a href="#plans" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 hover:text-emerald-700">
                            Compare Single vs Multi-Pump →
                        </a>
                    </div>
                </div>

                {{-- Card 2 --}}
                <div class="group rounded-2xl overflow-hidden bg-surface border border-slate-200/80 card-shadow flex flex-col">
                    <div class="relative h-52 overflow-hidden">
                        <img src="{{ asset($site['card2_image'] ?? 'images/car-fueling.jpg') }}" alt="Car Refueling at Petrol Dispenser" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-emerald-600/95 text-white text-[11px] font-bold">{{ $site['card2_badge'] ?? 'Nozzle & POS Billing' }}</span>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                        <div>
                            <h3 class="text-base font-bold text-navy-800">{{ $site['card2_title'] ?? 'Meter & Manual Fuel Sales' }}</h3>
                            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                                {{ $site['card2_desc'] ?? 'Capture opening and closing nozzle meter readings automatically, plus manual POS billing for Engine Oil, Lubricants, and credit customers.' }}
                            </p>
                        </div>
                        <a href="#modules" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 hover:text-emerald-700">
                            Explore Sales Modules →
                        </a>
                    </div>
                </div>

                {{-- Card 3 --}}
                <div class="group rounded-2xl overflow-hidden bg-surface border border-slate-200/80 card-shadow flex flex-col">
                    <div class="relative h-52 overflow-hidden">
                        <img src="{{ asset($site['card3_image'] ?? 'images/cng-dispensers.jpg') }}" alt="CNG & Petrol Service Station Lanes" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-amber-500/95 text-white text-[11px] font-bold">{{ $site['card3_badge'] ?? 'CNG & Tank Dip' }}</span>
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                        <div>
                            <h3 class="text-base font-bold text-navy-800">{{ $site['card3_title'] ?? 'CNG Operations & Tank Stock' }}</h3>
                            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                                {{ $site['card3_desc'] ?? 'Dedicated CNG compressor & Kg meter tracking alongside Petrol/Diesel underground tank dip readings and shortage reconciliation.' }}
                            </p>
                        </div>
                        <a href="#modules" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 hover:text-emerald-700">
                            View Inventory &amp; CNG →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive Theme Dashboard Preview --}}
    <section id="preview" class="py-14 bg-surface border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-500">{{ $site['preview_eyebrow'] ?? 'Unified ERP Interface' }}</span>
                <h2 class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-navy-800">{{ $site['preview_heading'] ?? 'Real-Time Station Dashboard' }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $site['preview_subtitle'] ?? 'Clean sidebar navigation, live KPI cards, fuel stock gauges, and branch performance at a glance.' }}</p>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xl shadow-navy-900/10 overflow-hidden">
                <div class="flex">
                    {{-- Navy Sidebar --}}
                    <div class="hidden md:flex flex-col w-52 bg-navy-800 text-white p-4 justify-between shrink-0">
                        <div>
                            <div class="flex items-center gap-2.5 pb-4 mb-4 border-b border-white/10">
                                <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center font-extrabold text-xs">PSO</div>
                                <div class="leading-none">
                                    <div class="text-sm font-bold">PSO ERP</div>
                                    <div class="text-[10px] text-slate-300">ERP Solution</div>
                                </div>
                            </div>
                            <div class="space-y-1 text-xs font-medium">
                                <div class="px-3 py-2 rounded-lg bg-emerald-500 text-white font-semibold">Dashboard</div>
                                <div class="px-3 py-1.5 text-slate-300">Branches</div>
                                <div class="px-3 py-1.5 text-slate-300">Fuel Management</div>
                                <div class="px-3 py-1.5 text-slate-300">CNG Management</div>
                                <div class="px-3 py-1.5 text-slate-300">Daily Entry</div>
                                <div class="px-3 py-1.5 text-slate-300">Purchase</div>
                                <div class="px-3 py-1.5 text-slate-300">Inventory</div>
                                <div class="px-3 py-1.5 text-slate-300">Accounting</div>
                                <div class="px-3 py-1.5 text-slate-300">Reports</div>
                            </div>
                        </div>
                        <div class="mt-6 p-3 rounded-xl bg-gradient-to-br from-navy-700 to-emerald-600/40 border border-white/10 text-xs">
                            <div class="font-bold text-white">Fueling a</div>
                            <div class="text-emerald-300 font-semibold">Better Tomorrow</div>
                        </div>
                    </div>

                    {{-- Dashboard Content --}}
                    <div class="flex-1 bg-surface p-4 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-white px-4 py-2.5 rounded-xl border border-slate-200/70">
                            <span class="text-sm font-bold text-navy-800">Petrol Pump &amp; CNG Management System</span>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-semibold text-slate-600">All Branches</span>
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold">System Online</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="rounded-xl p-4 bg-gradient-to-br from-[#0d47a1] to-[#1565c0] text-white">
                                <div class="text-xs text-blue-100 font-medium">Total Sales</div>
                                <div class="text-lg font-extrabold mt-1">@if (! empty($showLiveStats)) Rs. {{ number_format($liveStats['total_sales'] ?? 0) }} @else Private @endif</div>
                                <div class="text-xs text-emerald-300 font-semibold mt-1">Live Database</div>
                            </div>
                            <div class="rounded-xl p-4 bg-gradient-to-br from-emerald-500 to-emerald-600 text-white">
                                <div class="text-xs text-emerald-50 font-medium">CNG Sales</div>
                                <div class="text-lg font-extrabold mt-1">@if (! empty($showLiveStats)) Rs. {{ number_format($liveStats['cng_sales'] ?? 0) }} @else Private @endif</div>
                                <div class="text-xs text-white/90 font-semibold mt-1">Live CNG Revenue</div>
                            </div>
                            <div class="rounded-xl p-4 bg-white border border-slate-200/80">
                                <div class="text-xs text-slate-500 font-medium">Total Purchases</div>
                                <div class="text-lg font-extrabold text-navy-800 mt-1">@if (! empty($showLiveStats)) Rs. {{ number_format($liveStats['total_purchases'] ?? 0) }} @else Private @endif</div>
                                <div class="text-xs text-emerald-500 font-semibold mt-1">@if (! empty($showLiveStats)) {{ $liveStats['stations_count'] ?? 0 }} Active Stations @else Login to view live figures @endif</div>
                            </div>
                            <div class="rounded-xl p-4 bg-white border border-slate-200/80">
                                <div class="text-xs text-slate-500 font-medium">Net Position</div>
                                <div class="text-lg font-extrabold text-navy-800 mt-1">@if (! empty($showLiveStats)) Rs. {{ number_format($liveStats['net_profit'] ?? 0) }} @else Private @endif</div>
                                <div class="text-xs text-emerald-500 font-semibold mt-1">Sales - Purchases - Exp</div>
                            </div>
                        </div>

                        <div class="grid lg:grid-cols-2 gap-4">
                            <div class="bg-white rounded-xl p-4 border border-slate-200/80">
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-sm font-bold text-navy-800">Sales Overview</span>
                                    <div class="flex items-center gap-3 text-[11px] font-semibold">
                                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-navy-800"></span>Petrol</span>
                                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Diesel</span>
                                        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span>CNG</span>
                                    </div>
                                </div>
                                <div class="flex items-end justify-between gap-2 h-28 pt-2 px-2">
                                    @foreach ([['55%','45%','38%','Mon'],['58%','50%','35%','Tue'],['68%','58%','52%','Wed'],['78%','60%','40%','Thu'],['72%','56%','70%','Fri'],['95%','76%','65%','Sun']] as $bar)
                                        <div class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end">
                                            <div class="w-full flex items-end justify-center gap-1 h-20">
                                                <div class="w-2 rounded-t bg-navy-800" style="height: {{ $bar[0] }}"></div>
                                                <div class="w-2 rounded-t bg-emerald-500" style="height: {{ $bar[1] }}"></div>
                                                <div class="w-2 rounded-t bg-amber-500" style="height: {{ $bar[2] }}"></div>
                                            </div>
                                            <span class="text-[11px] text-slate-400">{{ $bar[3] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="bg-white rounded-xl p-4 border border-slate-200/80 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-bold text-navy-800">Fuel Stock Levels</span>
                                    <span class="text-xs font-semibold text-emerald-600">Live Tank Dip</span>
                                </div>
                                <div class="space-y-3 text-xs">
                                    <div>
                                        <div class="flex justify-between font-semibold text-slate-700 mb-1">
                                            @if (! empty($showLiveStats)) <span>Petrol ({{ number_format($liveStats['petrol']['stock'] ?? 0) }} L)</span><span>{{ $liveStats['petrol']['pct'] ?? 0 }}%</span> @else <span>Petrol</span><span>Private</span> @endif
                                        </div>
                                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full bg-[#0d47a1] rounded-full" style="width: {{ $liveStats['petrol']['pct'] ?? 0 }}%"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between font-semibold text-slate-700 mb-1">
                                            @if (! empty($showLiveStats)) <span>Diesel ({{ number_format($liveStats['diesel']['stock'] ?? 0) }} L)</span><span>{{ $liveStats['diesel']['pct'] ?? 0 }}%</span> @else <span>Diesel</span><span>Private</span> @endif
                                        </div>
                                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $liveStats['diesel']['pct'] ?? 0 }}%"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between font-semibold text-slate-700 mb-1">
                                            @if (! empty($showLiveStats)) <span>CNG ({{ number_format($liveStats['cng']['stock'] ?? 0) }} Kg)</span><span>{{ $liveStats['cng']['pct'] ?? 0 }}%</span> @else <span>CNG</span><span>Private</span> @endif
                                        </div>
                                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full bg-amber-500 rounded-full" style="width: {{ $liveStats['cng']['pct'] ?? 0 }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Core Modules Grid --}}
    <section id="modules" class="py-14 bg-white border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-500">{{ $site['modules_eyebrow'] ?? '19 Enterprise Modules' }}</span>
                <h2 class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-navy-800">{{ $site['modules_heading'] ?? 'Complete Operational & Financial Control' }}</h2>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @php
                    $features = [
                        ['title' => 'Multi-Tenant SaaS & Super Admin', 'desc' => 'Strict company data isolation, station limit controls, lifetime & expiring subscriptions with 7-day grace period.', 'color' => 'bg-navy-800'],
                        ['title' => 'Meter & Dispenser Readings', 'desc' => 'Previous/current nozzle readings, rollover & replacement logs, duplicate prevention, and shift-wise reports.', 'color' => 'bg-emerald-500'],
                        ['title' => 'Tank, Dip & Purchase Ledgers', 'desc' => 'Supplier invoices, fuel receiving, physical dip readings, stock shortages, and minimum level alerts.', 'color' => 'bg-[#0d47a1]'],
                        ['title' => 'Customer Credit & Recovery', 'desc' => 'Fleet & corporate customer credit limits, payment receipts, aging statements, and credit sales tracking.', 'color' => 'bg-amber-500'],
                        ['title' => 'Double-Entry Accounting', 'desc' => 'Chart of Accounts, Journal Entries, Cash & Bank Books, Trial Balance, Profit & Loss, and Balance Sheet.', 'color' => 'bg-emerald-600'],
                        ['title' => 'Daily Closing & Audit Trail', 'desc' => 'Expected vs. actual cash reconciliation, manager approvals, reversal-safe entries, and PDF/Excel exports.', 'color' => 'bg-navy-700'],
                    ];
                @endphp

                @foreach ($features as $item)
                    <div class="p-6 rounded-2xl bg-surface border border-slate-200/80 card-shadow hover:-translate-y-0.5 transition-transform">
                        <div class="w-10 h-10 rounded-xl {{ $item['color'] }} text-white flex items-center justify-center mb-4">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-navy-800">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ $item['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Single Pump System Plan --}}
    <section id="plans" class="py-14 bg-surface border-t border-slate-200/80">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-500">Petrol Pump &amp; CNG ERP</span>
                <h2 class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-navy-800">Complete Single Pump Management System</h2>
            </div>

            <div class="bg-white rounded-2xl p-7 border border-slate-200 card-shadow">
                <span class="px-3 py-1 rounded-full bg-slate-100 text-navy-800 text-xs font-bold">{{ $site['plan_single_badge'] ?? 'Single Pump System' }}</span>
                <h3 class="mt-3 text-xl font-extrabold text-navy-800">{{ $site['plan_single_title'] ?? '1 Petrol / CNG Station' }}</h3>
                <p class="mt-2 text-sm text-slate-600">{{ $site['plan_single_desc'] ?? 'Clean, focused interface without multi-branch clutter.' }}</p>
                <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                    <li class="flex items-center gap-2"><span class="text-emerald-500 font-bold">✓</span> Full Fuel, CNG &amp; Lubricant Sales</li>
                    <li class="flex items-center gap-2"><span class="text-emerald-500 font-bold">✓</span> Tank Dip, Purchases &amp; Daily Closing</li>
                    <li class="flex items-center gap-2"><span class="text-emerald-500 font-bold">✓</span> Complete Accounting &amp; PDF/Excel Reports</li>
                </ul>
            </div>
        </div>
    </section>

    {{-- Custom Dynamic Sections (Created per Client in Super Admin Settings) --}}
    @if (! empty($homeCustomSections))
        <section class="py-16 bg-gradient-to-b from-white to-surface border-t border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                @foreach ($homeCustomSections as $secIdx => $sec)
                    @php
                        $secImages = $sec['images'] ?? [];
                        $imgCount = count($secImages);
                        $isReversed = $secIdx % 2 === 1;
                        $secAnchor = $sec['slug'] ?? ('custom-section-' . ($secIdx + 1));
                    @endphp
                    <div id="{{ $secAnchor }}" class="scroll-mt-24 rounded-3xl bg-white border border-slate-200/90 shadow-xl shadow-navy-900/[0.06] overflow-hidden">
                        <div class="grid {{ $imgCount > 0 ? 'lg:grid-cols-12' : 'grid-cols-1' }} items-stretch">
                            {{-- Content Column --}}
                            <div class="{{ $imgCount > 0 ? 'lg:col-span-5' : '' }} {{ $isReversed && $imgCount > 0 ? 'lg:order-2' : '' }} p-8 sm:p-10 lg:p-12 flex flex-col justify-center space-y-5">
                                @if (! empty($sec['badge']))
                                    <div>
                                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 text-[11px] font-extrabold uppercase tracking-wider">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ $sec['badge'] }}
                                        </span>
                                    </div>
                                @endif

                                <h3 class="text-2xl sm:text-3xl font-extrabold text-navy-800 tracking-tight leading-[1.2]">
                                    {{ $sec['title'] }}
                                </h3>

                                @if (! empty($sec['desc']))
                                    <div class="text-slate-600 text-sm sm:text-base leading-7 space-y-2">
                                        {!! nl2br(e($sec['desc'])) !!}
                                    </div>
                                @endif

                                @if (! empty($sec['btn_text']))
                                    <div class="pt-2">
                                        <a href="{{ $sec['btn_url'] ?: '#' }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold shadow-lg shadow-emerald-500/25 transition-all">
                                            {{ $sec['btn_text'] }}
                                        </a>
                                    </div>
                                @endif
                            </div>

                            {{-- Pro Interactive Media Showcase Column --}}
                            @if ($imgCount > 0)
                                <div class="lg:col-span-7 {{ $isReversed ? 'lg:order-1' : '' }} bg-navy-900/[0.03] p-5 sm:p-7 flex flex-col justify-center gap-3.5 border-t lg:border-t-0 {{ $isReversed ? 'lg:border-r' : 'lg:border-l' }} border-slate-100">
                                    <div class="relative overflow-hidden rounded-2xl border border-slate-200/90 shadow-lg bg-white aspect-[16/10]">
                                        <img
                                            id="customSecMain_{{ $secIdx }}"
                                            src="{{ asset($secImages[0]) }}"
                                            alt="{{ $sec['title'] }}"
                                            class="w-full h-full object-cover object-center transition-opacity duration-300"
                                        >
                                    </div>

                                    @if ($imgCount > 1)
                                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                                            @foreach ($secImages as $imgIdx => $imgPath)
                                                <button
                                                    type="button"
                                                    onclick="document.getElementById('customSecMain_{{ $secIdx }}').src='{{ asset($imgPath) }}'"
                                                    class="group relative overflow-hidden rounded-xl border-2 {{ $imgIdx === 0 ? 'border-emerald-500' : 'border-slate-200 hover:border-emerald-400' }} bg-white aspect-[16/10] focus:outline-none transition-all"
                                                >
                                                    <img
                                                        src="{{ asset($imgPath) }}"
                                                        alt="{{ $sec['title'] }} {{ $imgIdx + 1 }}"
                                                        class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-300"
                                                    >
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Rich Multi-Column Footer --}}
    <footer id="contact" class="mt-auto bg-navy-900 text-slate-300 pt-12 pb-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-white/10">
                <div class="space-y-3">
                    @include('partials.logo', ['light' => true])
                    <p class="text-xs text-slate-400 leading-relaxed pt-1">
                        {{ $site['footer_desc'] ?? 'Enterprise Petrol Pump & CNG Management SaaS built on Laravel 12 for single stations and multi-branch fuel networks.' }}
                    </p>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Quick Links</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="#top" class="hover:text-emerald-400 transition-colors">Home</a></li>
                        <li><a href="#stations" class="hover:text-emerald-400 transition-colors">Stations &amp; Fuel</a></li>
                        <li><a href="#preview" class="hover:text-emerald-400 transition-colors">Dashboard Preview</a></li>
                        <li><a href="#plans" class="hover:text-emerald-400 transition-colors">Single &amp; Multi-Pump Plans</a></li>
                        @auth
                            <li><a href="{{ $dashboardUrl }}" class="hover:text-emerald-400 transition-colors">Dashboard</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-emerald-400 transition-colors">Sign In</a></li>
                        @endauth
                    </ul>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Core Modules</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="#modules" class="hover:text-emerald-400 transition-colors">Meter &amp; Manual Sales</a></li>
                        <li><a href="#modules" class="hover:text-emerald-400 transition-colors">CNG Operations</a></li>
                        <li><a href="#modules" class="hover:text-emerald-400 transition-colors">Tank &amp; Dip Reconciliation</a></li>
                        <li><a href="#modules" class="hover:text-emerald-400 transition-colors">Double-Entry Accounting</a></li>
                        <li><a href="#modules" class="hover:text-emerald-400 transition-colors">Shifts &amp; Daily Closing</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Portal &amp; Support</h4>
                    <ul class="space-y-2 text-xs">
                        @auth
                            <li><a href="{{ $dashboardUrl }}" class="hover:text-emerald-400 transition-colors">Go to Dashboard</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-emerald-400 transition-colors">Owner Portal Login</a></li>
                        @endauth
                        <li><a href="#preview" class="hover:text-emerald-400 transition-colors">Live System Preview</a></li>
                        <li class="pt-1 text-slate-400">Support: <span class="text-white font-medium">{{ $site['support_email'] ?? 'support@pso-erp.local' }}</span></li>
                    </ul>
                </div>
            </div>

            <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
                <div>
                    <span class="font-semibold text-white">{{ $site['footer_title'] ?? 'PSO Petrol Pump & CNG Management System' }}</span>
                    <span class="mx-2 text-slate-600">|</span>
                    <span>Powered by <strong class="text-slate-200">Laravel 12</strong></span>
                </div>
                <div class="flex items-center gap-4">
                    <span>Version 1.0.0</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-400">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        System Online
                    </span>
                </div>
            </div>
        </div>
    </footer>
@endsection
