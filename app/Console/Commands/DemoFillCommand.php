<?php

namespace App\Console\Commands;

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DriverTripController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ShiftClosingController;
use App\Http\Controllers\TankController;
use App\Models\Customer;
use App\Models\Dispenser;
use App\Models\Driver;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\JournalEntry;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Station;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

/**
 * Client-demo data fill for an EXISTING tenant (e.g. Ghaffar Filling
 * Station, whose tenant exists but has no products/sales yet).
 *
 *   php artisan demo:fill --tenant=tariqnasir@gmail.com
 *   php artisan demo:fill --tenant=3
 *   php artisan demo:fill --tenant=ghaffar-filling-station
 *
 * Every transaction is recorded through the application's own
 * controllers (with Carbon time moved back over the last ~14 days),
 * so stock ledger, COGS, journals, balances and audit trail stay
 * exactly as consistent as if the entries were typed in the UI.
 * Other tenants are never touched. Refuses when the tenant already
 * has products/sales unless --force is given.
 */
class DemoFillCommand extends Command
{
    protected $signature = 'demo:fill
        {--tenant= : Tenant id, slug, or owner email}
        {--force : Fill even if the tenant already has products/sales}';

    protected $description = 'Fill an existing tenant with realistic demo data for a client demo';

    private User $owner;

    private Station $station;

    /** @var array<int, string> */
    private array $types = [];

    private Tenant $tenant;

    /** @var array<string, Product> */
    private array $products = [];

    /** @var array<string, FuelTank> */
    private array $tanks = [];

    /** @var array<string, Nozzle> */
    private array $nozzles = [];

    /** @var array<string, Customer> */
    private array $customers = [];

    /** @var array<string, Supplier> */
    private array $suppliers = [];

    /** @var array<string, FinancialAccount> */
    private array $accounts = [];

    /** @var array<string, Driver> */
    private array $drivers = [];

    private string $runSuffix = '';

    public function handle(AccountingService $accounting): int
    {
        $tenant = $this->resolveTenant();

        if (! $tenant) {
            return self::FAILURE;
        }

        $this->tenant = $tenant;

        $existingProducts = Product::where('tenant_id', $tenant->id)->count();
        $existingSales = Sale::where('tenant_id', $tenant->id)->count();

        if (($existingProducts > 0 || $existingSales > 0) && ! $this->option('force')) {
            $this->error("Tenant '{$tenant->name}' already has {$existingProducts} products and {$existingSales} sales. "
                .'Demo fill refused so real data is not mixed. Use --force only if you really want another round of demo entries.');

            return self::FAILURE;
        }

        $owner = User::where('tenant_id', $tenant->id)
            ->orderByRaw("CASE WHEN id IN (SELECT model_id FROM model_has_roles WHERE model_type = ?) THEN 0 ELSE 1 END", [User::class])
            ->first();

        if (! $owner) {
            $this->error("Tenant '{$tenant->name}' has no user. Create/login the owner first, then run demo:fill.");

            return self::FAILURE;
        }

        $this->owner = $owner;
        $this->runSuffix = $existingSales > 0 ? '-'.now()->format('His') : '';

        $this->info("Filling demo data for {$tenant->name} (owner: {$owner->name} <{$owner->email}>)...");

        try {
            DB::transaction(function () use ($accounting) {
                $this->prepareStationAndMasterData($accounting);
                $this->runTimeline();
                $this->trueUpInventory($accounting);
            });
        } catch (\Throwable $e) {
            Carbon::setTestNow();

            throw $e;
        }

        Carbon::setTestNow();

        $this->printSummary();

        return self::SUCCESS;
    }

