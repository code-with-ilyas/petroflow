@extends('layouts.dashboard')

@section('title', 'Site Settings — ' . \App\Models\SiteSetting::softwareName(auth()->user()->tenant_id))

@section('content')
    <style>
        @media (max-width: 1023px) {
            .pf-site-cards { display:none !important; }
            .pf-site-settings > div { background:transparent !important; border:0 !important; box-shadow:none !important; padding:0 !important; }
            .pf-site-settings h3 { color:#e64a19 !important; text-transform:uppercase; letter-spacing:.04em; border:0 !important; font-size:.95rem !important; }
            .pf-site-settings input[type="text"], .pf-site-settings input[type="email"] { font-weight:800; border-radius:.9rem !important; padding:.85rem 1rem !important; }
            .pf-site-settings button[type="submit"] { background:#101828 !important; border-radius:999px !important; padding:.8rem 1.6rem !important; }
        }
    </style>
    <div class="pf-page-head flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Site Settings</h2>
            <p class="text-xs sm:text-sm text-slate-500">
                Your own branding for <span class="font-bold text-navy-800">{{ $tenant->name }}</span> — software name, logo, favicon and contact details.
                These settings apply only inside your account: sidebar, browser tab and all print pages.
            </p>
        </div>
        <button type="submit" form="tenantSiteSettingsForm" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-md shrink-0">
            <x-icon name="save" class="w-3.5 h-3.5" />
            Save Settings
        </button>
    </div>

    {{-- Mobile: Design 1 Users & Settings cards picture same-to-same --}}
    <section class="pf-mobile pf-site-cards" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Users & Settings', 'subtitle' => 'Software settings', 'chips' => [['all', 'All'], ['ready', 'Ready']]])
        <div class="pf-cards" data-pf-cards>
            <x-mobile-card :title="auth()->user()->name" subtitle="Petrol pump admin" amount="Active" pill="Client" pill-type="green" status="ready">
                <a class="pf-act pf-act-green" href="{{ route('employees.index') }}">View</a>
                <a class="pf-act pf-act-blue" href="{{ route('employees.index') }}">Edit</a>
                <a class="pf-act pf-act-orange" href="{{ route('employees.index') }}">Open</a>
            </x-mobile-card>
            <x-mobile-card title="Site Settings" subtitle="Logo / naam / number" amount="Set" pill="Ready" pill-type="green" status="ready">
                <a class="pf-act pf-act-green" href="#tenantSiteSettingsForm">View</a>
                <a class="pf-act pf-act-blue" href="#tenantSiteSettingsForm">Edit</a>
                <a class="pf-act pf-act-orange" href="#tenantSiteSettingsForm">Open</a>
            </x-mobile-card>
            <x-mobile-card title="Backup" subtitle="Data backup" amount="Daily" pill="Ready" pill-type="green" status="ready">
                <a class="pf-act pf-act-green" href="{{ route('backup.index') }}">View</a>
                <a class="pf-act pf-act-blue" href="{{ route('backup.index') }}">Edit</a>
                <a class="pf-act pf-act-orange" href="{{ route('backup.index') }}">Open</a>
            </x-mobile-card>
        </div>
    </section>

    <form id="tenantSiteSettingsForm" method="POST" action="{{ route('site-settings.update') }}" enctype="multipart/form-data" class="pf-entry-form pf-site-settings space-y-6 text-xs sm:text-sm" data-pf-mode="edit" data-pf-title="Site Settings" data-pf-subtitle="{{ $tenant->name }}">
        @csrf

        {{-- Logo & Favicon --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">Logo &amp; Favicon</h3>
            <div class="grid sm:grid-cols-2 gap-4 items-center p-4 rounded-xl bg-surface border border-slate-200/80">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Upload Logo</label>
                    <input type="file" name="logo_file" accept="image/*" class="w-full text-xs text-slate-600">
                    <p class="text-[11px] text-slate-500 mt-1">Square image recommended, max 2 MB. Shown in the sidebar and on every print page.</p>
                    @if (! empty($settings['logo_path']))
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-semibold mt-2 cursor-pointer">
                            <input type="checkbox" name="reset_logo" value="1"> Remove my logo (use platform default)
                        </label>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold text-slate-500">Preview:</span>
                    @include('partials.logo', ['brandTenantId' => $tenant->id])
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4 items-center p-4 rounded-xl bg-surface border border-slate-200/80">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Upload Favicon (Browser Tab Icon)</label>
                    <input type="file" name="favicon_file" accept=".png,.ico,.jpg,.jpeg,image/png,image/x-icon" class="w-full text-xs text-slate-600">
                    <p class="text-[11px] text-slate-500 mt-1">PNG or ICO, square image recommended (32×32 or larger), max 1 MB. If no favicon is set, your logo is used.</p>
                    @if (! empty($settings['favicon_path']))
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-semibold mt-2 cursor-pointer">
                            <input type="checkbox" name="reset_favicon" value="1"> Remove my favicon
                        </label>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold text-slate-500">Current Favicon:</span>
                    <img src="{{ \App\Models\SiteSetting::faviconUrl($tenant->id) }}" alt="Favicon" class="w-8 h-8 rounded-full border border-slate-200 object-cover bg-white">
                    <span class="text-[11px] text-slate-500">Appears in the browser tab on all your account pages.</span>
                </div>
            </div>
        </div>

        {{-- Brand Name --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">Software / Station Name</h3>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Brand Name</label>
                    <input type="text" name="brand_name" required maxlength="50"
                        value="{{ old('brand_name', $settings['brand_name'] ?? ($branding['brand_name'] ?? $tenant->name)) }}"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="e.g. Ghaffar">
                    <p class="text-[11px] text-slate-500 mt-1">Main name shown in the sidebar, browser tab and print headers.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Brand Accent</label>
                    <input type="text" name="brand_accent" maxlength="50"
                        value="{{ old('brand_accent', $settings['brand_accent'] ?? ($branding['brand_accent'] ?? '')) }}"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="e.g. Fuels">
                    <p class="text-[11px] text-slate-500 mt-1">Second word, shown in green next to the brand name.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Tagline</label>
                    <input type="text" name="brand_tagline" maxlength="100"
                        value="{{ old('brand_tagline', $settings['brand_tagline'] ?? ($branding['brand_tagline'] ?? (auth()->user()->tenant->hasFuelType('cng') ? 'Petrol Pump & CNG' : 'Petrol Pump'))) }}"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="e.g. Petrol Pump">
                    <p class="text-[11px] text-slate-500 mt-1">Small line under the brand name.</p>
                </div>
            </div>
        </div>

        {{-- Dashboard & Footer --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">Dashboard &amp; Footer</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Dashboard Title</label>
                    <input type="text" name="dashboard_title" maxlength="120"
                        value="{{ old('dashboard_title', $settings['dashboard_title'] ?? ($branding['dashboard_title'] ?? \App\Models\SiteSetting::dashboardTitle(auth()->user()->tenant_id))) }}"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="e.g. Petrol Pump Management System">
                    <p class="text-[11px] text-slate-500 mt-1">Big title shown at the top of your dashboard.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Footer Tagline</label>
                    <input type="text" name="footer_tagline" maxlength="120"
                        value="{{ old('footer_tagline', $settings['footer_tagline'] ?? ($branding['footer_tagline'] ?? 'Fueling a Better Tomorrow')) }}"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="e.g. Fueling a Better Tomorrow">
                    <p class="text-[11px] text-slate-500 mt-1">Shown in the sidebar card and the dashboard footer.</p>
                </div>
            </div>
        </div>

        {{-- Contact & Address --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">Contact &amp; Address (Print Pages)</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Support Phone</label>
                    <input type="text" name="support_phone" maxlength="30"
                        value="{{ old('support_phone', $settings['support_phone'] ?? '') }}"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="03XX-XXXXXXX">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Support Email</label>
                    <input type="email" name="support_email" maxlength="150"
                        value="{{ old('support_email', $settings['support_email'] ?? '') }}"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="support@yourstation.pk">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-navy-800 mb-1">Business Address</label>
                <input type="text" name="business_address" maxlength="255"
                    value="{{ old('business_address', $settings['business_address'] ?? ($tenant->address ?? '')) }}"
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300" placeholder="e.g. Main GT Road, Gujranwala">
                <p class="text-[11px] text-slate-500 mt-1">Shown under your name on sale receipts, reports and ledgers.</p>
            </div>
        </div>

        <div class="flex items-center justify-end">
            <button type="submit" class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-md">
                <x-icon name="save" class="w-3.5 h-3.5" />
                Save Settings
            </button>
        </div>
    </form>
@endsection
