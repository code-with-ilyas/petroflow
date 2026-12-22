<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Phase 3 (3.5): audit trail writer for key actions.
 */
class AuditService
{
    public function log(
        Request $request,
        string $action,
        ?Model $model = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $stationId = null
    ): AuditLog {
        $user = $request->user();

        return AuditLog::create([
            'tenant_id' => $model?->tenant_id ?? $user?->tenant_id,
            'station_id' => $stationId ?? ($model?->station_id ?? null),
            'user_id' => $user?->id,
            'action' => $action,
            'model_type' => $model ? $model::class : null,
            'model_id' => $model?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
