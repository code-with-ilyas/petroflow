<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Station;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

trait ResolvesStationScope
{
    /**
     * Resolve authorized station IDs and active station for the current user.
     *
     * @return array{stations: Collection, stationIds: array<int>, activeStation: ?Station}
     */
    protected function resolveStationScope(Request $request): array
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $stations = $user->accessibleStations();

        $selectedId = session('selected_station_id');
        $activeStation = null;

        if ($tenant->isSinglePump() || $stations->count() === 1) {
            $activeStation = $stations->first();
            $stationIds = $activeStation ? [$activeStation->id] : [];
        } elseif ($selectedId && $selectedId !== 'all') {
            $activeStation = $stations->firstWhere('id', (int) $selectedId);
            $stationIds = $activeStation ? [$activeStation->id] : $stations->pluck('id')->all();
        } else {
            $stationIds = $stations->pluck('id')->all();
        }

        return [
            'stations' => $stations,
            'stationIds' => $stationIds,
            'activeStation' => $activeStation,
        ];
    }

    /**
     * Authorize that a given station ID belongs to the user's accessible stations.
     */
    protected function authorizeStationId(Request $request, int $stationId): void
    {
        if (! $request->user()->hasStationAccess($stationId)) {
            abort(403, 'Unauthorized station access.');
        }
    }
}
