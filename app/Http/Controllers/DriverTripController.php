<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverTrip;
use App\Models\FuelTank;
use App\Models\Product;
use App\Models\Sale;
use App\Services\AccountingService;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DriverTripController extends Controller
{
    use ResolvesStationScope;

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly StockLedgerService $ledger,
    )
    {
    }

    public function index(Request $request, string $simpleMode = 'index'): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $products = Product::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('category', $request->user()->tenant->allowedProductCategories())
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $customers = Customer::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('name')
            ->get();

        $drivers = Driver::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $trips = DriverTrip::with(['station', 'driver', 'customer', 'product', 'sale'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('trip_date')
            ->latest('id')
            ->paginate(100);

        $allTripsQuery = DriverTrip::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds']);

        return view('trips.index', [
            'trips' => $trips,
            'stations' => $scope['stations'],
            'activeStation' => $scope['activeStation'],
            'products' => $products,
            'customers' => $customers,
            'drivers' => $drivers,
            'totalTripsCount' => (clone $allTripsQuery)->count(),
            'ongoingTripsCount' => (clone $allTripsQuery)->where('status', 'ongoing')->count(),
            'totalLitresIssued' => (float) (clone $allTripsQuery)->sum('litres_issued'),
            'totalTripSales' => (float) (clone $allTripsQuery)->sum('fuel_amount'),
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
            'driver_id' => ['nullable', 'integer'],
            'driver_name' => ['nullable', 'required_without:driver_id', 'string', 'max:255'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'vehicle_no' => ['nullable', 'required_without:driver_id', 'string', 'max:50'],
            'route_from' => ['nullable', 'required_without:driver_id', 'string', 'max:255'],
            'route_to' => ['nullable', 'required_without:driver_id', 'string', 'max:255'],
            'trip_date' => ['required', 'date'],
            'customer_id' => ['nullable', 'integer'],
            'product_id' => ['nullable', 'integer'],
            'litres_issued' => ['nullable', 'numeric', 'min:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'trip_allowance' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer,credit'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $stationId = (int) $validated['station_id'];
        $this->authorizeStationId($request, $stationId);
        $tenantId = $request->user()->tenant_id;

        $savedDriver = null;
        if (! empty($validated['driver_id'])) {
            $savedDriver = Driver::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)
                ->findOrFail((int) $validated['driver_id']);
            $validated['driver_name'] = ! empty($validated['driver_name']) ? $validated['driver_name'] : $savedDriver->name;
            $validated['driver_phone'] = ! empty($validated['driver_phone']) ? $validated['driver_phone'] : $savedDriver->phone;
            $validated['vehicle_no'] = ! empty($validated['vehicle_no']) ? $validated['vehicle_no'] : ($savedDriver->vehicle_no ?: 'N/A');
            $validated['route_from'] = ! empty($validated['route_from']) ? $validated['route_from'] : ($savedDriver->default_route_from ?: 'Main Pump');
            $validated['route_to'] = ! empty($validated['route_to']) ? $validated['route_to'] : ($savedDriver->default_route_to ?: 'Destination');
            if (! isset($validated['trip_allowance']) || (float) $validated['trip_allowance'] === 0.0) {
                $validated['trip_allowance'] = (float) $savedDriver->default_allowance;
            }
        }

        $litres = (float) ($validated['litres_issued'] ?? 0);
        $product = null;
        $unitPrice = (float) ($validated['unit_price'] ?? 0);

        if ($litres > 0) {
            if (empty($validated['product_id'])) {
                return back()->withInput()->withErrors(['product_id' => 'Please select a fuel product when issuing litres for a trip.']);
            }
            $product = Product::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)
                ->findOrFail((int) $validated['product_id']);
            if ($unitPrice <= 0) {
                $unitPrice = (float) $product->selling_price;
            }
        }

        $fuelAmount = round($litres * $unitPrice, 2);

        if ($litres > 0 && $validated['payment_method'] === 'credit') {
            if (empty($validated['customer_id'])) {
                return back()->withInput()->withErrors(['customer_id' => 'Please select a Customer for Credit (Udhar) trip fuel.']);
            }
            $customerCheck = Customer::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)
                ->findOrFail((int) $validated['customer_id']);

            $newBalance = (float) $customerCheck->balance + $fuelAmount;
            if ((float) $customerCheck->credit_limit > 0 && $newBalance > (float) $customerCheck->credit_limit) {
                $excess = $newBalance - (float) $customerCheck->credit_limit;

                return back()->withInput()->with('limit_modal', [
                    'title' => 'Credit Limit Exceeded',
                    'message' => "Cannot issue credit fuel for this trip because {$customerCheck->name} has reached their credit limit.",
                    'details' => [
                        'Customer' => $customerCheck->name,
                        'Driver / Vehicle' => "{$validated['driver_name']} ({$validated['vehicle_no']})",
                        'Current Udhar' => 'Rs. ' . number_format((float) $customerCheck->balance, 2),
                        'Credit Limit' => 'Rs. ' . number_format((float) $customerCheck->credit_limit, 2),
                        'Trip Fuel Amount' => 'Rs. ' . number_format($fuelAmount, 2),
                        'Exceeded By' => 'Rs. ' . number_format($excess, 2),
                    ],
                    'action_label' => 'Update Limit / Receive Payment',
                    'action_url' => route('customers.index'),
                ]);
            }
        }

        $trip = DB::transaction(function () use ($validated, $request, $tenantId, $stationId, $savedDriver, $product, $litres, $unitPrice, $fuelAmount) {
            $sale = null;
            $customer = null;

            if (! empty($validated['customer_id'])) {
                $customer = Customer::where('tenant_id', $tenantId)
                    ->where('station_id', $stationId)
                    ->lockForUpdate()
                    ->findOrFail((int) $validated['customer_id']);
            }

            if ($litres > 0 && $product) {
                $lockedProduct = Product::where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->findOrFail($product->id);

                if ($validated['payment_method'] === 'credit' && $customer) {
                    $customer->increment('balance', $fuelAmount);
                }

                $sale = Sale::create([
                    'tenant_id' => $tenantId,
                    'station_id' => $stationId,
                    'invoice_no' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'sale_type' => 'manual',
                    'product_id' => $lockedProduct->id,
                    'customer_id' => $customer?->id,
                    'quantity' => $litres,
                    'unit_price' => $unitPrice,
                    'total_amount' => $fuelAmount,
                    'payment_method' => $validated['payment_method'],
                    'customer_name' => $customer?->name ?? "{$validated['driver_name']} ({$validated['vehicle_no']})",
                    'status' => 'completed',
                    'sold_at' => now(),
                    'created_by' => $request->user()->id,
                ]);

                $lockedProduct->decrement('current_stock', $litres);

                $tank = FuelTank::where('product_id', $lockedProduct->id)->lockForUpdate()->first();
                if ($tank) {
                    $tank->decrement('current_stock', $litres);
                }

                $debitCode = match ($validated['payment_method']) {
                    'card', 'bank_transfer' => '1020',
                    'credit' => '1100',
                    default => '1010',
                };

                $this->accounting->postByAccountCodes(
                    $tenantId,
                    $stationId,
                    $validated['trip_date'],
                    "Driver Trip Fuel Sale {$sale->invoice_no} ({$validated['driver_name']} - {$validated['vehicle_no']})",
                    $debitCode,
                    '4010',
                    $fuelAmount,
                    Sale::class,
                    $sale->id,
                    $request->user()->id
                );

                // Phase 3: stock ledger + COGS journal.
                $this->ledger->recordInOut($lockedProduct, $tank, 'trip_sale', $litres, false, null, Sale::class, $sale->id, $request->user()->id, "Driver trip fuel {$sale->invoice_no}");
                $this->ledger->postCogs($lockedProduct, $litres, $validated['trip_date'], "COGS {$sale->invoice_no} ({$lockedProduct->name})", Sale::class, $sale->id, $request->user()->id);
            }

            return DriverTrip::create([
                'tenant_id' => $tenantId,
                'station_id' => $stationId,
                'driver_id' => $savedDriver?->id,
                'customer_id' => $customer?->id,
                'product_id' => $product?->id,
                'sale_id' => $sale?->id,
                'trip_no' => 'TRP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'driver_name' => $validated['driver_name'],
                'driver_phone' => $validated['driver_phone'] ?? null,
                'vehicle_no' => strtoupper($validated['vehicle_no']),
                'route_from' => $validated['route_from'],
                'route_to' => $validated['route_to'],
                'trip_date' => $validated['trip_date'],
                'litres_issued' => $litres,
                'unit_price' => $unitPrice,
                'fuel_amount' => $fuelAmount,
                'trip_allowance' => (float) ($validated['trip_allowance'] ?? 0),
                'payment_method' => $validated['payment_method'],
                'status' => 'ongoing',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);
        });

        $msg = $trip->sale_id
            ? "Trip {$trip->trip_no} created and fuel sale {$trip->sale->invoice_no} recorded automatically."
            : "Trip {$trip->trip_no} created.";

        return redirect()->route('trips.index')->with('status', $msg);
    }

    public function updateStatus(Request $request, DriverTrip $trip): RedirectResponse
    {
        if ((int) $trip->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $trip->station_id);

        $validated = $request->validate([
            'status' => ['required', 'in:ongoing,completed,cancelled'],
        ]);

        $trip->update(['status' => $validated['status']]);

        return back()->with('status', "Trip {$trip->trip_no} marked as " . ucfirst($validated['status']) . '.');
    }

    public function printSlip(Request $request, DriverTrip $trip): View
    {
        if ((int) $trip->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $trip->station_id);

        $trip->load(['station', 'customer', 'product', 'sale']);

        return view('trips.print', compact('trip'));
    }
}
