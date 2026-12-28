<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\FuelTank;
use App\Models\Product;
use App\Models\TankDipReading;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TankController extends Controller
{
    use ResolvesStationScope;

    public function __construct(
        private readonly StockLedgerService $ledger,
        private readonly AccountingService $accounting,
        private readonly AuditService $audit,
    ) {
    }

    public function index(Request $request, string $simpleMode = 'index', $editRecord = null): View
    {
        $scope = $this->resolveStationScope($request);

        $tanks = FuelTank::with(['station', 'product'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->whereHas('product', fn ($q) => $q->whereIn('category', $request->user()->tenant->allowedProductCategories()))
            ->paginate(100, ['*'], 'tanks_page')->withQueryString();

        $allTanks = FuelTank::with(['station', 'product'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->whereHas('product', fn ($q) => $q->whereIn('category', $request->user()->tenant->allowedProductCategories()))
            ->get();

        $products = Product::with('station')
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->whereIn('category', array_intersect(['petrol', 'diesel', 'hobc', 'cng'], $request->user()->tenant->allowedProductCategories()))
            ->where('is_active', true)
            ->get();

        $dipReadings = TankDipReading::with(['tank.station', 'recorder'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('reading_at')
            ->paginate(100, ['*'], 'dip_page')->withQueryString();

        return view('tanks.index', [
            'simpleMode' => $simpleMode,
            'editRecord' => $editRecord,
            'tanks' => $tanks,
            'allTanks' => $allTanks,
            'stations' => $scope['stations'],
            'products' => $products,
            'dipReadings' => $dipReadings,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->index($request, 'create');
    }

    public function createDip(Request $request): View
    {
        return $this->index($request, 'dip');
    }

    public function edit(Request $request, FuelTank $tank): View
    {
        $this->authorizeTank($request, $tank);

        return $this->index($request, 'edit', $tank);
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
            ->where('is_active', true)
            ->findOrFail($validated['product_id']);

        if ((float) $validated['current_stock'] > (float) $validated['capacity']) {
            return back()->withInput()->withErrors([
                'capacity' => 'Opening stock cannot be more than tank capacity.',
            ]);
        }

        $tank = FuelTank::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'product_id' => $product->id,
            'name' => $validated['name'],
            'capacity' => $validated['capacity'],
            'current_stock' => $validated['current_stock'],
            'minimum_stock_alert' => $validated['minimum_stock_alert'],
        ]);

        // Phase 3: tank opening stock enters the ledger (tank side).
        if ((float) $tank->current_stock > 0) {
            $this->ledger->record($product, $tank, 'opening', 0, 0, (float) $tank->current_stock, 0, null, FuelTank::class, $tank->id, $request->user()->id, "Tank opening stock ({$tank->name})");
        }

        return redirect()->route('tanks.index')->with('status', 'Fuel tank created successfully.');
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

        $tankCheck = FuelTank::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($validated['tank_id']);

        $this->authorizeStationId($request, $tankCheck->station_id);

        if (! $tankCheck->is_active) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Tank Inactive',
                'message' => "{$tankCheck->name} is deactivated, so a dip reading cannot be recorded for it. Reactivate the tank first.",
                'details' => ['Tank' => $tankCheck->name],
            ]);
        }

        DB::transaction(function () use ($validated, $request) {
            $tank = FuelTank::where('tenant_id', $request->user()->tenant_id)
                ->lockForUpdate()
                ->findOrFail($validated['tank_id']);

            $bookStock = (float) $tank->current_stock;
            $measured = (float) $validated['measured_stock'];
            $variance = $measured - $bookStock;

            $dip = TankDipReading::create([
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
                $product = Product::lockForUpdate()->findOrFail($tank->product_id);
                $productBefore = (float) $product->current_stock;

                $tank->update(['current_stock' => $measured]);
                $product->update(['current_stock' => $measured]);

                // Phase 3: dip adjustment in the ledger (product and
                // tank deltas can differ) + stock-variance journal.
                $productDelta = round($measured - $productBefore, 2);
                $tankDelta = round($variance, 2);

                if ($productDelta != 0.0 || $tankDelta != 0.0) {
                    $this->ledger->record(
                        $product, $tank, 'dip_adjustment',
                        max(0, $productDelta), max(0, -$productDelta),
                        max(0, $tankDelta), max(0, -$tankDelta),
                        null, TankDipReading::class, $dip->id, $request->user()->id,
                        "Dip reconcile ({$tank->name})"
                    );

                    $varianceValue = round(abs($productDelta) * $this->ledger->averageCost($product), 2);
                    if ($varianceValue > 0) {
                        // Shortage: Dr Stock Variance / Cr Inventory.
                        // Gain: Dr Inventory / Cr Stock Variance.
                        [$debit, $credit] = $productDelta < 0 ? ['5030', '1200'] : ['1200', '5030'];
                        $this->accounting->postByAccountCodes(
                            $tank->tenant_id, $tank->station_id, now()->toDateString(),
                            "Dip stock variance ({$tank->name} / {$product->name})",
                            $debit, $credit, $varianceValue,
                            TankDipReading::class, $dip->id, $request->user()->id
                        );
                    }
                }
            }
        });

        return redirect()->route('tanks.index')->with('status', 'Physical dip reading recorded.');
    }

    /**
     * Phase 2 (2.2): edit tank details. The product a tank holds and
     * its current stock are not editable here (stock moves through
     * purchases/sales/dip), and capacity can never be set below the
     * stock already inside.
     */
    public function update(Request $request, FuelTank $tank): RedirectResponse
    {
        $this->authorizeTank($request, $tank);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'numeric', 'min:1'],
            'minimum_stock_alert' => ['required', 'numeric', 'min:0'],
        ]);

        if ((float) $validated['capacity'] < (float) $tank->current_stock) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Capacity Below Current Stock',
                'message' => "Capacity cannot be less than the stock already in {$tank->name}. Sell or transfer stock first, then reduce capacity.",
                'details' => [
                    'Tank' => $tank->name,
                    'Current Stock' => number_format((float) $tank->current_stock, 2) . ' L',
                    'Entered Capacity' => number_format((float) $validated['capacity'], 2) . ' L',
                ],
            ]);
        }

        $tank->update($validated);

        return redirect()->route('tanks.index')->with('status', "Tank {$tank->name} updated.");
    }

    /**
     * Phase 2 (2.2): deactivate / reactivate. A deactivated tank hides
     * its nozzles from the meter dropdown and leaves the dip dropdown;
     * dip history and reports stay intact.
     */
    public function toggleStatus(Request $request, FuelTank $tank): RedirectResponse
    {
        $this->authorizeTank($request, $tank);

        $wasActive = (bool) $tank->is_active;
        $tank->update(['is_active' => ! $wasActive]);
        $this->audit->log($request, $tank->is_active ? 'tank.reactivated' : 'tank.deactivated', $tank,
            ['is_active' => $wasActive], ['is_active' => (bool) $tank->is_active, 'tank' => $tank->name]);

        return back()->with('status', $tank->is_active
            ? "Tank {$tank->name} reactivated — its nozzles are back in the meter dropdown."
            : "Tank {$tank->name} deactivated — its nozzles are hidden from the meter dropdown. History is safe.");
    }

    private function authorizeTank(Request $request, FuelTank $tank): void
    {
        if ((int) $tank->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        $this->authorizeStationId($request, $tank->station_id);
    }
}
