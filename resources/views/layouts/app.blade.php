<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $brandTenantIdForHead = $brandTenantId ?? (auth()->check() ? auth()->user()->tenant_id : null);
        $softwareName = \App\Models\SiteSetting::softwareName($brandTenantIdForHead);
        $faviconUrl = \App\Models\SiteSetting::faviconUrl($brandTenantIdForHead);
    @endphp
    <title>@yield('title', $softwareName . ' — Petrol Pump & CNG Management System')</title>
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    @php
        $appTenantId = $brandTenantId ?? (auth()->check() ? auth()->user()->tenant_id : null);
        $appTheme = $appTenantId ? \App\Models\SiteSetting::allAsMap($appTenantId) : [];
        $tp = $appTheme['theme_primary'] ?? '#0b2545';
        $tpd = $appTheme['theme_primary_dark'] ?? '#081c36';
        $tpl = $appTheme['theme_primary_light'] ?? '#10345e';
        $ta = $appTheme['theme_accent'] ?? '#00a859';
        $tah = $appTheme['theme_accent_hover'] ?? '#00914d';
        $ts = $appTheme['theme_surface'] ?? '#f4f7fa';
        $tc = $appTheme['theme_card'] ?? '#ffffff';
        $tt = $appTheme['theme_text'] ?? '#0f2942';
    @endphp
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        navy: {
                            900: '{{ $tpd }}',
                            800: '{{ $tp }}',
                            700: '{{ $tpl }}',
                            600: '{{ $tpl }}',
                        },
                        emerald: {
                            500: '{{ $ta }}',
                            600: '{{ $tah }}',
                            400: '{{ $ta }}',
                        },
                        surface: '{{ $ts }}',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background-color: {{ $ts }}; color: {{ $tt }}; }
        .card-shadow { box-shadow: 0 4px 20px rgba(11, 37, 69, 0.06); background-color: {{ $tc }}; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col text-slate-800 antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
