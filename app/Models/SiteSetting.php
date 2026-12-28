<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSetting extends Model
{
    protected $fillable = ['tenant_id', 'key', 'value'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Strictly isolate settings per tenant so Super Admin (tenant_id = null)
     * branding and logos never leak to client accounts.
     */
    public static function allAsMap(?int $tenantId = null): array
    {
        try {
            $query = static::query();

            if ($tenantId === null) {
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', $tenantId);
            }

            return $query->pluck('value', 'key')->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public static function getValue(string $key, ?string $default = null, ?int $tenantId = null): ?string
    {
        $map = static::allAsMap($tenantId);

        return $map[$key] ?? $default;
    }

    public static function setMany(array $pairs, ?int $tenantId = null): void
    {
        foreach ($pairs as $key => $value) {
            static::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $value]
            );
        }
    }

    /**
     * Software branding with tenant-first fallback:
     * - tenant context (tenantId given): the tenant's own brand keys win;
     *   any key the tenant has not set falls back to the Super Admin global
     *   default (platform branding), then to built-in defaults in callers.
     *   Tenant settings are managed by the client inside their own account
     *   (Site Settings page); the Super Admin page only sets the platform
     *   default used on login/home and for tenants without own branding.
     * - global context (no tenant): the Super Admin platform branding.
     */
    public static function branding(?int $tenantId = null): array
    {
        $keys = ['brand_name', 'brand_accent', 'brand_tagline', 'footer_tagline', 'dashboard_title', 'logo_path', 'favicon_path', 'support_email', 'support_phone', 'business_address'];

        $tenantMap = $tenantId ? static::allAsMap($tenantId) : [];
        $globalMap = static::allAsMap(null);

        $branding = [];
        foreach ($keys as $key) {
            // A tenant value that was saved (even an empty string, e.g. a
            // cleared accent) wins; only a missing/null tenant value falls
            // back to the platform default.
            $tenantValue = $tenantMap[$key] ?? null;
            $branding[$key] = $tenantValue !== null
                ? $tenantValue
                : ($globalMap[$key] ?? null);
        }

        return $branding;
    }

    /** Footer / sidebar-card tagline, editable per tenant in Site Settings. */
    public static function footerTagline(?int $tenantId = null): string
    {
        $branding = static::branding($tenantId);
        $tagline = trim((string) ($branding['footer_tagline'] ?? ''));

        return $tagline !== '' ? $tagline : 'Fueling a Better Tomorrow';
    }

    /** Dashboard header title, editable per tenant in Site Settings. */
    public static function dashboardTitle(?int $tenantId = null): string
    {
        $branding = static::branding($tenantId);
        $title = trim((string) ($branding['dashboard_title'] ?? ''));

        // No CNG selected for this client: no mention of it anywhere,
        // even in a platform-default title.
        $noCng = $tenantId && ! (Tenant::find($tenantId)?->hasFuelType('cng') ?? true);
        if ($title !== '') {
            return $noCng ? trim(str_replace(['& CNG', 'CNG &', 'CNG'], '', $title)) : $title;
        }

        return $noCng ? 'Petrol Pump Management System' : 'Petrol Pump & CNG Management System';
    }

    /** Brand tagline under the logo; CNG stripped when not selected. */
    public static function brandTagline(?int $tenantId = null): string
    {
        $branding = static::branding($tenantId);
        $tagline = trim((string) ($branding['brand_tagline'] ?? ''));
        if ($tagline === '') {
            $tagline = 'Petrol Pump & CNG';
        }
        if ($tenantId && ! (Tenant::find($tenantId)?->hasFuelType('cng') ?? true)) {
            $tagline = trim(str_replace(['& CNG', 'CNG &', 'CNG'], '', $tagline));
        }

        return $tagline !== '' ? $tagline : 'Petrol Pump';
    }

    public static function softwareName(?int $tenantId = null): string
    {
        $branding = static::branding($tenantId);
        $name = trim(($branding['brand_name'] ?? 'PSO') . ' ' . ($branding['brand_accent'] ?? ''));

        return $name !== '' ? $name : 'PSO';
    }

    /** Request-host URL for an uploaded branding file (no storage:link needed). */
    public static function imageUrl(?string $path): ?string
    {
        return $path ? url($path) : null;
    }

    /**
     * Browser-tab icon, always shown in a circle: an uploaded favicon
     * (or the logo, when no favicon is set) is served through
     * /favicon-circle, which center-crops it and makes the corners
     * transparent, so a square/box upload never shows as a box.
     * The ?v= hash busts the browser tab-icon cache when it changes.
     */
    public static function faviconUrl(?int $tenantId = null): string
    {
        $branding = static::branding($tenantId);
        $path = ($branding['favicon_path'] ?? null) ?: ($branding['logo_path'] ?? null);

        if (! $path) {
            return url('favicon.svg');
        }

        $query = ['v' => substr(md5($path), 0, 8)];
        if ($tenantId) {
            $query['tenant'] = $tenantId;
        }

        return url('/favicon-circle') . '?' . http_build_query($query);
    }
}
