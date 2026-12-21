<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\FuelTank;
use App\Models\Product;
use App\Models\TankDipReading;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TankController extends Controller
{
    use ResolvesStationScope;

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);

        $tanks = FuelTank::with(['station', 'product'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        $products = Product::where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->whereIn('category', ['petrol', 'diesel', 'cng'])
            ->get();

        $dipReadings = TankDipReading::with(['tank.station', 'recorder'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('reading_at')
            ->take(15)
            ->get();

        return view('tanks.index', [
            'tanks' => $tanks,
            'stations' => $scope['stations'],
            'products' => $products,
            'dipReadings' => $dipReadings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'numeric', 'min:1'],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'minimum_stock_alert' => ['required', 'numeric', 'min:0'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        $product = Product::where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $validated['station_id'])
            ->findOrFail($validated['product_id']);

        FuelTank::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'product_id' => $product->id,
            'name' => $validated['name'],
            'capacity' => $validated['capacity'],
            'current_stock' => $validated['current_stock'],
            'minimum_stock_alert' => $validated['minimum_stock_alert'],
        ]);

        return back()->with('status', 'Fuel tank created successfully.');
    }

    public function recordDip(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tank_id' => ['required', 'integer'],
            'dip_mm' => ['nullable', 'numeric', 'min:0'],
            'measured_stock' => ['required', 'numeric', 'min:0'],
            'reconcile_stock' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $tank = FuelTank::where('tenant_id', $request->user()->tenant_id)
                ->lockForUpdate()
                ->findOrFail($validated['tank_id']);

            $this->authorizeStationId($request, $tank->station_id);

            $bookStock = (float) $tank->current_stock;
            $measured = (float) $validated['measured_stock'];
            $variance = $measured - $bookStock;

            TankDipReading::create([
                'tenant_id' => $tank->tenant_id,
                'station_id' => $tank->station_id,
                'tank_id' => $tank->id,
                'dip_mm' => $validated['dip_mm'] ?? null,
                'book_stock' => $bookStock,
                'measured_stock' => $measured,
                'variance' => $variance,
                'recorded_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
                'reading_at' => now(),
            ]);

            if ($request->boolean('reconcile_stock')) {
                $tank->update(['current_stock' => $measured]);
                $tank->product()->update(['current_stock' => $measured]);
            }
        });

        return back()->with('status', 'Physical dip reading recorded.');
    }
}
