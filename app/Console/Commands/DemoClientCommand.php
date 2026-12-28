<?php

namespace App\Console\Commands;

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DailySaleController;
use App\Http\Controllers\DriverTripController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ShiftClosingController;
use App\Http\Controllers\TankController;
use App\Models\CashBookEntry;
use App\Models\Customer;
use App\Models\DailyClosing;
use App\Models\DailySalePayment;
use App\Models\Dispenser;
use App\Models\Driver;
use App\Models\DriverTrip;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\SiteSetting;
use App\Models\Station;
use App\Models\Subscription;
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
 * Local client demo: har main page par 3 real entries.
 *
 *   php artisan demo:client --tenant=owner@example.com
 *   php artisan demo:client --tenant=3
 *   php artisan demo:client --tenant=ghaffar-filling-station
 *
 * Teen din ki asal entries banti hain (aaj, kal, parson) — Daily Entry
 * 3-page flow se (Page 1 nozzle Closing, Page 2 Cash Sale Lub +
 * Cash/PSO/Bank/Udhar split, Page 3 Cash Book kharcha), aur baaki entries bhi software ke apne
 * controllers se, taake stock, udhar, supplier balance, cash hisaab aur
 * reports sab match karen. Sirf client ke selected types ki entries
 * banti hain (CNG select na ho to CNG kahin nazar nahi ayega).
 *
 * Dobara chalane par data double nahi hota: pehli dafa ke baad command
 * khud ruk jata hai. Agar old-data:delete se hisaab saaf kar diya ho to
 * dobara chalane par entries phir ban jati hain (setup rehta hai).
 * Agar tenant mein pehle se asal transactions hon to command refuse
 * karta hai, taake demo data asal data mein mix na ho (--force sirf
 * tab, jab waqai mix karna ho).
 */
class DemoClientCommand extends Command
{
    protected $signature = 'demo:client
        {--tenant= : Tenant id, slug, or owner email}
        {--force : Fill even if the tenant already has transactions}';

    protected $description = 'Local client demo: har main page par 3 real entries (3 din ki Daily Entry ke sath)';

    private const MARKER_KEY = 'demo_client_3_entries_at';

    private Tenant $tenant;

    private Station $station;

    private User $owner;

    /** @var array<int, string> */
    private array $types = [];

    /** @var array<string, Product> */
    private array $products = [];

    /** @var array<string, FuelTank> */
    private array $tanks = [];

    /** @var array<int, Nozzle> teen nozzle jin par Daily Entry hogi */
    private array $nozzles = [];

    /** @var array<int, Customer> */
    private array $customers = [];

    /** @var array<int, Supplier> */
    private array $suppliers = [];

    /** @var array<string, FinancialAccount> */
    private array $accounts = [];

    /** @var array<int, Driver> */
    private array $drivers = [];

    public function handle(AccountingService $accounting): int
    {
        $tenant = $this->resolveTenant();

        if (! $tenant) {
            return self::FAILURE;
        }

        $this->tenant = $tenant;

        $owner = User::where('tenant_id', $tenant->id)->orderBy('id')->first();

        if (! $owner) {
            $this->error("Tenant '{$tenant->name}' ka koi user nahi hai. Pehle owner account banayen/login karen, phir demo:client chalayen.");

            return self::FAILURE;
        }

        $this->owner = $owner;

        $transactions = Sale::where('tenant_id', $tenant->id)->count()
            + Purchase::where('tenant_id', $tenant->id)->count()
            + DailySalePayment::where('tenant_id', $tenant->id)->count()
            + Expense::where('tenant_id', $tenant->id)->count()
            + DriverTrip::where('tenant_id', $tenant->id)->count();

        $marker = SiteSetting::getValue(self::MARKER_KEY, null, $tenant->id);

        if ($marker && $transactions > 0) {
            $this->info("Demo entries pehle se mojood hain ({$marker}). Data double nahi kiya gaya.");
            $this->line('Fresh entries chahiye hon to pehle: php artisan old-data:delete --force');
            $this->printSummary();

            return self::SUCCESS;
        }

        if ($transactions > 0 && ! $this->option('force')) {
            $this->error("Tenant '{$tenant->name}' mein pehle se {$transactions} transactions hain. "
                .'Demo entries asal data mein mix nahi ki gayin. Pehle old-data:delete se saaf karen, '
                .'ya waqai mix karna ho to --force lagayen.');

            return self::FAILURE;
        }

        $this->info("Client demo entries bana raha hun: {$tenant->name} (owner: {$owner->name} <{$owner->email}>)...");

        try {
            DB::transaction(function () use ($accounting) {
                $this->prepareStation($accounting);
                $this->prepareMasterData($accounting);
                $this->runThreeDays($accounting);
                $this->finishUp($accounting);
                SiteSetting::setMany([self::MARKER_KEY => now()->toDateTimeString()], $this->tenant->id);
            });
        } catch (\Throwable $e) {
            Carbon::setTestNow();
            throw $e;
        }

        Carbon::setTestNow();
        $this->printSummary();
        $this->info('Demo tayyar hai bhai — owner account se login karke har page par 3 entries dekh lein.');
        $this->warn('Employees (Manager/Cashier/Operator) ka password "password" hai — client ko dene se pehle change kar lein.');

        return self::SUCCESS;
    }

