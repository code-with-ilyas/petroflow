<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Dispenser;
use App\Models\FuelTank;
use App\Models\Nozzle;
use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Phase 2 (2.1): Dispenser & Nozzle management pages.
 *
 * Dispensers/nozzles existed only from demo seed before this phase.
 * Manage actions are gated by `stock.manage` (Business Owner / Station
 * Manager, same as Products & Tanks); `stock.view` (incl. Cashier) can
 * open the page read-only. Records with meter readings are never hard
 * deleted — deactivate instead so history stays intact.
 */
class DispenserController extends Controller
{
    use ResolvesStationScope;

    public function __construct(private readonly AuditService $audit)
    {
    }

    public function index(Request $request, string $simpleMode = 'index', $editRecord = null): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $dispensers = Dispenser::with(['station'])
            ->withCount('nozzles')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('station_id')
            ->orderBy('code')
            ->paginate(100, ['*'], 'dispensers_page')->withQueryString();

        $allDispensers = Dispenser::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('code')->get();

        $nozzles = Nozzle::with(['dispenser', 'tank', 'product', 'station'])
            ->withCount('readings')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('station_id')
            ->orderBy('dispenser_id')
            ->orderBy('nozzle_number')
            ->paginate(100, ['*'], 'nozzles_page')->withQueryString();

        $products = Product::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('category', $request->user()->tenant->allowedProductCategories())
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $tanks = FuelTank::with(['station', 'product'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('dispensers.index', [
            'simpleMode' => $simpleMode,
            'editRecord' => $editRecord,
            'dispensers' => $dispensers,
            'allDispensers' => $allDispensers,
            'nozzles' => $nozzles,
            'products' => $products,
            'tanks' => $tanks,
            'stations' => $scope['stations'],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->index($request, 'create');
    }

    public function edit(Request $request, Dispenser $dispenser): View
    {
        $this->authorizeDispenser($request, $dispenser);

        return $this->index($request, 'edit-dispenser', $dispenser);
    }

    public function createNozzle(Request $request): View
    {
        return $this->index($request, 'nozzle-create');
    }

    public function editNozzle(Request $request, Nozzle $nozzle): View
    {
        $this->authorizeNozzle($request, $nozzle);

        return $this->index($request, 'edit-nozzle', $nozzle);
    }

    // Dispensers -----------------------------------------------------

    public function storeDispenser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('dispensers', 'code')->where('station_id', $request->input('station_id')),
            ],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        Dispenser::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'name' => $validated['name'],
            'code' => $validated['code'],
            'is_active' => true,
        ]);

