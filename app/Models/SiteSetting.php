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
     * Software branding with strict tenant isolation:
     * - tenant context (tenantId given): only that tenant's brand keys, so
     *   Super Admin global branding never leaks into a client dashboard.
     * - global context (no tenant): the Super Admin software branding used on
     *   the login page, public home page, Super Admin area and print headers
     *   for the Super Admin. The Super Admin sets each tenant's branding from
     *   the same Settings page via the tenant selector.
     */
    public static function branding(?int $tenantId = null): array
    {
        $map = static::allAsMap($tenantId);

        $keys = ['brand_name', 'brand_accent', 'brand_tagline', 'logo_path', 'favicon_path', 'support_email', 'support_phone'];
        $branding = [];
        foreach ($keys as $key) {
            $branding[$key] = $map[$key] ?? null;
        }

        return $branding;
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

    public static function faviconUrl(?int $tenantId = null): string
    {
        $branding = static::branding($tenantId);

        return static::imageUrl($branding['favicon_path'] ?? null)
            ?? static::imageUrl($branding['logo_path'] ?? null)
            ?? url('favicon.svg');
    }
}
