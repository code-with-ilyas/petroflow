<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    use ResolvesStationScope;

    private function authorizeDriver(Request $request, Driver $driver): void
    {
        if ((int) $driver->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        $this->authorizeStationId($request, $driver->station_id);
    }

    public function index(Request $request, string $simpleMode = 'index'): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $drivers = Driver::with('station')
            ->withCount('trips')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest()
            ->paginate(100);

        return view('drivers.index', [
            'drivers' => $drivers,
            'stations' => $scope['stations'],
            'activeStation' => $scope['activeStation'],
            'simpleMode' => $simpleMode,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->index($request, 'create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'cnic' => ['nullable', 'string', 'max:50'],
            'license_no' => ['nullable', 'string', 'max:50'],
            'vehicle_no' => ['nullable', 'string', 'max:50'],
            'default_route_from' => ['nullable', 'string', 'max:255'],
            'default_route_to' => ['nullable', 'string', 'max:255'],
            'default_allowance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        Driver::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => (int) $validated['station_id'],
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'cnic' => $validated['cnic'] ?? null,
            'license_no' => $validated['license_no'] ?? null,
            'vehicle_no' => ! empty($validated['vehicle_no']) ? strtoupper($validated['vehicle_no']) : null,
            'default_route_from' => $validated['default_route_from'] ?? null,
            'default_route_to' => $validated['default_route_to'] ?? null,
            'default_allowance' => (float) ($validated['default_allowance'] ?? 0),
            'is_active' => true,
        ]);

        return redirect()->route('drivers.index')->with('status', "Driver '{$validated['name']}' saved successfully.");
    }

    public function edit(Request $request, Driver $driver): View
    {
        $this->authorizeDriver($request, $driver);
        $scope = $this->resolveStationScope($request);

        return view('drivers.edit', [
            'driver' => $driver,
            'stations' => $scope['stations'],
        ]);
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $this->authorizeDriver($request, $driver);

        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'cnic' => ['nullable', 'string', 'max:50'],
            'license_no' => ['nullable', 'string', 'max:50'],
            'vehicle_no' => ['nullable', 'string', 'max:50'],
            'default_route_from' => ['nullable', 'string', 'max:255'],
            'default_route_to' => ['nullable', 'string', 'max:255'],
            'default_allowance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        $driver->update([
            'station_id' => (int) $validated['station_id'],
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'cnic' => $validated['cnic'] ?? null,
            'license_no' => $validated['license_no'] ?? null,
            'vehicle_no' => ! empty($validated['vehicle_no']) ? strtoupper($validated['vehicle_no']) : null,
            'default_route_from' => $validated['default_route_from'] ?? null,
            'default_route_to' => $validated['default_route_to'] ?? null,
            'default_allowance' => (float) ($validated['default_allowance'] ?? 0),
        ]);

        return redirect()->route('drivers.index')
            ->with('status', "Driver '{$driver->name}' updated successfully.");
    }

    public function toggleStatus(Request $request, Driver $driver): RedirectResponse
    {
        $this->authorizeDriver($request, $driver);

        $driver->update(['is_active' => ! $driver->is_active]);

        return back()->with('status', "Updated status for driver {$driver->name}.");
    }
}