    private function resolveTenant(): ?Tenant
    {
        $option = $this->option('tenant');

        if (! $option) {
            $tenants = Tenant::orderBy('id')->get();

            if ($tenants->isEmpty()) {
                $this->error('No tenants exist yet.');

                return null;
            }

            $this->table(
                ['ID', 'Tenant', 'Slug', 'Email', 'Products', 'Sales'],
                $tenants->map(fn (Tenant $t) => [
                    $t->id,
                    $t->name,
                    $t->slug,
                    $t->email,
                    Product::where('tenant_id', $t->id)->count(),
                    Sale::where('tenant_id', $t->id)->count(),
                ])->all()
            );

            if (! $this->input->isInteractive() || $this->input->hasParameterOption('--no-interaction', true)) {
                $this->error('Pass --tenant=<id|slug|owner-email> to choose the tenant.');

                return null;
            }

            $choice = $this->choice(
                'Which tenant should be filled with demo data?',
                $tenants->map(fn (Tenant $t) => "{$t->id} - {$t->name}")->all()
            );

            return $tenants->firstWhere('id', (int) explode(' ', $choice)[0]);
        }

        $tenant = Tenant::query()
            ->when(is_numeric($option), fn ($q) => $q->where('id', (int) $option))
            ->when(! is_numeric($option), fn ($q) => $q->where('slug', $option)->orWhere('email', $option))
            ->first();

        if (! $tenant && ! is_numeric($option)) {
            $user = User::where('email', $option)->whereNotNull('tenant_id')->first();
            $tenant = $user?->tenant;
        }

        if (! $tenant) {
            $this->error("Tenant not found for --tenant={$option} (use id, slug, or owner email).");
        }

        return $tenant;
    }

