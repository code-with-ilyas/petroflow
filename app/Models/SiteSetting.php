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
}
