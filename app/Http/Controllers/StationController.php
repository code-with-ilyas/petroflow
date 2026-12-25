<?php

namespace App\Http\Controllers;

use App\Models\Station;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tenant = $user->tenant;

        if ($tenant->isSinglePump()) {
            abort(403, 'Multi-station management is disabled for Single Pump accounts.');
        }

        $stations = $tenant->stations()->latest()->paginate(100)->withQueryString();

        return view('stations.index', compact('tenant', 'stations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $tenant = $user->tenant;

        if ($tenant->isSinglePump() || ! $tenant->canAddStation()) {
            abort(403, 'Station limit reached. Contact Super Admin to increase your station limit.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'has_petrol' => ['nullable', 'boolean'],
            'has_diesel' => ['nullable', 'boolean'],
            'has_cng' => ['nullable', 'boolean'],
            'has_lubricants' => ['nullable', 'boolean'],
            'has_hobc' => ['nullable', 'boolean'],
        ]);

        $station = Station::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'city' => $validated['city'] ?? null,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
            'has_petrol' => $request->boolean('has_petrol', true),
            'has_diesel' => $request->boolean('has_diesel', true),
            'has_cng' => $request->boolean('has_cng', false),
            'has_lubricants' => $request->boolean('has_lubricants', false),
                'has_hobc' => $request->boolean('has_hobc', false),
        ]);

        $user->stations()->syncWithoutDetaching([$station->id => ['is_primary' => false]]);

        return back()->with('status', "Station '{$station->name}' added successfully.");
    }

    public function toggleStatus(Request $request, Station $station): RedirectResponse
    {
        $user = $request->user();
        $tenant = $user->tenant;

        if ($tenant->isSinglePump() || (int) $station->tenant_id !== (int) $tenant->id) {
            abort(403, 'Unauthorized station action.');
        }

        $station->is_active = ! $station->is_active;
        $station->save();

        return back()->with('status', "Station '{$station->name}' status updated.");
    }

    public function switchStation(Request $request): RedirectResponse
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $target = $request->input('station_id');

        if ($target === 'all') {
            if (! $tenant->isMultiPump() || ! $user->isBusinessOwner()) {
                abort(403, 'Consolidated view is only available for Multi-Pump Owners.');
            }
            session(['selected_station_id' => 'all']);
            return back()->with('status', 'Switched to All Branches (Consolidated View).');
        }

        $stationId = (int) $target;
        if (! $user->hasStationAccess($stationId)) {
            abort(403, 'Unauthorized station access.');
        }

        session(['selected_station_id' => $stationId]);
        $user->update(['current_station_id' => $stationId]);

        return back()->with('status', 'Active station switched.');
    }
}
