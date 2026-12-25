<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 3 (3.5): Audit Trail page — Owner/Manager only (audit.view).
 */
class AuditLogController extends Controller
{
    use ResolvesStationScope;

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $logs = AuditLog::with(['user', 'station'])
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($scope) {
                $q->whereIn('station_id', $scope['stationIds'])->orWhereNull('station_id');
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->input('search') . '%';
                $q->where(function ($sq) use ($term) {
                    $sq->where('action', 'like', $term)
                        ->orWhere('model_type', 'like', $term)
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from_date')))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to_date')))
            ->latest('id')
            ->paginate(100)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'stations' => $scope['stations'],
        ]);
    }
}
