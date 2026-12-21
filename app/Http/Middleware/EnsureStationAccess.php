<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStationAccess
{
    /**
     * Enforce backend station-level authorization and Single Pump restrictions.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $requestedStationId = $request->route('station')
            ?? $request->input('station_id')
            ?? $user->current_station_id;

        if ($requestedStationId === 'all') {
            if ($user->isBusinessOwner() && $user->tenant?->isMultiPump()) {
                return $next($request);
            }

            abort(403, 'Unauthorized station access.');
        }

        if ($requestedStationId) {
            $stationId = is_object($requestedStationId) ? $requestedStationId->id : (int) $requestedStationId;

            if (! $user->hasStationAccess($stationId)) {
                abort(403, 'Unauthorized station access.');
            }
        }

        return $next($request);
    }
}
