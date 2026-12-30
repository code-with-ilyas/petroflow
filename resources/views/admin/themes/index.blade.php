@extends('layouts.dashboard')

@section('title', 'Theme & Colors — Super Admin')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Theme &amp; Color Studio</h2>
            <p class="text-xs sm:text-sm text-slate-500">Customize sidebar, buttons, tables, cards, and page background colors per account.</p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <form method="POST" action="{{ route('admin.themes.reset') }}">
                @csrf
                <input type="hidden" name="tenant_id" value="{{ $selectedTenant?->id }}">
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-navy-800 text-xs font-bold">
                    <x-icon name="reset" class="w-3.5 h-3.5" />
                    Reset Default
                </button>
            </form>
            <button type="submit" form="themeForm" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-md">
                <x-icon name="save" class="w-3.5 h-3.5" />
                Save Theme Colors
            </button>
        </div>
    </div>

    {{-- Account Selector --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
        <form method="GET" action="{{ route('admin.themes.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 text-xs sm:text-sm">
            <label class="font-extrabold text-navy-800 shrink-0">Select Account / Client:</label>
            <select name="tenant_id" onchange="this.form.submit()" class="w-full flex-1 px-4 py-2 rounded-xl border border-slate-300 font-bold text-navy-800 bg-surface">
                <option value="" {{ ! $selectedTenant ? 'selected' : '' }}>Global Default (Super Admin &amp; Main Platform)</option>
                @foreach ($tenants as $t)
                    <option value="{{ $t->id }}" {{ $selectedTenant?->id === $t->id ? 'selected' : '' }}>
                        {{ $t->name }} — {{ $t->owner_name }} ({{ $t->email }}) | {{ ucfirst($t->pump_mode) }} Pump
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- 1-Click Presets --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-3">
        <div class="text-xs font-extrabold uppercase tracking-wider text-slate-500">1-Click Pro Color Presets</div>
        <div class="flex flex-wrap gap-2.5 text-xs">
            @php
                $presets = [
                    ['name' => 'PSO Navy & Emerald', 'p' => '#0b2545', 'pd' => '#081c36', 'pl' => '#10345e', 'a' => '#00a859', 'ah' => '#00914d', 's' => '#f4f7fa', 'c' => '#ffffff', 'th' => '#f8fafc', 't' => '#0f2942'],
                    ['name' => 'Royal Blue & Amber', 'p' => '#1e3a8a', 'pd' => '#172554', 'pl' => '#1d4ed8', 'a' => '#d97706', 'ah' => '#b45309', 's' => '#f1f5f9', 'c' => '#ffffff', 'th' => '#eff6ff', 't' => '#0f172a'],
                    ['name' => 'Charcoal & Crimson', 'p' => '#18181b', 'pd' => '#09090b', 'pl' => '#27272a', 'a' => '#dc2626', 'ah' => '#b91c1c', 's' => '#f4f4f5', 'c' => '#ffffff', 'th' => '#fef2f2', 't' => '#18181b'],
                    ['name' => 'Deep Teal & Cyan', 'p' => '#134e4a', 'pd' => '#042f2e', 'pl' => '#0f766e', 'a' => '#0891b2', 'ah' => '#0e7490', 's' => '#f0fdfa', 'c' => '#ffffff', 'th' => '#ecfeff', 't' => '#134e4a'],
                    ['name' => 'Forest & Gold', 'p' => '#14532d', 'pd' => '#052e16', 'pl' => '#166534', 'a' => '#ca8a04', 'ah' => '#a16207', 's' => '#f7fee7', 'c' => '#ffffff', 'th' => '#fefce8', 't' => '#14532d'],
                ];
            @endphp
            @foreach ($presets as $pr)
                <button type="button" onclick='applyPreset(@json($pr))' class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 hover:border-slate-400 bg-surface font-bold text-navy-800 transition-all">
                    <span class="w-3.5 h-3.5 rounded-full" style="background: {{ $pr['p'] }}"></span>
                    <span class="w-3.5 h-3.5 rounded-full -ml-1.5 ring-2 ring-white" style="background: {{ $pr['a'] }}"></span>
                    <span>{{ $pr['name'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Color Pickers Form --}}
        <form id="themeForm" method="POST" action="{{ route('admin.themes.update') }}" class="pf-entry-form lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 space-y-4" data-pf-mode="edit">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $selectedTenant?->id }}">
            <h3 class="text-base font-extrabold text-navy-800 border-b border-slate-100 pb-2">Custom Color Controls</h3>

            <div class="grid sm:grid-cols-2 gap-4 text-xs">
                @php
                    $fields = [
                        'theme_primary' => ['Sidebar & Primary Color', 'Sidebar, dark headers & primary accents'],
                        'theme_primary_dark' => ['Sidebar Dark Gradient', 'Bottom of sidebar & dark panels'],
                        'theme_primary_light' => ['Sidebar Hover / Light', 'Hover & secondary navy shade'],
                        'theme_accent' => ['Buttons & Active Pill', 'Primary action buttons & active links'],
                        'theme_accent_hover' => ['Button Hover Color', 'Hover state for accent buttons'],
                        'theme_surface' => ['Page Background', 'Main dashboard & page canvas'],
                        'theme_card' => ['Cards & Table Body', 'White card & table container background'],
                        'theme_table_header' => ['Table Header Tint', 'Background tint for table headers'],
                        'theme_text' => ['Main Heading Text', 'Primary text & heading color'],
                    ];
                @endphp

                @foreach ($fields as $key => [$label, $desc])
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-surface border border-slate-200/80">
                        <div>
                            <div class="font-bold text-navy-800">{{ $label }}</div>
                            <div class="text-[11px] text-slate-500">{{ $desc }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <input type="color" id="picker_{{ $key }}" name="{{ $key }}" value="{{ $theme[$key] }}" oninput="updateLivePreview()" class="w-10 h-9 rounded-lg border border-slate-300 cursor-pointer p-0.5 bg-white">
                        </div>
                    </div>
                @endforeach
            </div>
        </form>

        {{-- Live Mini Preview --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-3">
            <h3 class="text-base font-extrabold text-navy-800">Live Theme Preview</h3>
            <div id="previewBox" class="rounded-2xl overflow-hidden border border-slate-200 flex h-72" style="background: {{ $theme['theme_surface'] }}; color: {{ $theme['theme_text'] }};">
                <div id="prevSidebar" class="w-32 p-3 flex flex-col justify-between text-white" style="background: linear-gradient(to bottom, {{ $theme['theme_primary'] }}, {{ $theme['theme_primary_dark'] }});">
                    <div class="space-y-1.5 text-[11px] font-semibold">
                        <div class="font-extrabold text-xs pb-2 border-b border-white/10">Brand ERP</div>
                        <div id="prevActiveNav" class="px-2.5 py-1.5 rounded-lg text-white" style="background: {{ $theme['theme_accent'] }};">Dashboard</div>
                        <div class="px-2.5 py-1 text-white/75">Sales</div>
                        <div class="px-2.5 py-1 text-white/75">Customers</div>
                        <div class="px-2.5 py-1 text-white/75">Reports</div>
                    </div>
                    <div class="text-[10px] text-white/60">Sidebar Preview</div>
                </div>
                <div class="flex-1 p-3.5 space-y-3">
                    <div id="prevCard" class="rounded-xl p-3 border border-slate-200 flex items-center justify-between" style="background: {{ $theme['theme_card'] }};">
                        <span class="text-xs font-extrabold">Today's Sales</span>
                        <button type="button" id="prevBtn" class="px-2.5 py-1 rounded-lg text-white text-[10px] font-bold" style="background: {{ $theme['theme_accent'] }};">+ New Sale</button>
                    </div>
                    <div id="prevTableCard" class="rounded-xl border border-slate-200 overflow-hidden" style="background: {{ $theme['theme_card'] }};">
                        <div id="prevThead" class="px-3 py-1.5 text-[10px] font-bold uppercase border-b border-slate-200" style="background: {{ $theme['theme_table_header'] }};">
                            Sample Table Header
                        </div>
                        <div class="p-3 text-[11px] space-y-1">
                            <div class="flex justify-between"><span>Super Petrol</span><span class="font-bold">Rs. 25,000</span></div>
                            <div class="flex justify-between"><span>CNG Gas</span><span class="font-bold">Rs. 12,400</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateLivePreview() {
            const p = document.getElementById('picker_theme_primary').value;
            const pd = document.getElementById('picker_theme_primary_dark').value;
            const a = document.getElementById('picker_theme_accent').value;
            const s = document.getElementById('picker_theme_surface').value;
            const c = document.getElementById('picker_theme_card').value;
            const th = document.getElementById('picker_theme_table_header').value;
            const t = document.getElementById('picker_theme_text').value;

            document.getElementById('previewBox').style.background = s;
            document.getElementById('previewBox').style.color = t;
            document.getElementById('prevSidebar').style.background = `linear-gradient(to bottom, ${p}, ${pd})`;
            document.getElementById('prevActiveNav').style.background = a;
            document.getElementById('prevBtn').style.background = a;
            document.getElementById('prevCard').style.background = c;
            document.getElementById('prevTableCard').style.background = c;
            document.getElementById('prevThead').style.background = th;
        }

        function applyPreset(pr) {
            document.getElementById('picker_theme_primary').value = pr.p;
            document.getElementById('picker_theme_primary_dark').value = pr.pd;
            document.getElementById('picker_theme_primary_light').value = pr.pl;
            document.getElementById('picker_theme_accent').value = pr.a;
            document.getElementById('picker_theme_accent_hover').value = pr.ah;
            document.getElementById('picker_theme_surface').value = pr.s;
            document.getElementById('picker_theme_card').value = pr.c;
            document.getElementById('picker_theme_table_header').value = pr.th;
            document.getElementById('picker_theme_text').value = pr.t;
            updateLivePreview();
        }
    </script>
@endsection