        return redirect()->route('dispensers.index')->with('status', 'Dispenser added successfully.');
    }

    public function updateDispenser(Request $request, Dispenser $dispenser): RedirectResponse
    {
        $this->authorizeDispenser($request, $dispenser);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('dispensers', 'code')
                    ->where('station_id', $dispenser->station_id)
                    ->ignore($dispenser->id),
            ],
        ]);

        $dispenser->update($validated);

        return redirect()->route('dispensers.index')->with('status', "Dispenser {$dispenser->name} updated.");
    }

    public function toggleDispenser(Request $request, Dispenser $dispenser): RedirectResponse
    {
        $this->authorizeDispenser($request, $dispenser);

        $wasActive = (bool) $dispenser->is_active;
        $dispenser->update(['is_active' => ! $wasActive]);
        $this->audit->log($request, $dispenser->is_active ? 'dispenser.reactivated' : 'dispenser.deactivated', $dispenser,
            ['is_active' => $wasActive], ['is_active' => (bool) $dispenser->is_active, 'dispenser' => $dispenser->name]);

        return back()->with('status', $dispenser->is_active
            ? "Dispenser {$dispenser->name} reactivated — its nozzles are back in the meter dropdown."
            : "Dispenser {$dispenser->name} deactivated — its nozzles are hidden from the meter dropdown. History is safe.");
    }

    public function destroyDispenser(Request $request, Dispenser $dispenser): RedirectResponse
    {
        $this->authorizeDispenser($request, $dispenser);

        $readingCount = $dispenser->nozzles()->withCount('readings')->get()->sum('readings_count');

        if ($readingCount > 0) {
            return back()->with('limit_modal', [
                'title' => 'Cannot Delete Dispenser',
                'message' => "{$dispenser->name} has {$readingCount} meter reading(s) in history, so it cannot be deleted. Deactivate it instead — history and reports stay intact.",
                'details' => [
                    'Dispenser' => $dispenser->name . ' (' . $dispenser->code . ')',
                    'Meter Readings' => (string) $readingCount,
                ],
            ]);
        }

        $name = $dispenser->name;
        $dispenser->nozzles()->delete();
        $dispenser->delete();

        return back()->with('status', "Dispenser {$name} deleted (it had no meter readings).");
    }

    // Nozzles --------------------------------------------------------

    public function storeNozzle(Request $request): RedirectResponse
    {
        $validated = $this->validateNozzle($request);

        $dispenser = $this->resolveDispenser($request, (int) $validated['dispenser_id']);
        [$product, $tank] = $this->resolveProductAndTank($request, $dispenser, $validated);

        Nozzle::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $dispenser->station_id,
            'dispenser_id' => $dispenser->id,
            'tank_id' => $tank?->id,
            'product_id' => $product->id,
            'name' => $validated['name'],
            'nozzle_number' => $validated['nozzle_number'],
            'current_reading' => $validated['current_reading'] ?? 0,
            'is_active' => true,
        ]);

        return redirect()->route('dispensers.index')->with('status', 'Nozzle added successfully.');
    }

    public function updateNozzle(Request $request, Nozzle $nozzle): RedirectResponse
    {
        $this->authorizeNozzle($request, $nozzle);

        $validated = $this->validateNozzle($request, $nozzle);

        $dispenser = $this->resolveDispenser($request, (int) $validated['dispenser_id']);
        [$product, $tank] = $this->resolveProductAndTank($request, $dispenser, $validated, $nozzle);

        $nozzle->update([
            'station_id' => $dispenser->station_id,
            'dispenser_id' => $dispenser->id,
            'tank_id' => $tank?->id,
            'product_id' => $product->id,
            'name' => $validated['name'],
            'nozzle_number' => $validated['nozzle_number'],
            'current_reading' => $validated['current_reading'] ?? $nozzle->current_reading,
        ]);

        return redirect()->route('dispensers.index')->with('status', "Nozzle {$nozzle->name} updated.");
    }

    public function toggleNozzle(Request $request, Nozzle $nozzle): RedirectResponse
    {
        $this->authorizeNozzle($request, $nozzle);

        $wasActive = (bool) $nozzle->is_active;
        $nozzle->update(['is_active' => ! $wasActive]);
        $this->audit->log($request, $nozzle->is_active ? 'nozzle.reactivated' : 'nozzle.deactivated', $nozzle,
            ['is_active' => $wasActive], ['is_active' => (bool) $nozzle->is_active, 'nozzle' => $nozzle->name]);

        return back()->with('status', $nozzle->is_active
            ? "Nozzle {$nozzle->name} reactivated — it is back in the meter dropdown."
            : "Nozzle {$nozzle->name} deactivated — it is hidden from the meter dropdown. History is safe.");
    }

    public function destroyNozzle(Request $request, Nozzle $nozzle): RedirectResponse
    {
        $this->authorizeNozzle($request, $nozzle);

        $readingCount = $nozzle->readings()->count();

        if ($readingCount > 0) {
            return back()->with('limit_modal', [
                'title' => 'Cannot Delete Nozzle',
                'message' => "{$nozzle->name} has {$readingCount} meter reading(s) in history, so it cannot be deleted. Deactivate it instead — history and reports stay intact.",
                'details' => [
                    'Nozzle' => $nozzle->name . ' (' . $nozzle->nozzle_number . ')',
                    'Meter Readings' => (string) $readingCount,
                ],
            ]);
        }

        $name = $nozzle->name;
        $nozzle->delete();

        return back()->with('status', "Nozzle {$name} deleted (it had no meter readings).");
    }

    // Helpers --------------------------------------------------------

    private function validateNozzle(Request $request, ?Nozzle $nozzle = null): array
    {
        return $request->validate([
            'dispenser_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'tank_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'nozzle_number' => [
                'required', 'string', 'max:30',
                Rule::unique('nozzles', 'nozzle_number')
                    ->where('dispenser_id', $request->input('dispenser_id'))
                    ->ignore($nozzle?->id),
            ],
            'current_reading' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function resolveDispenser(Request $request, int $dispenserId): Dispenser
    {
        $dispenser = Dispenser::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($dispenserId);

        $this->authorizeStationId($request, $dispenser->station_id);

        return $dispenser;
    }

    /**
     * Product (and optional tank) must belong to the same tenant and
     * station as the dispenser, and a linked tank must hold the same
     * product as the nozzle — otherwise meter stock deduction would
     * hit the wrong tank.
     *
     * @return array{0: Product, 1: ?FuelTank}
     */
    private function resolveProductAndTank(Request $request, Dispenser $dispenser, array $validated, ?Nozzle $nozzle = null): array
    {
        $product = Product::where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $dispenser->station_id)
            ->findOrFail($validated['product_id']);

        if (! $product->is_active && (int) $product->id !== (int) ($nozzle?->product_id ?? 0)) {
            abort(422, 'Selected product is deactivated. Reactivate it first or choose an active product.');
        }

        $tank = null;

        if (! empty($validated['tank_id'])) {
            $tank = FuelTank::where('tenant_id', $request->user()->tenant_id)
                ->where('station_id', $dispenser->station_id)
                ->findOrFail($validated['tank_id']);

            if ((int) $tank->product_id !== (int) $product->id) {
                abort(422, "Tank {$tank->name} holds a different product. Choose the tank for {$product->name}.");
            }

            if (! $tank->is_active && (int) $tank->id !== (int) ($nozzle?->tank_id ?? 0)) {
                abort(422, "Tank {$tank->name} is deactivated. Reactivate it first or choose an active tank.");
            }
        }

        return [$product, $tank];
    }

    private function authorizeDispenser(Request $request, Dispenser $dispenser): void
    {
        if ((int) $dispenser->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        $this->authorizeStationId($request, $dispenser->station_id);
    }

    private function authorizeNozzle(Request $request, Nozzle $nozzle): void
    {
        if ((int) $nozzle->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        $this->authorizeStationId($request, $nozzle->station_id);
    }
}
