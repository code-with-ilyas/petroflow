<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $printTenantId = auth()->check() ? auth()->user()->tenant_id : null;
        $softwareName = \App\Models\SiteSetting::softwareName($printTenantId);
        $faviconUrl = \App\Models\SiteSetting::faviconUrl($printTenantId);
    @endphp
    <title>@yield('title', 'Print Document — ' . $softwareName)</title>
    <link rel="icon" href="{{ $faviconUrl }}">
    <script src="{{ asset('vendor/tailwind/tailwind.js') }}"></script>
    <style>
        @page {
            size: A4;
            margin: 12mm;
            @bottom-center {
                content: "Page " counter(page) " of " counter(pages);
                font-size: 9px;
                color: #64748b;
            }
        }
        @media print {
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            table {
                page-break-inside: auto;
            }
            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
            thead {
                display: table-header-group;
            }
            tfoot {
                display: table-footer-group;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-900 antialiased min-h-screen py-6 px-4">
    @php
        $user = auth()->user();
        $tenant = $user?->tenant;
        $site = \App\Models\SiteSetting::branding($tenant?->id);
        $companyName = trim(($site['brand_name'] ?? ($tenant->name ?? 'PSO')) . ' ' . ($site['brand_accent'] ?? ''));
        $tagline = $site['brand_tagline'] ?? 'Petrol Pump & CNG Management System';
        $logoPath = $site['logo_path'] ?? null;
        $supportLine = trim(collect([$site['support_phone'] ?? null, $site['support_email'] ?? null])->filter()->implode(' • '));
        $businessAddress = $site['business_address'] ?? null;
        $stationName = ($station ?? null)?->name ?? $user?->currentStation?->name;
    @endphp

    {{-- Floating Action Toolbar (Hidden when printing) --}}
    <div class="no-print max-w-5xl mx-auto mb-4 flex items-center justify-between gap-3 bg-white rounded-xl border border-slate-200 px-4 py-3 shadow-sm">
        <div class="text-xs text-slate-600 font-medium">
            Print Preview — Ready for A4 Print or Save as PDF
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="closeOrReturn()" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                Close
            </button>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#0b2545] hover:bg-[#081c36] text-white text-xs font-bold shadow-sm">
                Print / Save PDF
            </button>
        </div>
    </div>

    {{-- Clean A4 Document Sheet --}}
    <div class="print-sheet max-w-5xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-lg p-8 space-y-6">
        {{-- Document Header --}}
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b-2 border-slate-800">
            <div class="flex items-center gap-3">
                @if ($logoPath)
                    <img src="{{ \App\Models\SiteSetting::imageUrl($logoPath) }}" alt="{{ $companyName }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200">
                @else
                    <img src="{{ asset('favicon.svg') }}" alt="{{ $companyName }}" class="w-12 h-12 rounded-xl">
                @endif
                <div>
                    <h1 class="text-xl font-extrabold text-[#0b2545] tracking-tight">{{ $companyName }}</h1>
                    <p class="text-xs text-slate-500 font-medium">{{ $tagline }}</p>
                    @if ($stationName)
                        <p class="text-[11px] font-semibold text-slate-600">Station: {{ $stationName }}</p>
                    @endif
                    @if ($supportLine)
                        <p class="text-[11px] text-slate-400">{{ $supportLine }}</p>
                    @endif
                    @if ($businessAddress)
                        <p class="text-[11px] text-slate-400">{{ $businessAddress }}</p>
                    @endif
                </div>
            </div>

            <div class="text-left sm:text-right space-y-0.5">
                <div class="text-base font-extrabold text-[#0b2545] uppercase tracking-wide">@yield('doc_title', 'Statement')</div>
                <div class="text-xs text-slate-600">@yield('doc_subtitle')</div>
                <div class="text-[11px] text-slate-400">
                    Printed: {{ now()->format('d M Y, h:i A') }} &bull; By: {{ $user?->name ?? 'System' }}
                </div>
            </div>
        </div>

        {{-- Document Body --}}
        @yield('content')

        {{-- Signature Footer --}}
        <div class="pt-8 mt-8 border-t border-slate-200 grid grid-cols-2 gap-8 text-xs text-slate-500">
            <div>
                <div class="h-8 border-b border-dashed border-slate-300 w-48 mb-1"></div>
                <span class="font-semibold">Prepared By ({{ $user?->name ?? 'Staff' }})</span>
            </div>
            <div class="text-right">
                <div class="h-8 border-b border-dashed border-slate-300 w-48 ml-auto mb-1"></div>
                <span class="font-semibold">Authorized Signature / Stamp</span>
            </div>
        </div>

        <div class="pt-4 text-center text-[10px] text-slate-400">
            {{ $softwareName }} &bull; Computer generated document — signature not required for system copies.
        </div>
    </div>

    <script>
        const printBackUrl = @json(request('back') ?: url()->previous() ?: route('dashboard'));

        function closeOrReturn() {
            window.close();
            setTimeout(function () {
                if (!window.closed) {
                    window.location.href = printBackUrl;
                }
            }, 200);
        }

        window.addEventListener('afterprint', function () {
            closeOrReturn();
        });

        window.addEventListener('load', function () {
            if (new URLSearchParams(window.location.search).get('auto') === '1') {
                setTimeout(() => window.print(), 300);
            }
        });
    </script>
</body>
</html>
