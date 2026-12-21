@php
    $resolvedTenantId = $brandTenantId ?? (auth()->check() ? auth()->user()->tenant_id : null);
    $loadSuperAdminBrand = $resolvedTenantId === null && auth()->check() && auth()->user()->isSuperAdmin() && request()->routeIs('admin.*');
    $site = ($resolvedTenantId !== null || $loadSuperAdminBrand)
        ? \App\Models\SiteSetting::allAsMap($resolvedTenantId)
        : [];
    $brandName = $site['brand_name'] ?? 'PSO';
    $brandAccent = $site['brand_accent'] ?? 'ERP';
    $brandTagline = $site['brand_tagline'] ?? 'Petrol Pump & CNG';
    $logoPath = $site['logo_path'] ?? null;
@endphp
<a href="{{ route('home') }}" class="inline-flex items-center gap-3 group min-w-0 max-w-full">
    @if ($logoPath)
        <img src="{{ asset($logoPath) }}" alt="{{ $brandName }}" class="w-9 h-9 rounded-xl object-cover shadow-md shrink-0">
    @else
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center shadow-md shadow-emerald-500/25 group-hover:scale-105 transition-transform shrink-0">
            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" fill="currentColor" fill-opacity="0.22"/>
                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                <path d="M12 18a3.5 3.5 0 0 0 3.5-3.5c0-1.5-1.5-3-3.5-4.5-2 1.5-3.5 3-3.5 4.5A3.5 3.5 0 0 0 12 18z"/>
            </svg>
        </div>
    @endif
    <div class="leading-tight min-w-0 flex-1">
        <span class="block text-base font-extrabold tracking-tight truncate {{ $light ?? false ? 'text-white' : 'text-navy-800' }}" title="{{ trim($brandName . ' ' . $brandAccent) }}">
            {{ $brandName }} <span class="text-emerald-500">{{ $brandAccent }}</span>
        </span>
        <span class="block text-[11px] font-medium truncate {{ $light ?? false ? 'text-slate-300' : 'text-slate-500' }}" title="{{ $brandTagline }}">
            {{ $brandTagline }}
        </span>
    </div>
</a>
