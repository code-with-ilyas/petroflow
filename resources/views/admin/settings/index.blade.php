@extends('layouts.dashboard')

@section('title', 'Home Page Settings — Super Admin')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Dynamic Home Page CMS</h2>
            <p class="text-xs sm:text-sm text-slate-500">Select any client to customize their Home Page, Logo, Images, and Custom Sections.</p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ $selectedTenant ? route('home', ['client' => $selectedTenant->slug]) : route('home') }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">
                <x-icon name="eye" class="w-3.5 h-3.5" />
                Preview {{ $selectedTenant ? $selectedTenant->name : 'Global Default' }}
            </a>
            <button type="submit" form="siteSettingsForm" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-md">
                <x-icon name="save" class="w-3.5 h-3.5" />
                Save All Settings
            </button>
        </div>
    </div>

    {{-- Client / Tenant Selector --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-4">
        <div class="flex flex-col gap-3">
            <form method="GET" action="{{ route('admin.settings.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 text-xs sm:text-sm min-w-0">
                <label class="font-extrabold text-navy-800 shrink-0">Select Account / Client:</label>
                <select name="tenant_id" onchange="this.form.submit()" class="w-full flex-1 min-w-0 px-4 py-2 rounded-xl border border-slate-300 font-bold text-navy-800 bg-surface truncate">
                    <option value="" {{ ! $selectedTenant ? 'selected' : '' }}>Global Default (Main Platform)</option>
                    @foreach ($tenants as $t)
                        <option value="{{ $t->id }}" {{ $selectedTenant?->id === $t->id ? 'selected' : '' }}>
                            {{ $t->name }} — {{ $t->owner_name }} ({{ $t->email }}) | {{ ucfirst($t->pump_mode) }} Pump • {{ $t->stations->count() }}/{{ $t->station_limit ?? '∞' }} Stations • {{ strtoupper($t->status) }}
                        </option>
                    @endforeach
                </select>
            </form>
            @if ($selectedTenant)
                <div class="text-xs text-slate-500 min-w-0">
                    <span class="font-semibold">Branded URL:</span>
                    <a href="{{ route('home', ['client' => $selectedTenant->slug]) }}" target="_blank" class="font-bold text-emerald-600 hover:underline break-all">
                        {{ url('/?client=' . $selectedTenant->slug) }}
                    </a>
                </div>
            @endif
        </div>

        @if ($selectedTenant)
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t border-slate-100 text-xs">
                <div class="p-3 rounded-xl bg-surface border border-slate-200/70">
                    <div class="text-slate-500 font-semibold">Company &amp; Owner</div>
                    <div class="font-extrabold text-navy-800 mt-0.5">{{ $selectedTenant->name }}</div>
                    <div class="text-slate-600">{{ $selectedTenant->owner_name }}</div>
                </div>
                <div class="p-3 rounded-xl bg-surface border border-slate-200/70">
                    <div class="text-slate-500 font-semibold">Contact Details</div>
                    <div class="font-bold text-navy-800 mt-0.5">{{ $selectedTenant->email }}</div>
                    <div class="text-slate-600">{{ $selectedTenant->phone ?? 'No phone' }}</div>
                </div>
                <div class="p-3 rounded-xl bg-surface border border-slate-200/70">
                    <div class="text-slate-500 font-semibold">Mode &amp; Stations</div>
                    <div class="font-extrabold text-navy-800 mt-0.5">{{ ucfirst($selectedTenant->pump_mode) }} Pump</div>
                    <div class="text-slate-600">{{ $selectedTenant->stations->count() }} / {{ $selectedTenant->station_limit ?? 'Unlimited' }} Stations</div>
                </div>
                <div class="p-3 rounded-xl bg-surface border border-slate-200/70">
                    <div class="text-slate-500 font-semibold">Status &amp; Plan</div>
                    <div class="font-extrabold {{ $selectedTenant->isActive() ? 'text-emerald-600' : 'text-red-600' }} mt-0.5">{{ strtoupper($selectedTenant->status) }}</div>
                    <div class="text-slate-600">{{ $selectedTenant->latestSubscription?->plan_name ?? 'Active Plan' }}</div>
                </div>
            </div>
        @endif
    </div>

    <form id="siteSettingsForm" method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="pf-entry-form space-y-6 text-xs sm:text-sm" data-pf-mode="edit">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $selectedTenant?->id }}">

        {{-- 1. Brand & Logo --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">1. Brand Name &amp; Logo</h3>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Brand Name</label>
                    <input type="text" name="brand_name" required value="{{ old('brand_name', $settings['brand_name'] ?? 'PSO') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Brand Accent</label>
                    <input type="text" name="brand_accent" value="{{ old('brand_accent', $settings['brand_accent'] ?? 'ERP') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Brand Tagline</label>
                    <input type="text" name="brand_tagline" value="{{ old('brand_tagline', $settings['brand_tagline'] ?? 'Petrol Pump & CNG') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4 items-center p-4 rounded-xl bg-surface border border-slate-200/80">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Upload Custom Logo</label>
                    <input type="file" name="logo_file" accept="image/*" class="w-full text-xs text-slate-600">
                    @if (! empty($settings['logo_path']))
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-semibold mt-2 cursor-pointer">
                            <input type="checkbox" name="reset_logo" value="1"> Reset to Default Icon
                        </label>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold text-slate-500">Preview:</span>
                    @include('partials.logo', ['brandTenantId' => $selectedTenant?->id])
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4 items-center p-4 rounded-xl bg-surface border border-slate-200/80">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Upload Favicon (Browser Tab Icon)</label>
                    <input type="file" name="favicon_file" accept=".png,.ico,.jpg,.jpeg,image/png,image/x-icon" class="w-full text-xs text-slate-600">
                    <p class="text-[11px] text-slate-500 mt-1">PNG or ICO, square image recommended (32×32 or larger), max 1 MB. Agar favicon na ho to logo istemal hoga.</p>
                    @if (! empty($settings['favicon_path']))
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-semibold mt-2 cursor-pointer">
                            <input type="checkbox" name="reset_favicon" value="1"> Reset Favicon
                        </label>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold text-slate-500">Current Favicon:</span>
                    <img src="{{ \App\Models\SiteSetting::faviconUrl($selectedTenant?->id) }}" alt="Favicon" class="w-8 h-8 rounded-full border border-slate-200 object-cover bg-white">
                    <span class="text-[11px] text-slate-500">Software Name (Brand Name + Accent) browser tab, sidebar, login aur print headers mein nazar ayega.</span>
                </div>
            </div>
        </div>

        {{-- 2. Hero Section --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">2. Hero Section &amp; Main Image</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Hero Top Badge</label>
                    <input type="text" name="hero_badge" value="{{ old('hero_badge', $settings['hero_badge'] ?? 'Single & Multi-Station SaaS ERP') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Hero Headline</label>
                    <input type="text" name="hero_title" value="{{ old('hero_title', $settings['hero_title'] ?? 'Complete Petrol Pump & CNG Management System') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-navy-800 mb-1">Hero Subtitle</label>
                <textarea name="hero_subtitle" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">{{ old('hero_subtitle', $settings['hero_subtitle'] ?? 'Built for modern fuel stations and multi-branch petroleum networks. Control nozzle meter readings, underground tank dip levels, CNG compressors, shift closings, and double-entry accounting from one dashboard.') }}</textarea>
            </div>
            <div class="grid sm:grid-cols-2 gap-4 items-center p-4 rounded-xl bg-surface border border-slate-200/80">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Hero Station Image</label>
                    <input type="file" name="hero_image_file" accept="image/*" class="w-full text-xs text-slate-600">
                </div>
                <img src="{{ asset($settings['hero_image'] ?? 'images/hero-station.jpg') }}" alt="Hero Preview" class="h-20 w-40 object-cover rounded-xl border border-slate-200">
            </div>
            <div class="grid sm:grid-cols-3 gap-3 pt-2">
                <div class="p-3 rounded-xl bg-surface border border-slate-200/70 space-y-1.5">
                    <div class="text-[11px] font-bold text-navy-800">Stat 1</div>
                    <input type="text" name="stat1_val" value="{{ old('stat1_val', $settings['stat1_val'] ?? '19') }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                    <input type="text" name="stat1_label" value="{{ old('stat1_label', $settings['stat1_label'] ?? 'Integrated Modules') }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                </div>
                <div class="p-3 rounded-xl bg-surface border border-slate-200/70 space-y-1.5">
                    <div class="text-[11px] font-bold text-navy-800">Stat 2</div>
                    <input type="text" name="stat2_val" value="{{ old('stat2_val', $settings['stat2_val'] ?? '100%') }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                    <input type="text" name="stat2_label" value="{{ old('stat2_label', $settings['stat2_label'] ?? 'Tenant & Branch Isolation') }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                </div>
                <div class="p-3 rounded-xl bg-surface border border-slate-200/70 space-y-1.5">
                    <div class="text-[11px] font-bold text-navy-800">Stat 3</div>
                    <input type="text" name="stat3_val" value="{{ old('stat3_val', $settings['stat3_val'] ?? '24/7') }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                    <input type="text" name="stat3_label" value="{{ old('stat3_label', $settings['stat3_label'] ?? 'Meter & Tank Sync') }}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="hero_card1_label" value="{{ old('hero_card1_label', $settings['hero_card1_label'] ?? "Today's Fuel Sales") }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                    <input type="text" name="hero_card1_value" value="{{ old('hero_card1_value', $settings['hero_card1_value'] ?? 'Rs. 850,000') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="hero_card2_label" value="{{ old('hero_card2_label', $settings['hero_card2_label'] ?? 'CNG & Tank Status') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                    <input type="text" name="hero_card2_value" value="{{ old('hero_card2_value', $settings['hero_card2_value'] ?? '78% Stock Active') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                </div>
            </div>
        </div>

        {{-- 3. Stations & Fuel Showcase (3 Cards) --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-5">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">3. Stations &amp; Fuel Showcase (3 Photo Cards)</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Section Eyebrow</label>
                    <input type="text" name="stations_eyebrow" value="{{ old('stations_eyebrow', $settings['stations_eyebrow'] ?? 'Forecourt & Station Operations') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Section Heading</label>
                    <input type="text" name="stations_heading" value="{{ old('stations_heading', $settings['stations_heading'] ?? 'Built for Petrol, Diesel & CNG Pumps') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
            </div>

            <div class="grid lg:grid-cols-3 gap-4">
                @php
                    $cardDefaults = [
                        1 => ['badge' => 'Forecourt & Branches', 'title' => 'Single & Multi-Station Control', 'desc' => 'Manage one pump or switch across Main, City, and Highway branches with separate stock, cash books, and consolidated owner reports.', 'img' => 'images/hero-station.jpg'],
                        2 => ['badge' => 'Nozzle & POS Billing', 'title' => 'Meter & Manual Fuel Sales', 'desc' => 'Capture opening and closing nozzle meter readings automatically, plus manual POS billing for Engine Oil, Lubricants, and credit customers.', 'img' => 'images/car-fueling.jpg'],
                        3 => ['badge' => 'CNG & Tank Dip', 'title' => 'CNG Operations & Tank Stock', 'desc' => 'Dedicated CNG compressor & Kg meter tracking alongside Petrol/Diesel underground tank dip readings and shortage reconciliation.', 'img' => 'images/cng-dispensers.jpg'],
                    ];
                @endphp

                @foreach ($cardDefaults as $num => $def)
                    <div class="p-4 rounded-xl bg-surface border border-slate-200/80 space-y-3">
                        <div class="font-bold text-navy-800 text-xs">Card {{ $num }}</div>
                        <img src="{{ asset($settings["card{$num}_image"] ?? $def['img']) }}" alt="Card {{ $num }}" class="h-24 w-full object-cover rounded-lg border border-slate-200">
                        <input type="file" name="card{{ $num }}_image_file" accept="image/*" class="w-full text-[11px] text-slate-600">
                        <input type="text" name="card{{ $num }}_badge" value="{{ old("card{$num}_badge", $settings["card{$num}_badge"] ?? $def['badge']) }}" placeholder="Badge" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                        <input type="text" name="card{{ $num }}_title" value="{{ old("card{$num}_title", $settings["card{$num}_title"] ?? $def['title']) }}" placeholder="Title" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                        <textarea name="card{{ $num }}_desc" rows="3" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">{{ old("card{$num}_desc", $settings["card{$num}_desc"] ?? $def['desc']) }}</textarea>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- 4. Preview, Modules, Plans & Footer --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">4. Preview, Modules, Plans &amp; Footer</h3>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Preview Eyebrow</label>
                    <input type="text" name="preview_eyebrow" value="{{ old('preview_eyebrow', $settings['preview_eyebrow'] ?? 'Unified ERP Interface') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Preview Heading</label>
                    <input type="text" name="preview_heading" value="{{ old('preview_heading', $settings['preview_heading'] ?? 'Real-Time Station Dashboard') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Preview Subtitle</label>
                    <input type="text" name="preview_subtitle" value="{{ old('preview_subtitle', $settings['preview_subtitle'] ?? 'Clean sidebar navigation, live KPI cards, fuel stock gauges, and branch performance at a glance.') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Modules Eyebrow</label>
                    <input type="text" name="modules_eyebrow" value="{{ old('modules_eyebrow', $settings['modules_eyebrow'] ?? '19 Enterprise Modules') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Modules Heading</label>
                    <input type="text" name="modules_heading" value="{{ old('modules_heading', $settings['modules_heading'] ?? 'Complete Operational & Financial Control') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-surface border border-slate-200/80 space-y-2">
                    <div class="font-bold text-navy-800 text-xs">Single Pump Plan Card</div>
                    <input type="text" name="plan_single_badge" value="{{ old('plan_single_badge', $settings['plan_single_badge'] ?? 'Single Pump Client') }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                    <input type="text" name="plan_single_title" value="{{ old('plan_single_title', $settings['plan_single_title'] ?? '1 Petrol / CNG Station') }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                    <input type="text" name="plan_single_desc" value="{{ old('plan_single_desc', $settings['plan_single_desc'] ?? 'Clean, focused interface without multi-branch clutter.') }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                </div>
                <div class="p-4 rounded-xl bg-surface border border-slate-200/80 space-y-2">
                    <div class="font-bold text-navy-800 text-xs">Multi-Pump Plan Card</div>
                    <input type="text" name="plan_multi_badge" value="{{ old('plan_multi_badge', $settings['plan_multi_badge'] ?? 'Multiple Pump Client') }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                    <input type="text" name="plan_multi_title" value="{{ old('plan_multi_title', $settings['plan_multi_title'] ?? 'Multi-Branch Petroleum Network') }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">
                    <input type="text" name="plan_multi_desc" value="{{ old('plan_multi_desc', $settings['plan_multi_desc'] ?? 'Manage 2, 10, or unlimited stations under one owner account.') }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs">
                </div>
            </div>
        </div>

        {{-- 5. Dedicated Footer & Sidebar Branding (One Clean Div with Clear Text) --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-navy-800">5. Footer &amp; Sidebar Branding ({{ $selectedTenant ? $selectedTenant->name . ' Only' : 'Super Admin / Global Default Alone' }})</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $selectedTenant
                        ? "Changes here update ONLY {$selectedTenant->name}'s Dashboard Footer, Sidebar Card, and Home Footer."
                        : "Changes here update your Super Admin Dashboard Footer & Sidebar Alone (clients with custom settings stay separate)." }}
                </p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Footer Brand Title</label>
                    <input type="text" name="footer_title" value="{{ old('footer_title', $settings['footer_title'] ?? 'PSO Petrol Pump & CNG Management System') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Support Email</label>
                    <input type="email" name="support_email" required value="{{ old('support_email', $settings['support_email'] ?? 'support@pso-erp.local') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Support Phone</label>
                    <input type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone'] ?? '') }}" placeholder="03XX-XXXXXXX" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">App Version &amp; Status Text</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="app_version" value="{{ old('app_version', $settings['app_version'] ?? 'Version 1.0.0') }}" placeholder="Version 1.0.0" class="px-3 py-2 rounded-xl border border-slate-300 text-xs">
                        <input type="text" name="system_status" value="{{ old('system_status', $settings['system_status'] ?? 'System Online') }}" placeholder="System Online" class="px-3 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-navy-800 mb-1">Footer Description (Home Page)</label>
                <input type="text" name="footer_desc" value="{{ old('footer_desc', $settings['footer_desc'] ?? 'Enterprise Petrol Pump & CNG Management SaaS built on Laravel 12 for single stations and multi-branch fuel networks.') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
            </div>

            <div class="p-4 rounded-xl bg-surface border border-slate-200/80 space-y-3">
                <div class="font-bold text-navy-800 text-xs">Dashboard Sidebar Bottom Card (Logo/Image &amp; Clear Text)</div>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 items-center">
                    <input type="text" name="sidebar_card_title" value="{{ old('sidebar_card_title', $settings['sidebar_card_title'] ?? 'Fueling a') }}" placeholder="Top Text (e.g. Fueling a)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs">
                    <input type="text" name="sidebar_card_highlight" value="{{ old('sidebar_card_highlight', $settings['sidebar_card_highlight'] ?? 'Better Tomorrow') }}" placeholder="Highlight Text" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold">
                    <input type="text" name="sidebar_card_subtitle" value="{{ old('sidebar_card_subtitle', $settings['sidebar_card_subtitle'] ?? '') }}" placeholder="Subtitle (blank = Company Name)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs">
                    <input type="file" name="sidebar_card_image_file" accept="image/*" class="text-[11px] text-slate-600">
                </div>
            </div>
        </div>

        {{-- 6. Custom Dynamic Sections Builder --}}
        @php
            $customSections = json_decode($settings['custom_sections'] ?? '[]', true) ?: [];
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-navy-800">5. Custom Sections (Add New Sections for This Account)</h3>
                    <p class="text-xs text-slate-500">Add extra promo banners, branch announcements, or custom info sections to this client's Home Page.</p>
                </div>
                <button type="button" onclick="addCustomSection()" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold">
                    + Add New Section
                </button>
            </div>

            <div id="customSectionsContainer" class="space-y-4">
                @foreach ($customSections as $idx => $sec)
                    <div class="p-4 rounded-xl bg-surface border border-slate-200/80 space-y-3 custom-section-item">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-navy-800">Custom Section #{{ $idx + 1 }}</span>
                            <button type="button" onclick="this.closest('.custom-section-item').remove()" class="text-xs font-bold text-red-600 hover:underline">Remove</button>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3">
                            <input type="text" name="custom_sections[{{ $idx }}][nav_label]" value="{{ $sec['nav_label'] ?? '' }}" placeholder="Header Link Name (e.g. Offers)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                            <input type="text" name="custom_sections[{{ $idx }}][badge]" value="{{ $sec['badge'] ?? '' }}" placeholder="Badge / Eyebrow" class="px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                            <input type="text" name="custom_sections[{{ $idx }}][title]" value="{{ $sec['title'] ?? '' }}" placeholder="Section Title" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 mb-1">Section Content / Description (Supports line breaks)</label>
                            <textarea name="custom_sections[{{ $idx }}][desc]" rows="4" placeholder="Write detailed section description, highlights, or bullet points..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs leading-relaxed bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ $sec['desc'] ?? '' }}</textarea>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <input type="text" name="custom_sections[{{ $idx }}][btn_text]" value="{{ $sec['btn_text'] ?? '' }}" placeholder="Button Text (optional)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs">
                            <input type="text" name="custom_sections[{{ $idx }}][btn_url]" value="{{ $sec['btn_url'] ?? '' }}" placeholder="Button URL (optional)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs">
                        </div>
                        <div class="p-3 rounded-lg bg-white border border-slate-200 space-y-2">
                            <label class="block text-[11px] font-bold text-navy-800">Section Images (Upload 1 or Multiple Images)</label>
                            <input type="file" name="custom_sections[{{ $idx }}][image_files][]" multiple accept="image/*" class="w-full text-[11px] text-slate-600">
                            @if (! empty($sec['images']))
                                <div class="flex flex-wrap gap-2 pt-1">
                                    @foreach ($sec['images'] as $imgPath)
                                        <div class="relative group">
                                            <img src="{{ asset($imgPath) }}" alt="Section Image" class="h-14 w-20 object-cover rounded-lg border border-slate-200">
                                            <input type="hidden" name="custom_sections[{{ $idx }}][existing_images][]" value="{{ $imgPath }}">
                                            <button type="button" onclick="this.parentElement.remove()" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center shadow" title="Remove Image">×</button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </form>

    <script>
        let customSecIndex = {{ count($customSections) }};
        function addCustomSection() {
            const container = document.getElementById('customSectionsContainer');
            const idx = customSecIndex++;
            const html = `
                <div class="p-4 rounded-xl bg-surface border border-slate-200/80 space-y-3 custom-section-item">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-navy-800">New Custom Section</span>
                        <button type="button" onclick="this.closest('.custom-section-item').remove()" class="text-xs font-bold text-red-600 hover:underline">Remove</button>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <input type="text" name="custom_sections[${idx}][nav_label]" placeholder="Header Link Name (e.g. Offers)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        <input type="text" name="custom_sections[${idx}][badge]" placeholder="Badge / Eyebrow" class="px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        <input type="text" name="custom_sections[${idx}][title]" placeholder="Section Title" class="px-3 py-2 rounded-lg border border-slate-300 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Section Content / Description (Supports line breaks)</label>
                        <textarea name="custom_sections[${idx}][desc]" rows="4" placeholder="Write detailed section description, highlights, or bullet points..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs leading-relaxed bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500"></textarea>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <input type="text" name="custom_sections[${idx}][btn_text]" placeholder="Button Text (optional)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs">
                        <input type="text" name="custom_sections[${idx}][btn_url]" placeholder="Button URL (optional)" class="px-3 py-2 rounded-lg border border-slate-300 text-xs">
                    </div>
                    <div class="p-3 rounded-lg bg-white border border-slate-200 space-y-1.5">
                        <label class="block text-[11px] font-bold text-navy-800">Section Images (Upload 1 or Multiple Images)</label>
                        <input type="file" name="custom_sections[${idx}][image_files][]" multiple accept="image/*" class="w-full text-[11px] text-slate-600">
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }
    </script>
@endsection
