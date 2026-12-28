<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsOperations;
use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\CashBookEntry;
use App\Models\CashBookEntryName;
use App\Models\CngReading;
use App\Models\Customer;
use App\Models\DailySalePayment;
use App\Models\Dispenser;
use App\Models\FuelTank;
use App\Models\MeterReading;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Sale;
use App\Services\AccountingService;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MeterReadingController extends Controller
{
    use GuardsOperations;
    use ResolvesStationScope;

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly StockLedgerService $ledger,
    )
    {
    }

    public function index(Request $request, string $simpleMode = 'index', $editRecord = null): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $dispensers = Dispenser::with(['station', 'nozzles.product', 'nozzles.tank'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        // Phase 2: deactivated nozzle / dispenser / product / tank
        // hides the nozzle from the meter dropdown (history intact).
        $nozzles = Nozzle::with(['dispenser', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->whereHas('dispenser', fn ($q) => $q->where('is_active', true))
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->where(fn ($q) => $q->whereNull('tank_id')
                ->orWhereHas('tank', fn ($t) => $t->where('is_active', true)))
            ->get();

        $readings = MeterReading::with(['nozzle.dispenser', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('reading_date')
            ->latest('id')
            ->paginate(100, ['*'], 'readings_page')->withQueryString();

        $cngReadings = CngReading::with(['product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('reading_date')
            ->latest('id')
            ->paginate(100, ['*'], 'cng_page')->withQueryString();

        $cngProducts = Product::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('category', 'cng')
            ->where('is_active', true)
            ->get();

        // Phase 2 (2.3) CNG chain: last reading per product + compressor
        // so the form can prefill the previous meter (= last current).
        $lastCngReadings = CngReading::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('reading_date')
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($r) => $r->product_id . '|' . $r->compressor_name)
            ->map(fn ($group) => $group->last())
            ->map(fn ($r) => [
                'product_id' => $r->product_id,
                'compressor_name' => $r->compressor_name,
                'current_meter' => (float) $r->current_meter,
                'reading_date' => $r->reading_date->toDateString(),
            ])
            ->values();

        $cngCompressors = $lastCngReadings->pluck('compressor_name')->unique()->values();

        return view('meters.index', [
            'simpleMode' => $simpleMode,
            'editRecord' => $editRecord,
            'dispensers' => $dispensers,
            'nozzles' => $nozzles,
            'readings' => $readings,
            'cngReadings' => $cngReadings,
            'cngProducts' => $cngProducts,
            'lastCngReadings' => $lastCngReadings,
            'cngCompressors' => $cngCompressors,
            'stations' => $scope['stations'],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->index($request, 'reading');
    }

    public function createCng(Request $request): View
    {
        return $this->index($request, 'cng');
    }

    /** Phase 1 (Daily Sale Flow): saaray active nozzle ek hi sheet par. */
    public function nozzleEntry(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $station = $scope['activeStation'] ?? $scope['stations']->first();
        abort_unless($station, 403, 'No station assigned.');

        $nozzles = Nozzle::with(['dispenser', 'product', 'tank', 'station'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $station->id)
            ->where('is_active', true)
            ->whereHas('dispenser', fn ($q) => $q->where('is_active', true))
            ->whereHas('product', fn ($q) => $q->where('is_active', true)
                ->whereIn('category', ['petrol', 'diesel', 'hobc']))
            ->where(fn ($q) => $q->whereNull('tank_id')
                ->orWhereHas('tank', fn ($t) => $t->where('is_active', true)))
            ->orderBy('nozzle_number')
            ->get()
            ->filter(fn ($n) => $request->user()->tenant->hasFuelType($n->product->category))
            ->values();

        $totalNozzles = Nozzle::where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $station->id)->count();

        return view('meters.nozzle-entry', [
            'station' => $station,
            'stations' => $scope['stations'],
            'nozzles' => $nozzles,
            'totalNozzles' => $totalNozzles,
            'allNozzles' => Nozzle::with(['product','dispenser'])->where('tenant_id', $request->user()->tenant_id)->where('station_id', $station->id)->orderBy('nozzle_number')->get(),
            'mode' => $station->nozzle_entry_mode ?: 'one_shift',
            'closingLock' => (bool) ($station->closing_lock_enabled ?? false),
            'fuelProducts' => Product::where('tenant_id', $request->user()->tenant_id)
                ->where('station_id', $station->id)->where('is_active', true)
                ->whereIn('category', ['petrol', 'diesel', 'hobc'])->orderBy('name')->get()
                ->filter(fn ($p) => $request->user()->tenant->hasFuelType($p->category))->values(),
            // Ek hi page: nozzle ke neeche Lub + Payment + Kharchay.
            'lubProducts' => $request->user()->tenant->hasFuelType('lubricants')
                ? Product::where('tenant_id', $request->user()->tenant_id)->where('station_id', $station->id)
                    ->whereIn('category', ['lubricant', 'engine_oil'])->where('is_active', true)->orderBy('name')->get()
                : collect(),
            'customers' => Customer::where('tenant_id', $request->user()->tenant_id)
                ->where('station_id', $station->id)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /** Entry setting: One Shift ya Shift Wise — clear option. */
    public function updateNozzleMode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'nozzle_entry_mode' => ['required', 'in:one_shift,shift_wise'],
            'closing_lock_enabled' => ['nullable', 'boolean'],
        ]);
        $this->authorizeStationId($request, (int) $validated['station_id']);

        \App\Models\Station::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($validated['station_id'])
            ->update([
                'nozzle_entry_mode' => $validated['nozzle_entry_mode'],
                'closing_lock_enabled' => $request->boolean('closing_lock_enabled'),
            ]);

        return back()->with('status', $validated['nozzle_entry_mode'] === 'shift_wise'
            ? 'Entry setting: Shift Wise (Morning / Evening / Night).'
            : 'Entry setting: One Shift (roz ek entry).');
    }

    /** 12 nozzle ready setup — naye slots Deactive, admin Active kare. Unlimited add alag se ho sakta hai. */
    public function setupNozzles(Request $request): RedirectResponse
    {
        $validated = $request->validate(['station_id' => ['required', 'integer']]);
        $this->authorizeStationId($request, (int) $validated['station_id']);
        $tenantId = $request->user()->tenant_id;
        $stationId = (int) $validated['station_id'];

        $products = Product::where('tenant_id', $tenantId)->where('station_id', $stationId)
            ->where('is_active', true)->whereIn('category', ['petrol', 'diesel', 'hobc'])
            ->get()->filter(fn ($p) => $request->user()->tenant->hasFuelType($p->category))->values();

        if ($products->isEmpty()) {
            return back()->with('limit_modal', [
                'title' => 'Product Pehle Banayen',
                'message' => '12 nozzle setup se pehle Petrol / Diesel / HOBC product add karen, taake har nozzle apne product se link ho.',
                'details' => [],
            ]);
        }

        $created = DB::transaction(function () use ($tenantId, $stationId, $products) {
            $dispenser = Dispenser::firstOrCreate(
                ['tenant_id' => $tenantId, 'station_id' => $stationId, 'name' => 'Dispenser 1'],
                ['code' => 'DISP-1', 'is_active' => true]
            );
            $existing = Nozzle::where('tenant_id', $tenantId)->where('station_id', $stationId)->count();
            $nextNumber = (int) Nozzle::where('tenant_id', $tenantId)->where('station_id', $stationId)->max('nozzle_number');
            $made = 0;
            for ($i = $existing; $i < 12; $i++) {
                $nextNumber++;
                $product = $products[$i % $products->count()];
                $tank = FuelTank::where('tenant_id', $tenantId)->where('station_id', $stationId)
                    ->where('product_id', $product->id)->where('is_active', true)->first();
                Nozzle::create([
                    'tenant_id' => $tenantId, 'station_id' => $stationId,
                    'dispenser_id' => $dispenser->id, 'tank_id' => $tank?->id,
                    'product_id' => $product->id,
                    'name' => ucfirst($product->category === 'hobc' ? 'HOBC' : $product->category) . ' Nozzle ' . $nextNumber,
                    'nozzle_number' => $nextNumber, 'current_reading' => 0, 'is_active' => false,
                ]);
                $made++;
            }
            return $made;
        });

        return back()->with('status', $created > 0
            ? "{$created} nozzle ready kar diye hain (Deactive). Dispensers & Nozzles se jo use karna hai usay Active karen."
            : '12 ya zyada nozzle pehle se mojood hain. Unlimited aur add kar sakte hain.');
    }

    /** Unlimited nozzle add — koi limit nahi, jitne chahiye add karen. */
    public function addNozzle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
        ]);
        $this->authorizeStationId($request, (int) $validated['station_id']);
        $tenantId = $request->user()->tenant_id;
        $stationId = (int) $validated['station_id'];
        $product = Product::where('tenant_id', $tenantId)->where('station_id', $stationId)
            ->where('is_active', true)->whereIn('category', ['petrol', 'diesel', 'hobc'])
            ->findOrFail($validated['product_id']);
        abort_unless($request->user()->tenant->hasFuelType($product->category), 403);

        $nozzle = DB::transaction(function () use ($tenantId, $stationId, $product) {
            $dispenser = Dispenser::firstOrCreate(
                ['tenant_id' => $tenantId, 'station_id' => $stationId, 'name' => 'Dispenser 1'],
                ['code' => 'DISP-1', 'is_active' => true]
            );
            $tank = FuelTank::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where('product_id', $product->id)->where('is_active', true)->first();
            $next = (int) Nozzle::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->max('nozzle_number') + 1;
            while (Nozzle::where('dispenser_id', $dispenser->id)->where('nozzle_number', $next)->exists()) {
                $next++;
            }
            return Nozzle::create([
                'tenant_id' => $tenantId, 'station_id' => $stationId,
                'dispenser_id' => $dispenser->id, 'tank_id' => $tank?->id,
                'product_id' => $product->id,
                'name' => ($product->category === 'hobc' ? 'HOBC' : ucfirst($product->category)) . ' Nozzle ' . $next,
                'nozzle_number' => $next, 'current_reading' => 0, 'is_active' => true,
            ]);
        });

        return back()->with('status', "{$nozzle->name} add ho gaya (Active). Nozzle ki koi limit nahi hai.");
    }

    /** HOBC alag nozzle: HOBC type on + product (na ho to) + active nozzle ek click mein. */
    public function addHobcNozzle(Request $request): RedirectResponse
    {
        $validated = $request->validate(['station_id' => ['required', 'integer']]);
        $this->authorizeStationId($request, (int) $validated['station_id']);
        $tenantId = $request->user()->tenant_id;
        $stationId = (int) $validated['station_id'];

        $nozzle = DB::transaction(function () use ($tenantId, $stationId) {
            \App\Models\Station::where('tenant_id', $tenantId)->findOrFail($stationId)
                ->update(['has_hobc' => true]);
            $product = Product::firstOrCreate(
                ['tenant_id' => $tenantId, 'station_id' => $stationId, 'category' => 'hobc'],
                ['name' => 'HOBC', 'unit' => 'litre', 'purchase_price' => 0, 'selling_price' => 0, 'current_stock' => 0, 'is_active' => true]
            );
            if (! $product->is_active) {
                $product->update(['is_active' => true]);
            }
            $dispenser = Dispenser::firstOrCreate(
                ['tenant_id' => $tenantId, 'station_id' => $stationId, 'name' => 'Dispenser 1'],
                ['code' => 'DISP-1', 'is_active' => true]
            );
            $tank = FuelTank::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where('product_id', $product->id)->where('is_active', true)->first();
            $next = (int) Nozzle::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where('product_id', $product->id)->count() + 1;
            $number = (int) Nozzle::where('tenant_id', $tenantId)->where('station_id', $stationId)->max('nozzle_number') + 1;
            while (Nozzle::where('dispenser_id', $dispenser->id)->where('nozzle_number', $number)->exists()) {
                $number++;
            }
            return Nozzle::create([
                'tenant_id' => $tenantId, 'station_id' => $stationId,
                'dispenser_id' => $dispenser->id, 'tank_id' => $tank?->id,
                'product_id' => $product->id, 'name' => 'HOBC ('.$next.')',
                'nozzle_number' => $number, 'current_reading' => 0, 'is_active' => true,
            ]);
        });

        return back()->with('status', "{$nozzle->name} add ho gaya (Active) — HOBC rate Products mein set kar len, phir Daily Entry mein HOBC nozzle nazar ayega.");
    }

    /** Poori sheet ek sath save — ya sab, ya kuch nahi (double entry nahi). */
    public function storeNozzleEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'reading_date' => ['required', 'date'],
            'shift_label' => ['nullable', 'in:Morning,Evening,Night'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.nozzle_id' => ['required', 'integer'],
            'entries.*.closing_reading' => ['nullable', 'numeric', 'min:0'],
            'entries.*.test_quantity' => ['nullable', 'numeric', 'min:0'],
            // Ek hi Save: payment split + lub + kharchay (alag Cash Sale / Cash Book entries khatam).
            'lub' => ['nullable', 'array'],
            'lub.*.product_id' => ['required', 'integer'],
            'lub.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'cash_amount' => ['nullable', 'numeric', 'min:0'],
            'pso_card_amount' => ['nullable', 'numeric', 'min:0'],
            'bank_amount' => ['nullable', 'numeric', 'min:0'],
            'udhar_amount' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'integer'],
            'expenses' => ['nullable', 'array'],
            'expenses.*.party_name' => ['nullable', 'string', 'max:255'],
            'expenses.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);
        $this->authorizeStationId($request, (int) $validated['station_id']);
        $tenantId = $request->user()->tenant_id;

        $station = \App\Models\Station::where('tenant_id', $tenantId)->findOrFail($validated['station_id']);
        $shift = ($station->nozzle_entry_mode ?: 'one_shift') === 'shift_wise'
            ? ($validated['shift_label'] ?? 'Morning') : 'Daily';

        $entries = collect($validated['entries'])
            ->filter(fn ($e) => isset($e['closing_reading']) && $e['closing_reading'] !== '' && $e['closing_reading'] !== null)
            ->values();
        if ($entries->isEmpty()) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Closing Reading Likhen',
                'message' => 'Kam az kam ek nozzle ki Closing reading likhen.',
                'details' => [],
            ]);
        }

        $closingLock = (bool) ($station->closing_lock_enabled ?? false);
        $result = DB::transaction(function () use ($entries, $validated, $request, $tenantId, $shift, $closingLock) {
            $rows = [];
            foreach ($entries as $entry) {
                $nozzle = Nozzle::with(['product', 'tank', 'dispenser'])
                    ->where('tenant_id', $tenantId)->where('station_id', $validated['station_id'])
                    ->lockForUpdate()->findOrFail($entry['nozzle_id']);

                if (! $nozzle->is_active || ! $nozzle->product?->is_active
                    || ($nozzle->dispenser && ! $nozzle->dispenser->is_active)
                    || ($nozzle->tank_id && $nozzle->tank && ! $nozzle->tank->is_active)) {
                    return ['title' => 'Nozzle Inactive', 'message' => "Nozzle {$nozzle->name} ya us ka product/tank deactive hai.", 'details' => ['Nozzle' => $nozzle->name]];
                }
                // Approved closing lock sirf tab, jab page par tick ho.
                if ($closingLock && ($modal = $this->closingLockModal($tenantId, $nozzle->station_id, $validated['reading_date'], 'nozzle entry'))) {
                    return $modal;
                }
                if (MeterReading::where('nozzle_id', $nozzle->id)->whereDate('reading_date', $validated['reading_date'])->where('shift_label', $shift)->exists()) {
                    return ['title' => 'Duplicate Entry', 'message' => 'Is nozzle ki entry is date/shift mein pehle se hai. Dobara save se sale double ho jayegi.', 'details' => ['Nozzle' => $nozzle->name, 'Date' => $validated['reading_date'], 'Shift' => $shift]];
                }
                $opening = (float) $nozzle->current_reading;
                $closing = (float) $entry['closing_reading'];
                $test = (float) ($entry['test_quantity'] ?? 0);
                if ($closing < $opening) {
                    return ['title' => 'Closing Kam Hai', 'message' => 'Closing reading Opening se kam nahi ho sakti.', 'details' => ['Nozzle' => $nozzle->name, 'Opening' => number_format($opening, 2), 'Closing' => number_format($closing, 2)]];
                }
                $gross = round($closing - $opening, 2);
                if ($test > $gross) {
                    return ['title' => 'Test Litre Zyada Hai', 'message' => 'Test litre total sale litre se zyada nahi ho sakta.', 'details' => ['Nozzle' => $nozzle->name, 'Sales Litre' => number_format($gross, 2), 'Test Litre' => number_format($test, 2)]];
                }
                $rows[] = compact('nozzle', 'opening', 'closing', 'test', 'gross') + ['net' => round($gross - $test, 2)];
            }

            // Aggregate stock check — ek product ke kai nozzle hon to bhi stock negative nahi.
            foreach (collect($rows)->groupBy(fn ($r) => $r['nozzle']->product_id) as $group) {
                $product = Product::lockForUpdate()->findOrFail($group->first()['nozzle']->product_id);
                $tankIds = $group->pluck('nozzle.tank_id')->filter()->unique();
                $tankStock = null; $tankName = null;
                if ($tankIds->count() === 1) {
                    $tank = FuelTank::lockForUpdate()->find($tankIds->first());
                    $tankStock = $tank ? (float) $tank->current_stock : null; $tankName = $tank?->name;
                }
                if ($modal = $this->insufficientStockModal($product, (float) $group->sum('net'), $tankStock, $tankName)) {
                    return $modal;
                }
            }
            foreach (collect($rows)->filter(fn ($r) => $r['nozzle']->tank_id)->groupBy(fn ($r) => $r['nozzle']->tank_id) as $tankId => $group) {
                $tank = FuelTank::lockForUpdate()->find($tankId);
                if ($tank && $group->sum('net') > (float) $tank->current_stock + 0.0005) {
                    return ['title' => 'Insufficient Stock', 'message' => "{$tank->name} mein itna stock nahi hai.", 'details' => ['Tank' => $tank->name, 'Available' => number_format((float) $tank->current_stock, 2), 'Requested' => number_format((float) $group->sum('net'), 2)]];
                }
            }

            // --- Ek hi page payment: fuel total nozzle rows se, lub alag lines se. ---
            $fuelTotal = round(collect($rows)->sum(fn ($r) => round($r['net'] * (float) $r['nozzle']->product->selling_price, 2)), 2);
            $lubLines = collect($validated['lub'] ?? [])->filter(fn ($l) => (float) ($l['quantity'] ?? 0) > 0)->values();
            $lubPrepared = []; $lubTotal = 0.0;
            foreach ($lubLines as $line) {
                $lubProduct = Product::where('tenant_id', $tenantId)->where('station_id', $validated['station_id'])
                    ->whereIn('category', ['lubricant', 'engine_oil'])->lockForUpdate()->findOrFail($line['product_id']);
                $qty = (float) $line['quantity'];
                if ($qty > (float) $lubProduct->current_stock + 0.0005) {
                    return ['title' => 'Insufficient Stock', 'message' => "{$lubProduct->name} mein itna stock nahi hai.", 'details' => ['Product' => $lubProduct->name, 'Available' => number_format((float) $lubProduct->current_stock, 2), 'Requested' => number_format($qty, 2)]];
                }
                $amount = round($qty * (float) $lubProduct->selling_price, 2);
                $lubTotal += $amount;
                $lubPrepared[] = ['product' => $lubProduct, 'qty' => $qty, 'amount' => $amount];
            }
            $totalSale = round($fuelTotal + $lubTotal, 2);
            $cashAmount = (float) ($validated['cash_amount'] ?? 0);
            $psoAmount = (float) ($validated['pso_card_amount'] ?? 0);
            $bankAmount = (float) ($validated['bank_amount'] ?? 0);
            $udharAmount = (float) ($validated['udhar_amount'] ?? 0);
            $split = round($cashAmount + $psoAmount + $bankAmount + $udharAmount, 2);
            if ($split <= 0 && $totalSale > 0) { $cashAmount = $totalSale; $split = $totalSale; }
            if (abs($split - $totalSale) > 0.01) {
                return ['title' => 'Payment Total Match Nahi', 'message' => 'Cash + PSO Card + Bank + Udhar ka total, Total Sale ke barabar hona chahiye.', 'details' => ['Total Sale' => 'Rs. '.number_format($totalSale, 2), 'Payment Total' => 'Rs. '.number_format($split, 2)]];
            }
            if ($udharAmount > 0 && empty($validated['customer_id'])) {
                return ['title' => 'Customer Select Karen', 'message' => 'Udhar amount ke liye customer select karen.', 'details' => []];
            }
            // Udhar customer ke ledger/balance mein add hoga — sirf Daily Record mein nahi.
            $udharCustomer = null;
            if ($udharAmount > 0) {
                $udharCustomer = Customer::where('tenant_id', $tenantId)
                    ->where('station_id', $validated['station_id'])->where('is_active', true)
                    ->lockForUpdate()->find($validated['customer_id']);
                if (! $udharCustomer) {
                    return ['title' => 'Customer Nahi Mila', 'message' => 'Udhar customer is station par nahi mila ya deactive hai.', 'details' => []];
                }
                $newBalance = (float) $udharCustomer->balance + $udharAmount;
                if ((float) $udharCustomer->credit_limit > 0 && $newBalance > (float) $udharCustomer->credit_limit) {
                    return ['title' => 'Credit Limit Exceeded', 'message' => "{$udharCustomer->name} ki credit limit se udhar zyada ho jayega.", 'details' => [
                        'Customer' => $udharCustomer->name,
                        'Current Udhar' => 'Rs. '.number_format((float) $udharCustomer->balance, 2),
                        'Credit Limit' => 'Rs. '.number_format((float) $udharCustomer->credit_limit, 2),
                        'Exceeded By' => 'Rs. '.number_format($newBalance - (float) $udharCustomer->credit_limit, 2),
                    ]];
                }
            }
            if (DailySalePayment::where('tenant_id', $tenantId)->where('station_id', $validated['station_id'])
                ->whereDate('sale_date', $validated['reading_date'])->where('shift_label', $shift)->exists()) {
                return ['title' => 'Duplicate Entry', 'message' => 'Is date/shift ki payment pehle se save hai.', 'details' => ['Date' => $validated['reading_date'], 'Shift' => $shift]];
            }
            $expenseLines = collect($validated['expenses'] ?? [])
                ->filter(fn ($l) => filled($l['party_name'] ?? null) || (float) ($l['amount'] ?? 0) > 0)->values();
            foreach ($expenseLines as $line) {
                if (blank($line['party_name'] ?? null) || (float) ($line['amount'] ?? 0) <= 0) {
                    return ['title' => 'Kharcha Adhoora Hai', 'message' => 'Har kharchay mein naam aur amount dono likhen.', 'details' => []];
                }
            }

            foreach ($rows as $row) {
                $nozzle = $row['nozzle'];
                $product = Product::lockForUpdate()->findOrFail($nozzle->product_id);
                $tank = $nozzle->tank_id ? FuelTank::lockForUpdate()->find($nozzle->tank_id) : null;
                $rate = (float) $product->selling_price;
                $amount = round($row['net'] * $rate, 2);

                MeterReading::create([
                    'tenant_id' => $tenantId, 'station_id' => $nozzle->station_id,
                    'nozzle_id' => $nozzle->id, 'product_id' => $product->id,
                    'previous_reading' => $row['opening'], 'current_reading' => $row['closing'],
                    'quantity_sold' => $row['net'], 'gross_quantity' => $row['gross'], 'test_quantity' => $row['test'],
                    'rate' => $rate, 'total_amount' => $amount,
                    'reading_date' => $validated['reading_date'], 'shift_label' => $shift,
                    'recorded_by' => $request->user()->id,
                ]);
                $nozzle->update(['current_reading' => $row['closing']]);
                if ($row['net'] > 0) {
                    $tank?->decrement('current_stock', $row['net']);
                    $product->decrement('current_stock', $row['net']);
                    $sale = Sale::create([
                        'tenant_id' => $tenantId, 'station_id' => $nozzle->station_id,
                        'invoice_no' => 'MTR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                        'sale_type' => 'meter', 'product_id' => $product->id,
                        'quantity' => $row['net'], 'unit_price' => $rate, 'total_amount' => $amount,
                        'payment_method' => 'cash', 'status' => 'completed',
                        'sold_at' => now(), 'created_by' => $request->user()->id,
                    ]);
                    $this->accounting->postByAccountCodes($tenantId, $nozzle->station_id, $validated['reading_date'],
                        "Meter Sale {$sale->invoice_no} ({$product->name})", '1010', '4010', $amount, Sale::class, $sale->id, $request->user()->id);
                    $this->ledger->recordInOut($product, $tank, 'meter_sale', $row['net'], false, null, Sale::class, $sale->id, $request->user()->id, "Meter sale {$sale->invoice_no}");
                    $this->ledger->postCogs($product, $row['net'], $validated['reading_date'], "COGS {$sale->invoice_no} ({$product->name})", Sale::class, $sale->id, $request->user()->id);
                }
            }
            foreach ($lubPrepared as $line) {
                $lubProduct = $line['product'];
                $lubProduct->decrement('current_stock', $line['qty']);
                $lubSale = Sale::create([
                    'tenant_id' => $tenantId, 'station_id' => $validated['station_id'],
                    'invoice_no' => 'LUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'sale_type' => 'manual', 'product_id' => $lubProduct->id,
                    'customer_id' => $validated['customer_id'] ?? null,
                    'quantity' => $line['qty'], 'unit_price' => $lubProduct->selling_price,
                    'total_amount' => $line['amount'], 'payment_method' => 'cash',
                    'status' => 'completed', 'sold_at' => \Illuminate\Support\Carbon::parse($validated['reading_date']), 'created_by' => $request->user()->id,
                ]);
                $this->accounting->postByAccountCodes($tenantId, (int) $validated['station_id'], $validated['reading_date'],
                    "Lubricant Sale {$lubSale->invoice_no} ({$lubProduct->name})", '1010', '4010', $line['amount'], Sale::class, $lubSale->id, $request->user()->id);
                $this->ledger->recordInOut($lubProduct, null, 'daily_lub_sale', $line['qty'], false, null, Sale::class, $lubSale->id, $request->user()->id, "Daily lub sale {$lubSale->invoice_no}");
                $this->ledger->postCogs($lubProduct, $line['qty'], $validated['reading_date'], "COGS {$lubSale->invoice_no} ({$lubProduct->name})", Sale::class, $lubSale->id, $request->user()->id);
            }
            DailySalePayment::create([
                'tenant_id' => $tenantId, 'station_id' => $validated['station_id'],
                'sale_date' => $validated['reading_date'], 'shift_label' => $shift,
                'fuel_total' => $fuelTotal, 'lub_total' => round($lubTotal, 2), 'total_amount' => $totalSale,
                'cash_amount' => $cashAmount, 'pso_card_amount' => $psoAmount,
                'bank_amount' => $bankAmount, 'udhar_amount' => $udharAmount,
                'customer_id' => $validated['customer_id'] ?? null, 'created_by' => $request->user()->id,
            ]);
            // Baqaya customer balance/ledger mein add — payment receive par wahi balance kam hoga.
            $udharCustomer?->increment('balance', $udharAmount);
            foreach ($expenseLines as $line) {
                CashBookEntryName::firstOrCreate(
                    ['tenant_id' => $tenantId, 'station_id' => $validated['station_id'], 'name' => trim($line['party_name'])],
                    ['entry_type' => 'Expenses', 'is_active' => true, 'created_by' => $request->user()->id]
                );
                CashBookEntry::create([
                    'tenant_id' => $tenantId, 'station_id' => $validated['station_id'],
                    'entry_date' => $validated['reading_date'], 'party_name' => trim($line['party_name']),
                    'entry_type' => 'Expenses', 'debit' => 0, 'credit' => (float) $line['amount'],
                    'description' => 'Daily Entry kharcha', 'created_by' => $request->user()->id,
                ]);
            }
            return null;
        });

        if ($result) {
            return back()->withInput()->with('limit_modal', $result);
        }
        return redirect()->route('daily-entries-record.index', ['date' => $validated['reading_date']])
            ->with('status', 'Daily Entry save ho gayi — nozzle, payment, lub aur kharchay ek hi Save mein save ho gaye.');
    }

    public function storeReading(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nozzle_id' => ['required', 'integer'],
            'current_reading' => ['required', 'numeric', 'min:0'],
            'test_quantity' => ['nullable', 'numeric', 'min:0'],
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

        // Phase 2: deactivated nozzle / dispenser / product / tank
        // cannot record readings (same rule as the dropdown hiding).
        $inactiveReason = null;
        if (! $nozzleCheck->is_active) {
            $inactiveReason = "Nozzle {$nozzleCheck->name} is deactivated.";
        } elseif ($nozzleCheck->dispenser && ! $nozzleCheck->dispenser->is_active) {
            $inactiveReason = "Dispenser {$nozzleCheck->dispenser->name} is deactivated.";
        } elseif ($nozzleCheck->product && ! $nozzleCheck->product->is_active) {
            $inactiveReason = "Product {$nozzleCheck->product->name} is deactivated.";
        } elseif ($nozzleCheck->tank_id && $nozzleCheck->tank && ! $nozzleCheck->tank->is_active) {
            $inactiveReason = "Tank {$nozzleCheck->tank->name} is deactivated.";
        }

        if ($inactiveReason) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Nozzle Inactive',
                'message' => $inactiveReason . ' Reactivate it from Dispensers & Nozzles / Products / Tanks first.',
                'details' => ['Nozzle' => $nozzleCheck->name],
            ]);
        }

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
            if ($modal = $this->insufficientStockModal($product, max($quantitySold - (float) ($validated['test_quantity'] ?? 0), 0), $tank ? (float) $tank->current_stock : null, $tank?->name)) {
                return $modal;
            }

            $grossQuantity = $quantitySold;
            $testQuantity = (float) ($validated['test_quantity'] ?? 0);
            if ($testQuantity > $grossQuantity) {
                return ['title' => 'Test Litre Zyada Hai', 'message' => 'Test litre total sale litre se zyada nahi ho sakta.', 'details' => ['Sales Litre' => number_format($grossQuantity, 2), 'Test Litre' => number_format($testQuantity, 2)]];
            }
            $quantitySold = round($grossQuantity - $testQuantity, 2);
            $rate = (float) $product->selling_price;
            $totalAmount = round($quantitySold * $rate, 2);

            $reading = MeterReading::create([
                'tenant_id' => $nozzle->tenant_id,
                'station_id' => $nozzle->station_id,
                'nozzle_id' => $nozzle->id,
                'product_id' => $product->id,
                'previous_reading' => $previous,
                'current_reading' => $current,
                'quantity_sold' => $quantitySold,
                'gross_quantity' => $grossQuantity,
                'test_quantity' => $testQuantity,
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

                // Phase 3: stock ledger + COGS journal.
                $this->ledger->recordInOut($product, $tank, 'meter_sale', $quantitySold, false, null, Sale::class, $sale->id, $request->user()->id, "Meter sale {$sale->invoice_no}");
                $this->ledger->postCogs($product, $quantitySold, $validated['reading_date'], "COGS {$sale->invoice_no} ({$product->name})", Sale::class, $sale->id, $request->user()->id);
            }
            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return redirect()->route('meters.index')->with('status', 'Meter reading recorded and tank stock updated.');
    }

    public function storeCngReading(Request $request): RedirectResponse
    {
        // CNG not selected for this client: section does not exist.
        abort_unless($request->user()->tenant?->hasFuelType('cng'), 403);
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

            // Phase 2: deactivated CNG product cannot record readings.
            if (! $product->is_active) {
                return [
                    'title' => 'Product Inactive',
                    'message' => "{$product->name} is deactivated, so a CNG reading cannot be recorded for it. Reactivate the product first.",
                    'details' => ['Product' => $product->name],
                ];
            }

            // Phase 1: approved closing locks that date and everything before it.
            if ($modal = $this->closingLockModal($product->tenant_id, $product->station_id, $validated['reading_date'], 'CNG reading')) {
                return $modal;
            }

            // Phase 2 (2.3) duplicate guard: one reading per product +
            // compressor + date (DB unique index backs this up).
            $duplicate = CngReading::where('station_id', $product->station_id)
                ->where('product_id', $product->id)
                ->where('compressor_name', $validated['compressor_name'])
                ->whereDate('reading_date', $validated['reading_date'])
                ->exists();

            if ($duplicate) {
                return [
                    'title' => 'Duplicate CNG Reading',
                    'message' => 'A CNG reading has already been recorded for this compressor on this date.',
                    'details' => [
                        'Compressor' => $validated['compressor_name'],
                        'Date' => $validated['reading_date'],
                    ],
                ];
            }

            // Phase 2 (2.3) chain: previous meter must continue from
            // the last reading's current meter for this compressor,
            // and the date cannot go before that last reading.
            $lastReading = CngReading::where('station_id', $product->station_id)
                ->where('product_id', $product->id)
                ->where('compressor_name', $validated['compressor_name'])
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($lastReading) {
                $expectedPrevious = (float) $lastReading->current_meter;
                $enteredPrevious = (float) $validated['previous_meter'];
                $dateBeforeLast = $validated['reading_date'] < $lastReading->reading_date->toDateString();

                if (abs($enteredPrevious - $expectedPrevious) > 0.005 || $dateBeforeLast) {
                    return [
                        'title' => 'CNG Meter Chain Broken',
                        'message' => 'The previous meter must continue from the last CNG reading for this compressor (previous = last current), and the date cannot be before the last reading.',
                        'details' => [
                            'Compressor' => $validated['compressor_name'],
                            'Last Reading Date' => $lastReading->reading_date->format('d M Y'),
                            'Expected Previous Meter' => number_format($expectedPrevious, 2) . ' Kg',
                            'Entered Previous Meter' => number_format($enteredPrevious, 2) . ' Kg',
                        ],
                    ];
                }
            }

            $kgSold = (float) $validated['current_meter'] - (float) $validated['previous_meter'];

            // Phase 2 (2.3): deduct from the CNG tank too when one is
            // linked to this product; an inactive tank blocks the entry.
            $tank = FuelTank::where('tenant_id', $product->tenant_id)
                ->where('station_id', $product->station_id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if ($tank && ! $tank->is_active) {
                return [
                    'title' => 'Tank Inactive',
                    'message' => "{$tank->name} is deactivated, so a CNG reading cannot be recorded against it. Reactivate the tank first.",
                    'details' => ['Tank' => $tank->name],
                ];
            }

            // Phase 1: stock can never go negative (product or tank).
            if ($modal = $this->insufficientStockModal($product, $kgSold, $tank ? (float) $tank->current_stock : null, $tank?->name)) {
                return $modal;
            }
            $rate = (float) $product->selling_price;
            $totalAmount = round($kgSold * $rate, 2);

            $reading = CngReading::create([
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

            if ($tank) {
                $tank->decrement('current_stock', $kgSold);
            }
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

                // Phase 3: stock ledger + COGS journal.
                $this->ledger->recordInOut($product, $tank, 'cng_sale', $kgSold, false, null, Sale::class, $sale->id, $request->user()->id, "CNG sale {$sale->invoice_no}");
                $this->ledger->postCogs($product, $kgSold, $validated['reading_date'], "COGS {$sale->invoice_no} ({$product->name})", Sale::class, $sale->id, $request->user()->id);
            }
            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return redirect()->route('meters.index')->with('status', 'CNG meter & compressor reading recorded.');
    }
}