    private function prepareStationAndMasterData(AccountingService $accounting): void
    {
        $tenant = $this->tenant;

        $this->station = Station::where('tenant_id', $tenant->id)->orderBy('id')->first()
            ?? Station::create([
                'tenant_id' => $tenant->id,
                'code' => 'ST-01',
                'name' => $tenant->name,
                'city' => 'Gujranwala',
                'address' => $tenant->address ?: 'Main GT Road',
                'phone' => $tenant->phone,
                'is_active' => true,
                'has_petrol' => true,
                'has_diesel' => true,
                'has_cng' => false,
                'has_lubricants' => true,
            ]);

        // Pure demo: only the types selected for this client are
        // filled. No CNG selected (or no selection recorded) means
        // zero CNG product/tank/readings/sales.
        $this->types = $tenant->fuelTypes() ?: ['petrol', 'diesel', 'lubricants'];

        $this->owner->stations()->syncWithoutDetaching([$this->station->id => ['is_primary' => true]]);

        if (! $this->owner->current_station_id) {
            $this->owner->forceFill(['current_station_id' => $this->station->id])->save();
        }

        $accounting->ensureDefaultAccounts($tenant->id);

        // Without any subscription the tenant cannot even open the
        // dashboard (EnsureTenantIsActive), so a demo tenant with
        // none gets a 30-day demo subscription. Existing
        // subscriptions are never touched.
        if (! \App\Models\Subscription::where('tenant_id', $tenant->id)->exists()) {
            \App\Models\Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_name' => 'Demo Plan',
                'billing_type' => 'expiring',
                'amount' => 0,
                'starts_at' => now(),
                'expires_at' => now()->addDays(30),
                'status' => 'active',
                'notes' => 'Created by demo:fill so the client demo login works.',
            ]);
            $this->warn('Tenant had no subscription — created a 30-day Demo Plan so the dashboard opens.');
        }

        $productDefs = [
            'petrol' => ['Super Petrol', 'petrol', 'Litre', 255.00, 268.00, 3000],
            'diesel' => ['High Speed Diesel', 'diesel', 'Litre', 264.00, 278.00, 3000],
            'cng' => ['CNG Gas', 'cng', 'Kg', 180.00, 210.00, 1500],
            'oil1' => ['PSO Carient 10W-40 (4L)', 'engine_oil', 'Bottle', 4200.00, 4850.00, 10],
            'oil2' => ['Shell Helix HX5 10W-40 (4L)', 'engine_oil', 'Bottle', 3800.00, 4400.00, 10],
        ];

        $productDefs = array_filter($productDefs, fn ($def) => $this->typeSelected($def[1]));
        foreach ($productDefs as $key => [$name, $category, $unit, $purchase, $selling, $alert]) {
            $this->products[$key] = Product::firstOrCreate(
                ['tenant_id' => $tenant->id, 'station_id' => $this->station->id, 'name' => $name],
                [
                    'category' => $category,
                    'unit' => $unit,
                    'purchase_price' => $purchase,
                    'selling_price' => $selling,
                    'average_cost' => $purchase,
                    'current_stock' => 0,
                    'minimum_stock_alert' => $alert,
                    'is_active' => true,
                ]
            );
        }

        $tankDefs = [
            'petrol' => ['Tank 1 — Super Petrol', 'petrol', 20000],
            'diesel' => ['Tank 2 — High Speed Diesel', 'diesel', 20000],
            'cng' => ['CNG Storage Tank', 'cng', 15000],
        ];

        $tankDefs = array_filter($tankDefs, fn ($def, $key) => isset($this->products[$def[1]]), ARRAY_FILTER_USE_BOTH);
        foreach ($tankDefs as $key => [$name, $productKey, $capacity]) {
            $this->tanks[$key] = FuelTank::firstOrCreate(
                ['tenant_id' => $tenant->id, 'station_id' => $this->station->id, 'name' => $name],
                [
                    'product_id' => $this->products[$productKey]->id,
                    'capacity' => $capacity,
                    'current_stock' => 0,
                    'minimum_stock_alert' => $key === 'cng' ? 1500 : 3000,
                    'is_active' => true,
                ]
            );
        }

        $dispenser1 = Dispenser::firstOrCreate(
            ['station_id' => $this->station->id, 'code' => 'DISP-01'],
            ['tenant_id' => $tenant->id, 'name' => 'Dispenser Unit 1', 'is_active' => true]
        );
        $dispenser2 = Dispenser::firstOrCreate(
            ['station_id' => $this->station->id, 'code' => 'DISP-02'],
            ['tenant_id' => $tenant->id, 'name' => 'Dispenser Unit 2', 'is_active' => true]
        );

        $nozzleDefs = [
            'petrol1' => [$dispenser1, 'N1', 'Petrol Nozzle 1', 'petrol', 12500],
            'diesel1' => [$dispenser1, 'N2', 'Diesel Nozzle 2', 'diesel', 8400],
            'petrol2' => [$dispenser2, 'N3', 'Petrol Nozzle 3', 'petrol', 6200],
            'diesel2' => [$dispenser2, 'N4', 'Diesel Nozzle 4', 'diesel', 4100],
        ];

        $nozzleDefs = array_filter($nozzleDefs, fn ($def) => isset($this->products[$def[3]], $this->tanks[$def[3]]));
        foreach ($nozzleDefs as $key => [$dispenser, $number, $name, $productKey, $reading]) {
            $this->nozzles[$key] = Nozzle::firstOrCreate(
                ['dispenser_id' => $dispenser->id, 'nozzle_number' => $number],
                [
                    'tenant_id' => $tenant->id,
                    'station_id' => $this->station->id,
                    'tank_id' => $this->tanks[$productKey]->id,
                    'product_id' => $this->products[$productKey]->id,
                    'name' => $name,
                    'current_reading' => $reading,
                    'is_active' => true,
                ]
            );
        }

        $this->accounts['cash'] = FinancialAccount::firstOrCreate(
            ['tenant_id' => $tenant->id, 'station_id' => $this->station->id, 'name' => 'Station Cash Drawer'],
            ['type' => 'cash', 'balance' => 250000.00]
        );
        $this->accounts['bank'] = FinancialAccount::firstOrCreate(
            ['tenant_id' => $tenant->id, 'station_id' => $this->station->id, 'name' => 'HBL Business Account'],
            ['type' => 'bank', 'bank_name' => 'HBL', 'account_number' => 'PK00HABB0011223344', 'balance' => 750000.00]
        );

        // Opening capital journals so Balance Sheet cash/bank lines
        // agree with the account balances (once only).
        $openingExists = JournalEntry::where('tenant_id', $tenant->id)
            ->where('reference_type', 'demo_fill_opening')
            ->exists();

        if (! $openingExists) {
            $start = now()->subDays(13)->toDateString();
            $accounting->postByAccountCodes($tenant->id, $this->station->id, $start,
                'Opening capital — cash drawer', '1010', '3000', 250000, 'demo_fill_opening', null, $this->owner->id);
            $accounting->postByAccountCodes($tenant->id, $this->station->id, $start,
                'Opening capital — bank account', '1020', '3000', 750000, 'demo_fill_opening', null, $this->owner->id);
        }

        $supplierDefs = [
            'pso' => ['PSO Depot Supply', 'Pakistan State Oil', '0800-03000'],
            'attock' => ['Attock Petroleum Supply', 'Attock Petroleum Ltd', '051-111-000-000'],
        ];

        foreach ($supplierDefs as $key => [$name, $company, $phone]) {
            $this->suppliers[$key] = Supplier::firstOrCreate(
                ['tenant_id' => $tenant->id, 'station_id' => $this->station->id, 'name' => $name],
                ['company' => $company, 'phone' => $phone, 'balance' => 0]
            );
        }

        $customerDefs = [
            'logistics' => ['Al-Karam Logistics', '0300-5556677', 'LEA-9988', 500000],
            'transport' => ['Bismillah Transport Co', '0321-4455667', 'GT-4471', 300000],
            'construction' => ['City Construction Ltd', '0333-7788990', 'LES-2210', 400000],
            'farms' => ['Green Valley Farms', '0345-1122334', 'GA-7788', 200000],
        ];

        foreach ($customerDefs as $key => [$name, $phone, $vehicle, $limit]) {
            $this->customers[$key] = Customer::firstOrCreate(
                ['tenant_id' => $tenant->id, 'station_id' => $this->station->id, 'name' => $name],
                ['phone' => $phone, 'vehicle_no' => $vehicle, 'credit_limit' => $limit, 'balance' => 0, 'is_active' => true]
            );
        }

        $driverDefs = [
            'kamran' => ['Kamran Driver', '0311-9988776', 'KHT-778', 'Gujranwala', 'Lahore', 1500],
            'shahid' => ['Shahid Mehmood', '0302-6655443', 'LEB-3390', 'Gujranwala', 'Sialkot', 1200],
        ];

        foreach ($driverDefs as $key => [$name, $phone, $vehicle, $from, $to, $allowance]) {
            $this->drivers[$key] = Driver::firstOrCreate(
                ['tenant_id' => $tenant->id, 'station_id' => $this->station->id, 'name' => $name],
                [
                    'phone' => $phone,
                    'vehicle_no' => $vehicle,
                    'default_route_from' => $from,
                    'default_route_to' => $to,
                    'default_allowance' => $allowance,
                    'is_active' => true,
                ]
            );
        }

        $this->prepareEmployees();
    }

    private function prepareEmployees(): void
    {
        if (User::where('tenant_id', $this->tenant->id)->count() > 1) {
            return;
        }

        $slug = $this->tenant->slug ?: 'demo';
        $employees = [
            ['Station Manager', "manager@{$slug}.local", 'Ahmed Raza'],
            ['Cashier', "cashier@{$slug}.local", 'Bilal Hussain'],
            ['Pump Operator', "operator@{$slug}.local", 'Usman Ali'],
        ];

        foreach ($employees as [$role, $email, $name]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'tenant_id' => $this->tenant->id,
                    'current_station_id' => $this->station->id,
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );

            if (Role::where('name', $role)->exists() && ! $user->hasRole($role)) {
                $user->assignRole($role);
            }

            $user->stations()->syncWithoutDetaching([$this->station->id => ['is_primary' => true]]);
        }
    }

    /**
     * Fourteen days of trading (today-13 .. today), recorded through
     * the real controllers with Carbon time moved to each day.
     */
    private function runTimeline(): void
    {
        $today = Carbon::today();

        for ($offset = 13; $offset >= 0; $offset--) {
            $day = $today->copy()->subDays($offset);
            $dayIndex = 13 - $offset; // 0..13

            if ($offset === 13) {
                $this->at($day, 8, fn () => $this->openingPurchases());
                continue;
            }

            // Morning + evening meter readings.
            $this->at($day, 14, fn () => $this->meterReadings($day, $dayIndex, 'Morning', 0.55));
            $this->at($day, 22, fn () => $this->meterReadings($day, $dayIndex, 'Evening', 0.45));
            if (isset($this->products['cng'])) {
                $this->at($day, 21, fn () => $this->cngReading($day, $dayIndex));
            }

            // Lubricant counter sales.
            if ($dayIndex % 2 === 1 && isset($this->products['oil1'])) {
                $this->at($day, 12, fn () => $this->invoke(SaleController::class, 'store', [
                    'product_id' => $this->products['oil1']->id,
                    'quantity' => 2 + ($dayIndex % 3),
                    'unit_price' => 4850,
                    'payment_method' => $dayIndex % 4 === 1 ? 'cash' : 'card',
                    'customer_name' => 'Walk-in Customer',
                ]));
            }

            // Credit (udhar) diesel sale every third day.
            if ($dayIndex % 3 === 0 && isset($this->products['diesel'])) {
                $customer = array_values($this->customers)[$dayIndex % count($this->customers)];
                $this->at($day, 11, fn () => $this->invoke(SaleController::class, 'store', [
                    'product_id' => $this->products['diesel']->id,
                    'customer_id' => $customer->id,
                    'quantity' => 180 + ($dayIndex * 7) % 120,
                    'unit_price' => 278,
                    'payment_method' => 'credit',
                ]));
            }

            // Customer payment against udhar, two days after credit sales start.
            if ($dayIndex % 3 === 2 && $dayIndex >= 5) {
                $customer = array_values($this->customers)[($dayIndex - 2) % count($this->customers)];
                $balance = (float) $customer->fresh()->balance;
                if ($balance > 0) {
                    $this->at($day, 16, fn () => $this->invoke(CustomerController::class, 'receivePayment', [
                        'customer_id' => $customer->id,
                        'account_id' => $this->accounts['bank']->id,
                        'amount' => round(min($balance, 35000), 2),
                        'reference_no' => 'DEMO-PAY-'.$day->format('Ymd'),
                    ]));
                }
            }

            // Expenses rotating through categories.
            $expenses = [
                ['utility', 'WAPDA Electricity Bill', 18500],
                ['salary', 'Staff Salaries Advance', 60000],
                ['maintenance', 'Dispenser Calibration & Service', 12500],
                ['other', 'Station Cleaning & Supplies', 6500],
                ['utility', 'SNGPL Gas Bill', 9200],
                ['maintenance', 'Generator Diesel & Repair', 15800],
            ];
            if ($dayIndex % 2 === 0) {
                [$category, $title, $amount] = $expenses[($dayIndex / 2) % count($expenses)];
                $this->at($day, 13, fn () => $this->invoke(FinanceController::class, 'storeExpense', [
                    'account_id' => $this->accounts['cash']->id,
                    'category' => $category,
                    'title' => $title,
                    'amount' => $amount,
                    'expense_date' => $day->toDateString(),
                ]));
            }

            // Driver trip every third day.
            if ($dayIndex % 3 === 1 && isset($this->products['diesel'])) {
                $driver = array_values($this->drivers)[$dayIndex % count($this->drivers)];
                $this->at($day, 9, fn () => $this->invoke(DriverTripController::class, 'store', [
                    'station_id' => $this->station->id,
                    'driver_id' => $driver->id,
                    'trip_date' => $day->toDateString(),
                    'product_id' => $this->products['diesel']->id,
                    'litres_issued' => 70 + ($dayIndex * 5) % 50,
                    'unit_price' => 278,
                    'payment_method' => 'cash',
                ]));
            }

            // Mid-period replenishment purchase + supplier payment.
            if ($offset === 6) {
                $this->at($day, 10, function () {
                    if (isset($this->products['petrol'])) {
                        $this->purchase('pso', 'petrol', 6000, 256, 900000);
                    }
                    if (isset($this->products['diesel'])) {
                        $this->purchase('attock', 'diesel', 5000, 265, 700000);
                    }
                    if (isset($this->products['cng'])) {
                        $this->purchase('pso', 'cng', 3000, 181, 300000);
                    }
                });
            }

            if ($offset === 4) {
                $supplier = $this->suppliers['pso'];
                $balance = (float) $supplier->fresh()->balance;
                if ($balance > 0) {
                    $this->at($day, 15, fn () => $this->invoke(PurchaseController::class, 'paySupplier', [
                        'supplier_id' => $supplier->id,
                        'account_id' => $this->accounts['bank']->id,
                        'amount' => round(min($balance, 800000), 2),
                        'reference_no' => 'DEMO-SUP-PAY',
                    ]));
                }
            }

            // Dip readings with small variance, reconciled.
            if ($offset === 5 || $offset === 0) {
                $this->at($day, 23, function () {
                    foreach (array_intersect(['petrol', 'diesel'], array_keys($this->tanks)) as $key) {
                        $tank = $this->tanks[$key]->fresh();
                        $measured = round((float) $tank->current_stock - 18.5, 2);
                        $this->invoke(TankController::class, 'recordDip', [
                            'tank_id' => $tank->id,
                            'dip_mm' => 1450,
                            'measured_stock' => max(0, $measured),
                            'reconcile_stock' => 1,
                            'notes' => 'Demo dip reading',
                        ]);
                    }
                });
            }
        }

        // Approved daily closing for two days ago (created last so
        // the closing lock never blocks the demo entries above).
        $closingDate = $today->copy()->subDays(2);
        $exists = \App\Models\DailyClosing::where('station_id', $this->station->id)
            ->whereDate('closing_date', $closingDate->toDateString())
            ->exists();

        if (! $exists) {
            $cashSales = (float) Sale::where('tenant_id', $this->tenant->id)
                ->where('station_id', $this->station->id)
                ->where('status', 'completed')
                ->where('payment_method', 'cash')
                ->whereDate('sold_at', $closingDate->toDateString())
                ->sum('total_amount');

            $this->at($today, 9, function () use ($closingDate, $cashSales) {
                $this->invoke(ShiftClosingController::class, 'storeClosing', [
                    'station_id' => $this->station->id,
                    'closing_date' => $closingDate->toDateString(),
                    'opening_cash' => 250000,
                    'actual_cash' => round(250000 + $cashSales - 350, 2),
                    'notes' => 'Demo daily closing',
                ]);

                $closing = \App\Models\DailyClosing::where('station_id', $this->station->id)
                    ->whereDate('closing_date', $closingDate->toDateString())
                    ->firstOrFail();

                $this->invoke(ShiftClosingController::class, 'approveClosing', [], $closing);
            });
        }
    }

    private function openingPurchases(): void
    {
        if (isset($this->products['petrol'])) {
            $this->purchase('pso', 'petrol', 12000, 255, 1500000);
        }
        if (isset($this->products['diesel'])) {
            $this->purchase('attock', 'diesel', 10000, 264, 1200000);
        }
        if (isset($this->products['cng'])) {
            $this->purchase('pso', 'cng', 8000, 180, 600000);
        }
        if (isset($this->products['oil1'])) {
            $this->purchase('pso', 'oil1', 60, 4200, 252000);
        }
        if (isset($this->products['oil2'])) {
            $this->purchase('attock', 'oil2', 40, 3800, 152000);
        }
    }

    private function typeSelected(string $category): bool
    {
        return match ($category) {
            'petrol' => in_array('petrol', $this->types, true),
            'diesel' => in_array('diesel', $this->types, true),
            'cng' => in_array('cng', $this->types, true),
            'lubricant', 'engine_oil' => in_array('lubricants', $this->types, true),
            default => true,
        };
    }

    private function purchase(string $supplierKey, string $productKey, float $qty, float $rate, float $paid): void
    {
        $this->invoke(PurchaseController::class, 'storePurchase', [
            'supplier_id' => $this->suppliers[$supplierKey]->id,
            'product_id' => $this->products[$productKey]->id,
            'quantity' => $qty,
            'rate' => $rate,
            'tax_amount' => 0,
            'paid_amount' => $paid,
        ]);
    }

    private function meterReadings(Carbon $day, int $dayIndex, string $shift, float $share): void
    {
        $daily = [
            'petrol1' => 430 + ($dayIndex * 37) % 160,
            'petrol2' => 310 + ($dayIndex * 29) % 120,
            'diesel1' => 360 + ($dayIndex * 41) % 140,
            'diesel2' => 240 + ($dayIndex * 23) % 100,
        ];

        foreach ($daily as $key => $litres) {
            if (! isset($this->nozzles[$key])) {
                continue;
            }
            $nozzle = $this->nozzles[$key]->fresh();
            $qty = round($litres * $share, 2);

            $this->invoke(MeterReadingController::class, 'storeReading', [
                'nozzle_id' => $nozzle->id,
                'current_reading' => round((float) $nozzle->current_reading + $qty, 2),
                'reading_date' => $day->toDateString(),
                'shift_label' => $shift.$this->runSuffix,
            ]);
        }
    }

    private function cngReading(Carbon $day, int $dayIndex): void
    {
        $compressor = 'Compressor 1'.$this->runSuffix;
        $last = \App\Models\CngReading::where('station_id', $this->station->id)
            ->where('product_id', $this->products['cng']->id)
            ->where('compressor_name', $compressor)
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();

        $previous = $last ? (float) $last->current_meter : 45000.0;
        $kg = 230 + ($dayIndex * 17) % 90;

        $this->invoke(MeterReadingController::class, 'storeCngReading', [
            'product_id' => $this->products['cng']->id,
            'compressor_name' => $compressor,
            'previous_meter' => $previous,
            'current_meter' => $previous + $kg,
            'pressure_bar' => 200,
            'reading_date' => $day->toDateString(),
        ]);
    }

    /** Run $fn with Carbon time set to $day at $hour:00. */
    private function at(Carbon $day, int $hour, callable $fn): void
    {
        Carbon::setTestNow($day->copy()->setTime($hour, 0));

        try {
            $fn();
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Invoke a controller action exactly as the UI would (same
     * validation, blocks, ledger and journals), and fail loudly if
     * the action was blocked by a limit modal or validation error.
     */
    private function invoke(string $controller, string $method, array $data, mixed ...$extra): void
    {
        $request = Request::create('/', 'POST', $data);
        $request->setUserResolver(fn () => $this->owner);

        if (app()->bound('session.store')) {
            $request->setLaravelSession(app('session.store'));
        }

        $response = app($controller)->{$method}($request, ...$extra);

        if ($response instanceof RedirectResponse) {
            $session = $response->getSession();
            $modal = $session?->get('limit_modal');
            $errors = $session?->get('errors');

            if ($modal) {
                throw new RuntimeException(
                    "Demo fill blocked in {$controller}@{$method}: ".($modal['title'] ?? 'blocked')
                    .' — '.($modal['message'] ?? '')
                );
            }

            if ($errors && $errors->any()) {
                throw new RuntimeException(
                    "Demo fill validation failed in {$controller}@{$method}: ".implode(' ', $errors->all())
                );
            }
        }
    }

    /**
     * COGS rounding over many sales can leave the Inventory account
     * a rupee or two away from stock value at average cost; true it
     * up against Owner Equity so the demo Balance Sheet is exact
     * (same approach as the Phase 3 opening true-up).
     */
    private function trueUpInventory(AccountingService $accounting): void
    {
        $stockValue = 0.0;
        foreach (Product::where('tenant_id', $this->tenant->id)->get() as $product) {
            $avg = (float) ($product->average_cost ?? 0) > 0
                ? (float) $product->average_cost
                : (float) $product->purchase_price;
            $stockValue += (float) $product->current_stock * $avg;
        }

        $diff = round(round($stockValue, 2) - $accounting->accountBalance($this->tenant->id, '1200'), 2);

        if (abs($diff) < 0.01) {
            return;
        }

        [$debit, $credit] = $diff > 0 ? ['1200', '3000'] : ['3000', '1200'];
        $accounting->postByAccountCodes(
            $this->tenant->id, $this->station->id, now()->toDateString(),
            'Demo fill inventory rounding adjustment',
            $debit, $credit, abs($diff), 'demo_fill_trueup', null, $this->owner->id
        );
    }

    private function printSummary(): void
    {
        $tenantId = $this->tenant->id;

        $counts = [
            'Products' => Product::where('tenant_id', $tenantId)->count(),
            'Tanks' => FuelTank::where('tenant_id', $tenantId)->count(),
            'Nozzles' => Nozzle::where('tenant_id', $tenantId)->count(),
            'Purchases' => \App\Models\Purchase::where('tenant_id', $tenantId)->count(),
            'Sales' => Sale::where('tenant_id', $tenantId)->count(),
            'Meter readings' => \App\Models\MeterReading::where('tenant_id', $tenantId)->count(),
            'CNG readings' => \App\Models\CngReading::where('tenant_id', $tenantId)->count(),
            'Customers' => Customer::where('tenant_id', $tenantId)->count(),
            'Suppliers' => Supplier::where('tenant_id', $tenantId)->count(),
            'Expenses' => \App\Models\Expense::where('tenant_id', $tenantId)->count(),
            'Driver trips' => \App\Models\DriverTrip::where('tenant_id', $tenantId)->count(),
            'Daily closings' => \App\Models\DailyClosing::where('tenant_id', $tenantId)->count(),
            'Employees (users)' => User::where('tenant_id', $tenantId)->count(),
        ];

        $this->info("Demo data ready for {$this->tenant->name}:");
        $this->table(['Item', 'Count'], collect($counts)->map(fn ($c, $k) => [$k, $c])->values()->all());

        foreach ($this->products as $product) {
            $fresh = $product->fresh();
            $this->line("  {$fresh->name}: stock ".number_format((float) $fresh->current_stock, 2)." {$fresh->unit}");
        }

        $this->info('Login with the owner account and open the dashboard — demo is ready for the client.');
    }
}
