<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsOperations;
use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\CngReading;
use App\Models\Dispenser;
use App\Models\FuelTank;
use App\Models\MeterReading;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Sale;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MeterReadingController extends Controller
{
    use GuardsOperations;
    use ResolvesStationScope;

    public function __construct(private readonly AccountingService $accounting)
    {
    }

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $dispensers = Dispenser::with(['station', 'nozzles.product', 'nozzles.tank'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        $nozzles = Nozzle::with(['dispenser', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->get();

        $readings = MeterReading::with(['nozzle.dispenser', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('reading_date')
            ->latest('id')
            ->take(20)
            ->get();

        $cngReadings = CngReading::with(['product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('reading_date')
            ->latest('id')
            ->take(10)
            ->get();

        $cngProducts = Product::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('category', 'cng')
            ->get();

        return view('meters.index', [
            'dispensers' => $dispensers,
            'nozzles' => $nozzles,
            'readings' => $readings,
            'cngReadings' => $cngReadings,
            'cngProducts' => $cngProducts,
            'stations' => $scope['stations'],
        ]);
    }

    public function storeReading(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nozzle_id' => ['required', 'integer'],
            'current_reading' => ['required', 'numeric', 'min:0'],
            'reading_date' => ['required', 'date'],
            'shift_label' => ['required', 'string', 'max:50'],
            'is_rollover' => ['nullable', 'boolean'],
            'rollover_max' => ['nullable', 'numeric', 'min:1'],
            'is_replacement' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $nozzleCheck = Nozzle::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($validated['nozzle_id']);

        $this->authorizeStationId($request, $nozzleCheck->station_id);

        $duplicate = MeterReading::where('nozzle_id', $nozzleCheck->id)
            ->whereDate('reading_date', $validated['reading_date'])
            ->where('shift_label', $validated['shift_label'])
            ->exists();

        if ($duplicate) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Duplicate Meter Reading',
                'message' => 'A meter reading has already been recorded for this nozzle, date, and shift.',
                'details' => [
                    'Nozzle' => $nozzleCheck->name,
                    'Date' => $validated['reading_date'],
                    'Shift' => $validated['shift_label'],
                ],
            ]);
        }

        $previous = (float) $nozzleCheck->current_reading;
        $current = (float) $validated['current_reading'];
        $isRollover = $request->boolean('is_rollover');
        $isReplacement = $request->boolean('is_replacement');

        if (! $isRollover && ! $isReplacement && $current < $previous) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Invalid Meter Reading',
                'message' => 'Current reading cannot be less than the previous reading unless Meter Rollover or Replacement is checked.',
                'details' => [
                    'Nozzle' => $nozzleCheck->name,
                    'Previous Reading' => number_format($previous, 2),
                    'Entered Reading' => number_format($current, 2),
                ],
            ]);
        }

        $blockModal = DB::transaction(function () use ($validated, $request, $isRollover, $isReplacement) {
            $nozzle = Nozzle::where('tenant_id', $request->user()->tenant_id)
                ->lockForUpdate()
                ->findOrFail($validated['nozzle_id']);

            // Phase 1: approved closing locks that date and everything before it.
            if ($modal = $this->closingLockModal($nozzle->tenant_id, $nozzle->station_id, $validated['reading_date'], 'meter reading')) {
                return $modal;
            }

            $previous = (float) $nozzle->current_reading;
            $current = (float) $validated['current_reading'];

            if ($isRollover) {
                $maxDial = (float) ($validated['rollover_max'] ?? 999999);
                $quantitySold = ($maxDial - $previous) + $current;
            } elseif ($isReplacement) {
                $quantitySold = $current;
            } else {
                $quantitySold = $current - $previous;
            }

            $product = Product::lockForUpdate()->findOrFail($nozzle->product_id);

            $tank = $nozzle->tank_id ? FuelTank::lockForUpdate()->find($nozzle->tank_id) : null;

            // Phase 1: stock can never go negative (product or tank).
            if ($modal = $this->insufficientStockModal($product, $quantitySold, $tank ? (float) $tank->current_stock : null, $tank?->name)) {
                return $modal;
            }

            $rate = (float) $product->selling_price;
            $totalAmount = round($quantitySold * $rate, 2);

            MeterReading::create([
                'tenant_id' => $nozzle->tenant_id,
                'station_id' => $nozzle->station_id,
                'nozzle_id' => $nozzle->id,
                'product_id' => $product->id,
                'previous_reading' => $previous,
                'current_reading' => $current,
                'quantity_sold' => $quantitySold,
                'rate' => $rate,
                'total_amount' => $totalAmount,
                'reading_date' => $validated['reading_date'],
                'shift_label' => $validated['shift_label'],
                'is_rollover' => $isRollover,
                'is_replacement' => $isReplacement,
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            $nozzle->update(['current_reading' => $current]);

            if ($tank) {
                $tank->decrement('current_stock', $quantitySold);
            }
            $product->decrement('current_stock', $quantitySold);

            if ($quantitySold > 0) {
                $sale = Sale::create([
                    'tenant_id' => $nozzle->tenant_id,
                    'station_id' => $nozzle->station_id,
                    'invoice_no' => 'MTR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'sale_type' => 'meter',
                    'product_id' => $product->id,
                    'quantity' => $quantitySold,
                    'unit_price' => $rate,
                    'total_amount' => $totalAmount,
                    'payment_method' => 'cash',
                    'status' => 'completed',
                    'sold_at' => now(),
                    'created_by' => $request->user()->id,
                ]);

                $this->accounting->postByAccountCodes(
                    $nozzle->tenant_id,
                    $nozzle->station_id,
                    $validated['reading_date'],
                    "Meter Sale {$sale->invoice_no} ({$product->name})",
                    '1010',
                    '4010',
                    $totalAmount,
                    Sale::class,
                    $sale->id,
                    $request->user()->id
                );
            }
            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return back()->with('status', 'Meter reading recorded and tank stock updated.');
    }

    public function storeCngReading(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'compressor_name' => ['required', 'string', 'max:100'],
            'previous_meter' => ['required', 'numeric', 'min:0'],
            'current_meter' => ['required', 'numeric', 'gte:previous_meter'],
            'pressure_bar' => ['nullable', 'numeric', 'min:0'],
            'reading_date' => ['required', 'date'],
        ]);

        $blockModal = DB::transaction(function () use ($validated, $request) {
            $product = Product::where('tenant_id', $request->user()->tenant_id)
                ->where('category', 'cng')
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);

            $this->authorizeStationId($request, $product->station_id);

            // Phase 1: approved closing locks that date and everything before it.
            if ($modal = $this->closingLockModal($product->tenant_id, $product->station_id, $validated['reading_date'], 'CNG reading')) {
                return $modal;
            }

            $kgSold = (float) $validated['current_meter'] - (float) $validated['previous_meter'];

            // Phase 1: stock can never go negative.
            if ($modal = $this->insufficientStockModal($product, $kgSold)) {
                return $modal;
            }
            $rate = (float) $product->selling_price;
            $totalAmount = round($kgSold * $rate, 2);

            CngReading::create([
                'tenant_id' => $product->tenant_id,
                'station_id' => $product->station_id,
                'product_id' => $product->id,
                'compressor_name' => $validated['compressor_name'],
                'previous_meter' => $validated['previous_meter'],
                'current_meter' => $validated['current_meter'],
                'kg_sold' => $kgSold,
                'rate' => $rate,
                'total_amount' => $totalAmount,
                'pressure_bar' => $validated['pressure_bar'] ?? null,
                'reading_date' => $validated['reading_date'],
                'recorded_by' => $request->user()->id,
            ]);

            $product->decrement('current_stock', $kgSold);

            if ($kgSold > 0) {
                $sale = Sale::create([
                    'tenant_id' => $product->tenant_id,
                    'station_id' => $product->station_id,
                    'invoice_no' => 'CNG-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'sale_type' => 'meter',
                    'product_id' => $product->id,
                    'quantity' => $kgSold,
                    'unit_price' => $rate,
                    'total_amount' => $totalAmount,
                    'payment_method' => 'cash',
                    'status' => 'completed',
                    'sold_at' => now(),
                    'created_by' => $request->user()->id,
                ]);

                $this->accounting->postByAccountCodes(
                    $product->tenant_id,
                    $product->station_id,
                    $validated['reading_date'],
                    "CNG Sale {$sale->invoice_no} ({$product->name})",
                    '1010',
                    '4010',
                    $totalAmount,
                    Sale::class,
                    $sale->id,
                    $request->user()->id
                );
            }
            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return back()->with('status', 'CNG meter & compressor reading recorded.');
    }
}