    private function resolveTenant(): ?Tenant
    {
        $option = $this->option('tenant');

        if (! $option) {
            $tenants = Tenant::orderBy('id')->get();

            if ($tenants->isEmpty()) {
                $this->error('Koi tenant/account mojood nahi hai.');

                return null;
            }

            $this->table(
                ['ID', 'Tenant', 'Slug', 'Email'],
                $tenants->map(fn (Tenant $t) => [$t->id, $t->name, $t->slug, $t->email])->all()
            );

            if (! $this->input->isInteractive() || $this->input->hasParameterOption('--no-interaction', true)) {
                $this->error('Tenant choose karen: --tenant=<id|slug|owner-email>');

                return null;
            }

            $choice = $this->choice(
                'Kis account mein demo entries banayen?',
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
            $this->error("Tenant nahi mila: --tenant={$option} (id, slug ya owner email likhen)");
        }

        return $tenant;
    }

    private function prepareStation(AccountingService $accounting): void
    {
        $tenant = $this->tenant;

        $this->station = Station::where('tenant_id', $tenant->id)->orderBy('id')->first()
            ?? Station::create([
                'tenant_id' => $tenant->id,
                'code' => 'ST-01',
                'name' => $tenant->name,
                'city' => 'Peshawar',
                'address' => $tenant->address ?: 'Main Ring Road',
                'phone' => $tenant->phone,
                'is_active' => true,
                'has_petrol' => true,
                'has_diesel' => true,
                'has_hobc' => false,
                'has_cng' => false,
                'has_lubricants' => true,
            ]);

        if (! $this->station->is_active) {
            $this->station->update(['is_active' => true]);
        }

        // Sirf selected types. Koi type record na ho to Petrol/Diesel/Lub.
        $this->types = $tenant->fuelTypes();

        if ($this->types === []) {
            $this->station->update(['has_petrol' => true, 'has_diesel' => true, 'has_lubricants' => true]);
            $this->types = ['petrol', 'diesel', 'lubricants'];
        }

        $this->owner->stations()->syncWithoutDetaching([$this->station->id => ['is_primary' => true]]);

        if (! $this->owner->current_station_id) {
            $this->owner->forceFill(['current_station_id' => $this->station->id])->save();
        }

        $accounting->ensureDefaultAccounts($tenant->id);

        if (! Subscription::where('tenant_id', $tenant->id)->exists()) {
            Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_name' => 'Demo Plan',
                'billing_type' => 'expiring',
                'amount' => 0,
                'starts_at' => now(),
                'expires_at' => now()->addDays(30),
                'status' => 'active',
                'notes' => 'Created by demo:client so the client demo login works.',
            ]);
            $this->warn('Subscription nahi thi — 30 din ka Demo Plan bana diya taake dashboard khule.');
        }
    }

    private function typeSelected(string $type): bool
    {
        return in_array($type, $this->types, true);
    }

    /**
     * Master data: Products, Tanks, Nozzles, Customers, Suppliers,
     * Accounts, Drivers, Employees — har page par 3 entries.
     * Mojooda setup reuse hota hai (product one-time entry hai),
     * sirf missing cheez banti hai.
     */
    private function prepareMasterData(AccountingService $accounting): void
    {
        $tenantId = $this->tenant->id;
        $stationId = $this->station->id;
        $start = Carbon::today()->subDays(3);

        // --- Products (selected types hi) ---
        $defs = [];
        if ($this->typeSelected('petrol')) {
            $defs['petrol'] = ['Super Petrol', 'petrol', 'Litre', 255.00, 268.00, 500];
        }
        if ($this->typeSelected('diesel')) {
            $defs['diesel'] = ['High Speed Diesel', 'diesel', 'Litre', 264.00, 278.00, 500];
        }
        if ($this->typeSelected('hobc')) {
            $defs['hobc'] = ['HOBC Petrol', 'hobc', 'Litre', 285.00, 298.00, 300];
        }
        if ($this->typeSelected('cng')) {
            $defs['cng'] = ['CNG Gas', 'cng', 'Kg', 180.00, 210.00, 300];
        }
        if ($this->typeSelected('lubricants')) {
            $defs['lub'] = ['PSO Carient 10W-40 (4L)', 'engine_oil', 'Bottle', 4200.00, 4850.00, 5];
        }

        foreach ($defs as $key => [$name, $category, $unit, $purchase, $selling, $alert]) {
            // Mojooda product reuse — naam dobara nahi banana, price bhi nahi chhedna.
            $product = Product::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where('category', $category)->where('is_active', true)->orderBy('id')->first()
                ?? Product::create([
                    'tenant_id' => $tenantId,
                    'station_id' => $stationId,
                    'name' => $name,
                    'category' => $category,
                    'unit' => $unit,
                    'purchase_price' => $purchase,
                    'selling_price' => $selling,
                    'average_cost' => $purchase,
                    'current_stock' => 0,
                    'minimum_stock_alert' => $alert,
                    'is_active' => true,
                ]);
            $this->products[$key] = $product;
        }

        // --- Tanks: har fuel ka tank; 3 se kam hon to Lubricant Store ---
        foreach (['petrol', 'diesel', 'hobc', 'cng'] as $key) {
            if (! isset($this->products[$key])) {
                continue;
            }
            $this->tanks[$key] = FuelTank::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where('product_id', $this->products[$key]->id)->orderBy('id')->first()
                ?? FuelTank::create([
                    'tenant_id' => $tenantId,
                    'station_id' => $stationId,
                    'product_id' => $this->products[$key]->id,
                    'name' => 'Tank — '.$this->products[$key]->name,
                    'capacity' => 20000,
                    'current_stock' => 0,
                    'minimum_stock_alert' => 500,
                    'is_active' => true,
                ]);
            if (! $this->tanks[$key]->is_active) {
                $this->tanks[$key]->update(['is_active' => true]);
            }
        }

        if (count($this->tanks) < 3 && isset($this->products['lub'])) {
            $this->tanks['lub'] = FuelTank::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where('product_id', $this->products['lub']->id)->orderBy('id')->first()
                ?? FuelTank::create([
                    'tenant_id' => $tenantId,
                    'station_id' => $stationId,
                    'product_id' => $this->products['lub']->id,
                    'name' => 'Lubricant Store',
                    'capacity' => 500,
                    'current_stock' => 0,
                    'minimum_stock_alert' => 5,
                    'is_active' => true,
                ]);
        }

        // --- Nozzles: Daily Entry ke liye 3 nozzle ---
        $fuelKeys = array_values(array_filter(['petrol', 'diesel', 'hobc'], fn ($k) => isset($this->products[$k])));
        $nozzlePlan = $fuelKeys;
        while (count($nozzlePlan) < 3 && $fuelKeys !== []) {
            $nozzlePlan[] = $fuelKeys[0]; // doosra Petrol nozzle
        }
        $nozzlePlan = array_slice($nozzlePlan, 0, 3);

        $usedNozzleIds = [];
        foreach ($nozzlePlan as $i => $key) {
            $nozzle = Nozzle::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where('product_id', $this->products[$key]->id)->where('is_active', true)
                ->whereNotIn('id', $usedNozzleIds ?: [0])->orderBy('id')->first();

            if (! $nozzle) {
                $dispenser = Dispenser::firstOrCreate(
                    ['station_id' => $stationId, 'code' => 'DISP-0'.($i + 1)],
                    ['tenant_id' => $tenantId, 'name' => 'Dispenser Unit '.($i + 1), 'is_active' => true]
                );
                $nozzle = Nozzle::create([
                    'tenant_id' => $tenantId,
                    'station_id' => $stationId,
                    'dispenser_id' => $dispenser->id,
                    'tank_id' => $this->tanks[$key]->id ?? null,
                    'product_id' => $this->products[$key]->id,
                    'name' => $this->products[$key]->name.' Nozzle '.($i + 1),
                    'nozzle_number' => 'N'.($i + 1),
                    'current_reading' => 10000 + ($i * 2500),
                    'is_active' => true,
                ]);
            }

            $usedNozzleIds[] = $nozzle->id;
            $this->nozzles[] = $nozzle;
        }

        // --- Financial accounts: 3 ---
        $this->accounts['cash'] = $this->account('Station Cash Drawer', 'cash', null, 1500000, $accounting, $start);
        $this->accounts['bank'] = $this->account('HBL Business Account', 'bank', 'HBL', 1000000, $accounting, $start);
        $this->accounts['pso'] = FinancialAccount::firstOrCreate(
            ['tenant_id' => $tenantId, 'station_id' => $stationId, 'name' => 'PSO Card Account'],
            ['type' => 'bank', 'bank_name' => 'PSO', 'balance' => 0, 'is_active' => true]
        );

        // --- Customers: 3, opening udhar ke sath ---
        $customerDefs = [
            ['Al-Karam Logistics', '0300-5556677', 'LEA-9988', 'Ring Road, Peshawar', 500000, 85000],
            ['Bismillah Transport Co', '0321-4455667', 'GT-4471', 'GT Road, Peshawar', 300000, 62000],
            ['City Construction Ltd', '0333-7788990', 'LES-2210', 'University Road, Peshawar', 400000, 47000],
        ];
        foreach ($customerDefs as [$name, $phone, $vehicle, $address, $limit, $opening]) {
            $customer = Customer::where('tenant_id', $tenantId)->where('station_id', $stationId)
                ->where(fn ($q) => $q->where('phone', $phone)->orWhere('name', $name))->first();

            if (! $customer) {
                $customer = Customer::create([
                    'tenant_id' => $tenantId,
                    'station_id' => $stationId,
                    'name' => $name,
                    'phone' => $phone,
                    'vehicle_no' => $vehicle,
                    'address' => $address,
                    'credit_limit' => $limit,
                    'balance' => 0,
                    'is_active' => true,
                ]);
            }

            // Opening udhar sirf tab, jab balance zero ho (old-data saaf ke
            // baad bhi yahi hoga) — journal ke sath, taake hisaab match kare.
            if ((float) $customer->balance <= 0 && $opening > 0) {
                $customer->increment('balance', $opening);
                $accounting->postByAccountCodes($tenantId, $stationId, $start->toDateString(),
                    "Opening balance — {$customer->name}", '1100', '3000', $opening,
                    Customer::class, $customer->id, $this->owner->id);
            }

            $this->customers[] = $customer->fresh();
        }

        // --- Suppliers: 3 ---
        $supplierDefs = [
            ['PSO Depot Supply', 'Pakistan State Oil', '0800-03000'],
            ['Attock Petroleum Supply', 'Attock Petroleum Ltd', '051-111-000-000'],
            ['Shell Lubricants Distributor', 'Shell Pakistan', '0800-00000'],
        ];
        foreach ($supplierDefs as [$name, $company, $phone]) {
            $this->suppliers[] = Supplier::firstOrCreate(
                ['tenant_id' => $tenantId, 'station_id' => $stationId, 'name' => $name],
                ['company' => $company, 'phone' => $phone, 'balance' => 0, 'is_active' => true]
            );
        }

        // --- Drivers: 3 ---
        $driverDefs = [
            ['Kamran Driver', '0311-9988776', 'KHT-778', 'Peshawar', 'Mardan', 1500],
            ['Shahid Mehmood', '0302-6655443', 'LEB-3390', 'Peshawar', 'Kohat', 1200],
            ['Imran Khan', '0345-7766554', 'LES-1122', 'Peshawar', 'Charsadda', 1000],
        ];
        foreach ($driverDefs as [$name, $phone, $vehicle, $from, $to, $allowance]) {
            $this->drivers[] = Driver::firstOrCreate(
                ['tenant_id' => $tenantId, 'station_id' => $stationId, 'name' => $name],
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

    private function account(string $name, string $type, ?string $bank, float $target, AccountingService $accounting, Carbon $start): FinancialAccount
    {
        $account = FinancialAccount::firstOrCreate(
            ['tenant_id' => $this->tenant->id, 'station_id' => $this->station->id, 'name' => $name],
            ['type' => $type, 'bank_name' => $bank, 'balance' => 0, 'is_active' => true]
        );

        // Opening balance top-up + journal, sirf jitna kam ho.
        $short = round($target - (float) $account->balance, 2);
        if ($short > 0) {
            $account->increment('balance', $short);
            $accounting->postByAccountCodes($this->tenant->id, $this->station->id, $start->toDateString(),
                "Opening capital — {$name}", $type === 'bank' ? '1020' : '1010', '3000', $short,
                'demo_client_3', $account->id, $this->owner->id);
        }

        return $account->fresh();
    }

    private function prepareEmployees(): void
    {
        $slug = $this->tenant->slug ?: 'tenant'.$this->tenant->id;
        $employees = [
            ['Station Manager', 'Ahmed Raza', "manager@{$slug}.local", '0300-1112233'],
            ['Cashier', 'Bilal Hussain', "cashier@{$slug}.local", '0300-4445566'],
            ['Pump Operator', 'Usman Ali', "operator@{$slug}.local", '0300-7778899'],
        ];

        foreach ($employees as [$role, $name, $email, $phone]) {
            $user = User::where('email', $email)->first();

            if ($user && (int) $user->tenant_id !== (int) $this->tenant->id) {
                $email = str_replace('@', $this->tenant->id.'@', $email);
                $user = User::where('email', $email)->first();
            }

            if (! $user) {
                $user = User::create([
                    'tenant_id' => $this->tenant->id,
                    'current_station_id' => $this->station->id,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]);
            }

            if (Role::where('name', $role)->exists() && ! $user->hasRole($role)) {
                $user->assignRole($role);
            }

            $user->stations()->syncWithoutDetaching([$this->station->id => ['is_primary' => true]]);
        }
    }

    /**
     * Teen din: pehle din purchases (stock automatic barhega), phir
     * 3 din Daily Entry + Trip + Expense, aakhir mein payments/closings.
     */
    private function runThreeDays(AccountingService $accounting): void
    {
        $today = Carbon::today();
        $purchaseDay = $today->copy()->subDays(3);

        // --- Purchases: har product ki ek, stock automatic increase ---
        $this->at($purchaseDay, 9, function () {
            $plan = [
                'petrol' => [0, 3000, 500000],
                'diesel' => [1, 3000, 500000],
                'hobc' => [0, 1500, 300000],
                'cng' => [0, 2000, 250000],
                'lub' => [2, 30, 100000],
            ];
            foreach ($plan as $key => [$supplierIdx, $qty, $paid]) {
                if (! isset($this->products[$key])) {
                    continue;
                }
                $product = $this->products[$key];
                $rate = (float) $product->purchase_price > 0 ? (float) $product->purchase_price : 250;
                $total = round($qty * $rate, 2);
                $this->invoke(PurchaseController::class, 'storePurchase', [
                    'supplier_id' => $this->suppliers[$supplierIdx]->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'rate' => $rate,
                    'tax_amount' => 0,
                    'paid_amount' => min($paid, $total),
                ]);
            }
        });

        $dailyLitres = [320, 380, 210];       // har nozzle, har din (thoda farq neeche)
        $lubQty = [2, 3, 2];
        $udhar = [25000, 30000, 20000];
        $kharchay = [['Chai Pani', 800], ['Generator Diesel', 4500], ['Station Cleaning', 2500]];
        $expenses = [
            ['utility', 'WAPDA Electricity Bill', 18500],
            ['maintenance', 'Dispenser Calibration & Service', 12500],
            ['other', 'Station Cleaning & Supplies', 6500],
        ];
        $tripLitres = [40, 50, 60];

        // Cash drawer: 15 lakh opening - purchase par diya gaya cash.
        $openingCash = max(0.0, 1500000.0 - (float) Purchase::where('tenant_id', $this->tenant->id)->sum('paid_amount'));

        for ($i = 0; $i < 3; $i++) {
            $day = $today->copy()->subDays(2 - $i);
            $customer = $this->customers[$i];

            // --- Daily Entry 3 pages: nozzle, phir Cash Sale, phir Cash Book ---
            $this->at($day, 22, function () use ($day, $i, $customer, $dailyLitres, $lubQty, $udhar, $kharchay, $accounting) {
                $entries = [];
                $fuelTotal = 0.0;
                foreach ($this->nozzles as $n => $nozzle) {
                    $gross = $dailyLitres[$n] + ($i * 15);
                    $test = 2;
                    $net = $gross - $test;
                    $fuelTotal += round($net * (float) $nozzle->fresh()->product->selling_price, 2);
                    $entries[] = [
                        'nozzle_id' => $nozzle->id,
                        'closing_reading' => round((float) $nozzle->fresh()->current_reading + $gross, 2),
                        'test_quantity' => $test,
                    ];
                }

                $lub = [];
                $lubTotal = 0.0;
                if (isset($this->products['lub'])) {
                    $lub[] = ['product_id' => $this->products['lub']->id, 'quantity' => $lubQty[$i]];
                    $lubTotal = round($lubQty[$i] * (float) $this->products['lub']->fresh()->selling_price, 2);
                }

                $total = round($fuelTotal + $lubTotal, 2);
                $pso = 30000.0;
                $bank = 40000.0;
                $udharAmt = (float) $udhar[$i];
                $cash = round($total - $pso - $bank - $udharAmt, 2);

                // Page 1: sirf nozzle Closing.
                $this->invoke(MeterReadingController::class, 'storeNozzleEntry', [
                    'station_id' => $this->station->id,
                    'reading_date' => $day->toDateString(),
                    'entries' => $entries,
                ]);
                // Page 2: Cash Sale — Lub + payment split (udhar ledger mein khud add hota hai).
                $this->invoke(DailySaleController::class, 'storeCashSale', [
                    'station_id' => $this->station->id,
                    'sale_date' => $day->toDateString(),
                    'shift_label' => 'Daily',
                    'lub' => $lub,
                    'cash_amount' => $cash,
                    'pso_card_amount' => $pso,
                    'bank_amount' => $bank,
                    'udhar_amount' => $udharAmt,
                    'customer_id' => $customer->id,
                ]);
                // Page 3: Cash Book — roz ka kharcha.
                $this->invoke(DailySaleController::class, 'storeCashBookEntry', [
                    'station_id' => $this->station->id,
                    'entry_date' => $day->toDateString(),
                    'entries' => [['party_name' => $kharchay[$i][0], 'entry_type' => 'Expenses',
                        'debit' => 0, 'credit' => $kharchay[$i][1], 'description' => 'Daily Entry kharcha']],
                ]);

                // Sale journal poora cash mein post hota hai; split ke hisab
                // se PSO/Bank/Udhar reclass taake cash, bank aur customer
                // udhar teeno ka hisaab match kare.
                $payment = DailySalePayment::where('tenant_id', $this->tenant->id)
                    ->where('station_id', $this->station->id)
                    ->whereDate('sale_date', $day->toDateString())->latest('id')->first();

                if ($payment) {
                    $accounting->postByAccountCodes($this->tenant->id, $this->station->id, $day->toDateString(),
                        'Daily Entry payment split — PSO Card + Bank', '1020', '1010', $pso + $bank,
                        DailySalePayment::class, $payment->id, $this->owner->id);
                    $accounting->postByAccountCodes($this->tenant->id, $this->station->id, $day->toDateString(),
                        "Daily Entry udhar — {$customer->name}", '1100', '1010', $udharAmt,
                        DailySalePayment::class, $payment->id, $this->owner->id);

                    // Roz ka kharcha bhi P&L mein aye.
                    $kharcha = CashBookEntry::where('tenant_id', $this->tenant->id)
                        ->where('station_id', $this->station->id)
                        ->whereDate('entry_date', $day->toDateString())
                        ->where('party_name', $kharchay[$i][0])->latest('id')->first();
                    if ($kharcha) {
                        $accounting->postByAccountCodes($this->tenant->id, $this->station->id, $day->toDateString(),
                            "Daily Entry kharcha — {$kharchay[$i][0]}", '5020', '1010', (float) $kharchay[$i][1],
                            CashBookEntry::class, $kharcha->id, $this->owner->id);
                    }
                }
            });

            // --- Driver Trip: 1 roz, bank payment ---
            $diesel = $this->products['diesel'] ?? $this->products['petrol'] ?? null;
            if ($diesel) {
                $this->at($day, 11, fn () => $this->invoke(DriverTripController::class, 'store', [
                    'station_id' => $this->station->id,
                    'driver_id' => $this->drivers[$i]->id,
                    'trip_date' => $day->toDateString(),
                    'product_id' => $diesel->id,
                    'litres_issued' => $tripLitres[$i],
                    'unit_price' => (float) $diesel->fresh()->selling_price,
                    'trip_allowance' => (float) $this->drivers[$i]->default_allowance,
                    'payment_method' => 'bank_transfer',
                ]));
            }

            // --- Expense: 1 roz ---
            [$category, $title, $amount] = $expenses[$i];
            $this->at($day, 13, fn () => $this->invoke(FinanceController::class, 'storeExpense', [
                'account_id' => $this->accounts['cash']->id,
                'category' => $category,
                'title' => $title,
                'amount' => $amount,
                'expense_date' => $day->toDateString(),
            ]));

            // --- Shift + Daily Closing: cash hisaab match karke ---
            $cashSales = (float) DailySalePayment::where('tenant_id', $this->tenant->id)
                ->where('station_id', $this->station->id)->whereDate('sale_date', $day->toDateString())
                ->sum('cash_amount');
            $cashBookNet = (float) CashBookEntry::where('tenant_id', $this->tenant->id)
                ->where('station_id', $this->station->id)->whereDate('entry_date', $day->toDateString())
                ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')->value('net');
            $expenseTotal = (float) Expense::where('tenant_id', $this->tenant->id)
                ->where('station_id', $this->station->id)->whereDate('expense_date', $day->toDateString())
                ->sum('amount');
            $actualCash = round($openingCash + $cashSales + $cashBookNet - $expenseTotal, 2);

            Shift::firstOrCreate(
                [
                    'tenant_id' => $this->tenant->id,
                    'station_id' => $this->station->id,
                    'shift_label' => 'Day Shift',
                    'opened_at' => $day->copy()->setTime(7, 0),
                ],
                [
                    'user_id' => $this->owner->id,
                    'opening_cash' => $openingCash,
                    'closing_cash' => $actualCash,
                    'status' => 'closed',
                    'closed_at' => $day->copy()->setTime(22, 30),
                    'notes' => 'Client demo shift',
                ]
            );

            if (! DailyClosing::where('station_id', $this->station->id)->whereDate('closing_date', $day->toDateString())->exists()) {
                $this->at($day, 23, function () use ($day, $openingCash, $actualCash, $i) {
                    $this->invoke(ShiftClosingController::class, 'storeClosing', [
                        'station_id' => $this->station->id,
                        'closing_date' => $day->toDateString(),
                        'opening_cash' => $openingCash,
                        'actual_cash' => $actualCash,
                        'notes' => 'Client demo daily closing',
                    ]);

                    // Pehle 2 din approved, aaj ka pending — page par dono halat nazar ayen.
                    if ($i < 2) {
                        $closing = DailyClosing::where('station_id', $this->station->id)
                            ->whereDate('closing_date', $day->toDateString())->firstOrFail();
                        $this->invoke(ShiftClosingController::class, 'approveClosing', [], $closing);
                    }
                });
            }

            $openingCash = $actualCash;
        }
    }

    private function finishUp(AccountingService $accounting): void
    {
        $today = Carbon::today();

        // --- Customer payments: 3 (har customer ek) ---
        $payments = [40000, 35000, 25000];
        foreach ($this->customers as $i => $customer) {
            $balance = (float) $customer->fresh()->balance;
            $amount = min($payments[$i], $balance);
            if ($amount > 0) {
                $this->at($today, 16, fn () => $this->invoke(CustomerController::class, 'receivePayment', [
                    'customer_id' => $customer->id,
                    'account_id' => $this->accounts['bank']->id,
                    'amount' => $amount,
                    'reference_no' => 'DEMO-CLIENT-PAY-'.($i + 1),
                ]));
            }
        }

        // --- Supplier payments: 3 (har supplier ek, bank se) ---
        foreach ($this->suppliers as $i => $supplier) {
            $balance = (float) $supplier->fresh()->balance;
            $amount = min(100000, $balance);
            if ($amount > 0) {
                $this->at($today, 15, fn () => $this->invoke(PurchaseController::class, 'paySupplier', [
                    'supplier_id' => $supplier->id,
                    'account_id' => $this->accounts['bank']->id,
                    'amount' => $amount,
                    'reference_no' => 'DEMO-CLIENT-SUP-'.($i + 1),
                ]));
            }
        }

        // --- Tank dip readings: 3, measured = book (stock change nahi) ---
        $dipMm = [1450, 1380, 900];
        foreach (array_values($this->tanks) as $i => $tank) {
            if ($i >= 3) {
                break;
            }
            $this->at($today, 20, fn () => $this->invoke(TankController::class, 'recordDip', [
                'tank_id' => $tank->id,
                'dip_mm' => $dipMm[$i],
                'measured_stock' => (float) $tank->fresh()->current_stock,
                'reconcile_stock' => false,
                'notes' => 'Client demo dip reading',
            ]));
        }

        $this->trueUpInventory($accounting);
    }

    /** COGS rounding ka chhota farq equity se true-up, Balance Sheet exact rahe. */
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
            'Client demo inventory rounding adjustment',
            $debit, $credit, abs($diff), 'demo_client_3_trueup', null, $this->owner->id
        );
    }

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
     * Controller action bilkul UI ki tarah chalao (wahi validation,
     * stock/balance/journal logic). Block ho to saaf error do.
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
                    "Demo entry ruk gayi ({$controller}@{$method}): ".($modal['title'] ?? 'blocked')
                    .' — '.($modal['message'] ?? '')
                );
            }

            if ($errors && $errors->any()) {
                throw new RuntimeException(
                    "Demo entry validation fail ({$controller}@{$method}): ".implode(' ', $errors->all())
                );
            }
        }
    }

    private function printSummary(): void
    {
        $tenantId = $this->tenant->id;
        $stationId = Station::where('tenant_id', $tenantId)->orderBy('id')->value('id');

        $counts = [
            'Products' => Product::where('tenant_id', $tenantId)->count(),
            'Tanks' => FuelTank::where('tenant_id', $tenantId)->count(),
            'Nozzles' => Nozzle::where('tenant_id', $tenantId)->count(),
            'Customers' => Customer::where('tenant_id', $tenantId)->count(),
            'Customer Payments' => \App\Models\CustomerPayment::where('tenant_id', $tenantId)->count(),
            'Suppliers' => Supplier::where('tenant_id', $tenantId)->count(),
            'Purchases' => Purchase::where('tenant_id', $tenantId)->count(),
            'Supplier Payments' => \App\Models\SupplierPayment::where('tenant_id', $tenantId)->count(),
            'Daily Entry (din)' => DailySalePayment::where('tenant_id', $tenantId)->count(),
            'Meter Readings' => \App\Models\MeterReading::where('tenant_id', $tenantId)->count(),
            'Sales' => Sale::where('tenant_id', $tenantId)->count(),
            'Expenses' => Expense::where('tenant_id', $tenantId)->count(),
            'Cash Book Kharchay' => CashBookEntry::where('tenant_id', $tenantId)->count(),
            'Drivers' => Driver::where('tenant_id', $tenantId)->count(),
            'Trips' => DriverTrip::where('tenant_id', $tenantId)->count(),
            'Employees (users)' => User::where('tenant_id', $tenantId)->count(),
            'Finance Accounts' => FinancialAccount::where('tenant_id', $tenantId)->count(),
            'Shifts' => Shift::where('tenant_id', $tenantId)->count(),
            'Daily Closings' => DailyClosing::where('tenant_id', $tenantId)->count(),
            'Tank Dip Readings' => \App\Models\TankDipReading::where('tenant_id', $tenantId)->count(),
        ];

        $this->info("Har page ki entries — {$this->tenant->name}:");
        $this->table(['Page / Item', 'Count'], collect($counts)->map(fn ($c, $k) => [$k, $c])->values()->all());

        foreach (Product::where('tenant_id', $tenantId)->orderBy('id')->get() as $product) {
            $this->line("  {$product->name}: stock ".number_format((float) $product->current_stock, 2)." {$product->unit}"
                .' | rate Rs. '.number_format((float) $product->selling_price, 2));
        }
        foreach (Customer::where('tenant_id', $tenantId)->orderBy('id')->get() as $customer) {
            $this->line("  Udhar {$customer->name}: Rs. ".number_format((float) $customer->balance, 2));
        }
        if ($stationId) {
            $this->line('  Daily Record aaj ka: /daily-entries-record?date='.now()->toDateString());
        }
    }
}
