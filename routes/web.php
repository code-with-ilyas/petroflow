<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SuperAdminDashboardController;
use App\Http\Controllers\Admin\TenantManagementController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DailySaleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispenserController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\DriverTripController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FaviconController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ShiftClosingController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\StockLedgerController;
use App\Http\Controllers\TankController;
use App\Http\Controllers\TenantSiteSettingController;
use App\Models\Expense;
use App\Models\FuelTank;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Station;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/favicon-circle', FaviconController::class)->name('favicon.circle');

Route::get('/', function (Request $request) {
    $clientSlug = $request->query('client');
    $brandTenantId = null;

    if ($clientSlug) {
        $brandTenantId = Tenant::where('slug', $clientSlug)->value('id');
    } elseif ($request->user() && $request->user()->tenant_id) {
        $brandTenantId = $request->user()->tenant_id;
    }

    $site = $brandTenantId ? SiteSetting::allAsMap($brandTenantId) : [];

    // Phase 1 privacy: live figures are only for a logged-in user of
    // that same tenant. Guests (including ?client=<slug>) see branding
    // and generic content only — never sales/profit/stock numbers.
    $viewer = $request->user();
    $showLiveStats = $viewer && $viewer->tenant_id
        && $brandTenantId && (int) $viewer->tenant_id === (int) $brandTenantId;

    if (! $showLiveStats) {
        $liveStats = [
            'total_sales' => 0, 'today_sales' => 0, 'cng_sales' => 0,
            'total_purchases' => 0, 'net_profit' => 0, 'stations_count' => 0,
            'petrol' => ['stock' => 0, 'pct' => 0],
            'diesel' => ['stock' => 0, 'pct' => 0],
            'cng' => ['stock' => 0, 'pct' => 0],
        ];

        return view('home', compact('site', 'brandTenantId', 'liveStats', 'showLiveStats'));
    }

    $salesQuery = Sale::where('status', 'completed')
        ->when($brandTenantId, fn ($q) => $q->where('tenant_id', $brandTenantId));

    $totalSales = (float) (clone $salesQuery)->sum('total_amount');
    $todaySales = (float) (clone $salesQuery)->whereDate('sold_at', today())->sum('total_amount');
    $cngSales = (float) (clone $salesQuery)
        ->whereHas('product', fn ($q) => $q->where('category', 'cng'))
        ->sum('total_amount');

    $totalPurchases = (float) Purchase::where('status', 'completed')
        ->when($brandTenantId, fn ($q) => $q->where('tenant_id', $brandTenantId))
        ->sum('total_amount');

    $totalExpenses = (float) Expense::when($brandTenantId, fn ($q) => $q->where('tenant_id', $brandTenantId))
        ->sum('amount');

    $netProfit = $totalSales - $totalPurchases - $totalExpenses;

    $tanks = FuelTank::with('product')
        ->when($brandTenantId, fn ($q) => $q->where('tenant_id', $brandTenantId))
        ->get();

    $calcStock = function (string $category) use ($tanks): array {
        $filtered = $tanks->filter(fn ($t) => $t->product && $t->product->category === $category);
        $stock = (float) $filtered->sum('current_stock');
        $cap = (float) $filtered->sum('capacity');
        $pct = $cap > 0 ? (int) min(100, max(0, round(($stock / $cap) * 100))) : 0;

        return ['stock' => $stock, 'pct' => $pct];
    };

    $activeStationsCount = Station::where('is_active', true)
        ->when($brandTenantId, fn ($q) => $q->where('tenant_id', $brandTenantId))
        ->count();

    $liveStats = [
        'total_sales' => $totalSales,
        'today_sales' => $todaySales,
        'cng_sales' => $cngSales,
        'total_purchases' => $totalPurchases,
        'net_profit' => $netProfit,
        'stations_count' => $activeStationsCount,
        'petrol' => $calcStock('petrol'),
        'diesel' => $calcStock('diesel'),
        'cng' => $calcStock('cng'),
    ];

    return view('home', compact('site', 'brandTenantId', 'liveStats', 'showLiveStats'));
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    // Phase 4 (4.3): forgot password (throttled, generic response)
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')->name('password.update');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// User Profile & Password (All authenticated users)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Phase 4 (4.6): notification bell
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Phase 4 (4.4): backup & restore (Super Admin full; Owner tenant backup)
    Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
    Route::get('/backup/download', [BackupController::class, 'download'])->name('backup.download');
    Route::get('/backup/server/{name}', [BackupController::class, 'downloadServerBackup'])->name('backup.server');
    Route::post('/backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
});

// Super Admin Routes
Route::middleware(['auth', 'role:Super Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tenants', [TenantManagementController::class, 'index'])->name('tenants.index');
        Route::get('/tenants/create', [TenantManagementController::class, 'create'])->name('tenants.create');
        Route::post('/tenants', [TenantManagementController::class, 'store'])->name('tenants.store');
        Route::post('/tenants/{tenant}/toggle', [TenantManagementController::class, 'toggleStatus'])->name('tenants.toggle');
        Route::post('/tenants/{tenant}/limit', [TenantManagementController::class, 'updateLimit'])->name('tenants.limit');
        Route::post('/tenants/{tenant}/renew', [TenantManagementController::class, 'renewSubscription'])->name('tenants.renew');
        Route::post('/tenants/{tenant}/types', [TenantManagementController::class, 'updateTypes'])->name('tenants.types');
        Route::post('/tenants/{tenant}/stations', [TenantManagementController::class, 'storeStation'])->name('tenants.stations.store');
        Route::delete('/tenants/{tenant}', [TenantManagementController::class, 'destroy'])->name('tenants.destroy');
        Route::get('/backup', [SuperAdminDashboardController::class, 'downloadBackup'])->name('backup');
        Route::get('/settings', [SiteSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SiteSettingController::class, 'update'])->name('settings.update');
        Route::get('/themes', [ThemeController::class, 'index'])->name('themes.index');
        Route::post('/themes', [ThemeController::class, 'update'])->name('themes.update');
        Route::post('/themes/reset', [ThemeController::class, 'reset'])->name('themes.reset');
    });

// Tenant Owner & Station Staff Routes (Protected by Tenant, Station, and Spatie Permission middleware)
Route::middleware(['auth', 'tenant.active', 'station.access'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/stations/switch', [StationController::class, 'switchStation'])->name('stations.switch');

    // Products & Tanks
    Route::get('/products', [ProductController::class, 'index'])->middleware('permission:stock.view')->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->middleware('permission:stock.manage')->name('products.create');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:stock.manage')->name('products.edit');
    Route::post('/products', [ProductController::class, 'store'])->middleware('permission:stock.manage')->name('products.store');
    Route::post('/products/{product}/price', [ProductController::class, 'updatePrice'])->middleware('permission:stock.manage')->name('products.price');
    Route::post('/products/{product}/update', [ProductController::class, 'update'])->middleware('permission:stock.manage')->name('products.update');
    Route::post('/products/{product}/toggle', [ProductController::class, 'toggleStatus'])->middleware('permission:stock.manage')->name('products.toggle');

    Route::get('/tanks', [TankController::class, 'index'])->middleware('permission:stock.view')->name('tanks.index');
    Route::get('/tanks/create', [TankController::class, 'create'])->middleware('permission:stock.manage')->name('tanks.create');
    Route::get('/tanks/dip/create', [TankController::class, 'createDip'])->middleware('permission:stock.manage')->name('tanks.dip.create');
    Route::get('/tanks/{tank}/edit', [TankController::class, 'edit'])->middleware('permission:stock.manage')->name('tanks.edit');
    Route::post('/tanks', [TankController::class, 'store'])->middleware('permission:stock.manage')->name('tanks.store');
    Route::post('/tanks/dip', [TankController::class, 'recordDip'])->middleware('permission:stock.manage')->name('tanks.dip');
    Route::post('/tanks/{tank}/update', [TankController::class, 'update'])->middleware('permission:stock.manage')->name('tanks.update');
    Route::post('/tanks/{tank}/toggle', [TankController::class, 'toggleStatus'])->middleware('permission:stock.manage')->name('tanks.toggle');

    // Dispensers & Nozzles (Phase 2)
    Route::get('/dispensers', [DispenserController::class, 'index'])->middleware('permission:stock.view')->name('dispensers.index');
    Route::get('/dispensers/create', [DispenserController::class, 'create'])->middleware('permission:stock.manage')->name('dispensers.create');
    Route::get('/dispensers/{dispenser}/edit', [DispenserController::class, 'edit'])->middleware('permission:stock.manage')->name('dispensers.edit');
    Route::get('/nozzles/create', [DispenserController::class, 'createNozzle'])->middleware('permission:stock.manage')->name('nozzles.create');
    Route::get('/nozzles/{nozzle}/edit', [DispenserController::class, 'editNozzle'])->middleware('permission:stock.manage')->name('nozzles.edit');
    Route::post('/dispensers', [DispenserController::class, 'storeDispenser'])->middleware('permission:stock.manage')->name('dispensers.store');
    Route::post('/dispensers/{dispenser}/update', [DispenserController::class, 'updateDispenser'])->middleware('permission:stock.manage')->name('dispensers.update');
    Route::post('/dispensers/{dispenser}/toggle', [DispenserController::class, 'toggleDispenser'])->middleware('permission:stock.manage')->name('dispensers.toggle');
    Route::post('/dispensers/{dispenser}/delete', [DispenserController::class, 'destroyDispenser'])->middleware('permission:stock.manage')->name('dispensers.destroy');
    Route::post('/nozzles', [DispenserController::class, 'storeNozzle'])->middleware('permission:stock.manage')->name('nozzles.store');
    Route::post('/nozzles/{nozzle}/update', [DispenserController::class, 'updateNozzle'])->middleware('permission:stock.manage')->name('nozzles.update');
    Route::post('/nozzles/{nozzle}/toggle', [DispenserController::class, 'toggleNozzle'])->middleware('permission:stock.manage')->name('nozzles.toggle');
    Route::post('/nozzles/{nozzle}/delete', [DispenserController::class, 'destroyNozzle'])->middleware('permission:stock.manage')->name('nozzles.destroy');

    // Meters, CNG & Sales
    Route::get('/meters', [MeterReadingController::class, 'index'])->middleware('permission:sales.view')->name('meters.index');
    Route::get('/meters/create', [MeterReadingController::class, 'create'])->middleware('permission:sales.create')->name('meters.create');
    Route::get('/meters/cng/create', [MeterReadingController::class, 'createCng'])->middleware('permission:sales.create')->name('meters.cng.create');
    Route::post('/meters/reading', [MeterReadingController::class, 'storeReading'])->middleware('permission:sales.create')->name('meters.reading');
    Route::get('/nozzle-entry', [MeterReadingController::class, 'nozzleEntry'])->middleware('permission:sales.view')->name('nozzle-entry.index');
    Route::post('/nozzle-entry', [MeterReadingController::class, 'storeNozzleEntry'])->middleware('permission:sales.create')->name('nozzle-entry.store');
    Route::post('/nozzle-entry/mode', [MeterReadingController::class, 'updateNozzleMode'])->middleware('permission:sales.create')->name('nozzle-entry.mode');
    Route::post('/nozzle-entry/add-nozzle', [MeterReadingController::class, 'addNozzle'])->middleware('permission:stock.manage')->name('nozzle-entry.add');
    Route::post('/nozzle-entry/setup', [MeterReadingController::class, 'setupNozzles'])->middleware('permission:stock.manage')->name('nozzle-entry.setup');
    Route::post('/nozzle-entry/add-hobc-nozzle', [MeterReadingController::class, 'addHobcNozzle'])->middleware('permission:stock.manage')->name('nozzle-entry.add-hobc');
    Route::post('/meters/cng', [MeterReadingController::class, 'storeCngReading'])->middleware('permission:sales.create')->name('meters.cng');

    // Daily Sale Flow Step 2 + 3 (POS / Sales & Billing removed)
    Route::get('/cash-sale', [DailySaleController::class, 'cashSale'])->middleware('permission:sales.view')->name('cash-sale.index');
    Route::post('/cash-sale', [DailySaleController::class, 'storeCashSale'])->middleware('permission:sales.create')->name('cash-sale.store');
    Route::get('/cash-book', [DailySaleController::class, 'cashBook'])->middleware('permission:sales.view')->name('cash-book.index');
    Route::post('/cash-book', [DailySaleController::class, 'storeCashBookEntry'])->middleware('permission:sales.create')->name('cash-book.store');
    Route::get('/daily-entries-record', [DailySaleController::class, 'dailyEntriesRecord'])->middleware('permission:sales.view')->name('daily-entries-record.index');
    Route::get('/daily-entries-record/print', [DailySaleController::class, 'dailyEntriesRecordPrint'])->middleware('permission:sales.view')->name('daily-entries-record.print');
    Route::get('/cash-book-records', fn () => redirect()->route('daily-entries-record.index'))->middleware('permission:sales.view')->name('cash-book.records');
    Route::delete('/cash-book/{entry}', [DailySaleController::class, 'destroyCashBookEntry'])->middleware('permission:sales.create')->name('cash-book.destroy');
    Route::get('/cash-book-entry-names', [DailySaleController::class, 'entryNames'])->middleware('permission:sales.view')->name('cash-book-entry-names.index');
    Route::get('/cash-book-entry-names/create', [DailySaleController::class, 'createEntryName'])->middleware('permission:sales.create')->name('cash-book-entry-names.create');
    Route::get('/cash-book-entry-names/{entryName}/edit', [DailySaleController::class, 'editEntryName'])->middleware('permission:sales.create')->name('cash-book-entry-names.edit');
    Route::post('/cash-book-entry-names', [DailySaleController::class, 'storeEntryName'])->middleware('permission:sales.create')->name('cash-book-entry-names.store');
    Route::post('/cash-book-entry-names/{entryName}/update', [DailySaleController::class, 'updateEntryName'])->middleware('permission:sales.create')->name('cash-book-entry-names.update');
    Route::post('/cash-book-entry-names/{entryName}/toggle', [DailySaleController::class, 'toggleEntryName'])->middleware('permission:sales.create')->name('cash-book-entry-names.toggle');
    Route::delete('/cash-book-entry-names/{entryName}', [DailySaleController::class, 'destroyEntryName'])->middleware('permission:sales.create')->name('cash-book-entry-names.destroy');
    // Purana POS link ab daily flow par jata hai.
    Route::get('/sales', fn () => redirect()->route('nozzle-entry.index'))->name('sales.index');
    Route::post('/sales', [SaleController::class, 'store'])->middleware('permission:sales.create')->name('sales.store'); // internal only, koi POS page/link nahi
    Route::post('/sales/{sale}/reverse', [SaleController::class, 'reverse'])->middleware('permission:sales.reverse')->name('sales.reverse');
    Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->middleware('permission:sales.view')->name('sales.receipt');

    // Drivers & Driver Trips
    Route::get('/drivers', [DriverController::class, 'index'])->middleware('permission:sales.view')->name('drivers.index');
    Route::get('/drivers/create', [DriverController::class, 'create'])->middleware('permission:sales.create')->name('drivers.create');
    Route::post('/drivers', [DriverController::class, 'store'])->middleware('permission:sales.create')->name('drivers.store');
    Route::get('/drivers/{driver}/edit', [DriverController::class, 'edit'])->middleware('permission:sales.create')->name('drivers.edit');
    Route::post('/drivers/{driver}/update', [DriverController::class, 'update'])->middleware('permission:sales.create')->name('drivers.update');
    Route::post('/drivers/{driver}/toggle', [DriverController::class, 'toggleStatus'])->middleware('permission:sales.create')->name('drivers.toggle');

    Route::get('/trips', [DriverTripController::class, 'index'])->middleware('permission:sales.view')->name('trips.index');
    Route::get('/trips/create', [DriverTripController::class, 'create'])->middleware('permission:sales.create')->name('trips.create');
    Route::post('/trips', [DriverTripController::class, 'store'])->middleware('permission:sales.create')->name('trips.store');
    Route::post('/trips/{trip}/status', [DriverTripController::class, 'updateStatus'])->middleware('permission:sales.create')->name('trips.status');
    Route::get('/trips/{trip}/print', [DriverTripController::class, 'printSlip'])->middleware('permission:sales.view')->name('trips.print');

    // Purchases & Customers
    Route::get('/purchases', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->middleware('permission:purchases.create')->name('purchases.create');
    Route::get('/purchases/suppliers/create', [PurchaseController::class, 'createSupplier'])->middleware('permission:purchases.create')->name('purchases.suppliers.create');
    Route::get('/purchases/pay/create', [PurchaseController::class, 'createSupplierPayment'])->middleware('permission:purchases.create')->name('purchases.pay.create');
    Route::get('/purchases/returns/create', [PurchaseController::class, 'createPurchaseReturn'])->middleware('permission:purchases.create')->name('purchases.returns.create');
    Route::post('/purchases/suppliers', [PurchaseController::class, 'storeSupplier'])->middleware('permission:purchases.create')->name('purchases.suppliers.store');
    Route::post('/purchases', [PurchaseController::class, 'storePurchase'])->middleware('permission:purchases.create')->name('purchases.store');
    Route::post('/purchases/pay', [PurchaseController::class, 'paySupplier'])->middleware('permission:purchases.create')->name('purchases.pay');
    Route::post('/purchases/returns', [PurchaseController::class, 'storeReturn'])->middleware('permission:purchases.create')->name('purchases.returns.store');
    Route::get('/purchases/returns/{return}/print', [PurchaseController::class, 'printReturn'])->middleware('permission:purchases.view')->name('purchases.returns.print');

    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:sales.view')->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('permission:sales.create')->name('customers.create');
    Route::get('/customers/pay/create', [CustomerController::class, 'createCustomerPayment'])->middleware('permission:sales.create')->name('customers.pay.create');
    Route::get('/customers/print', [CustomerController::class, 'printLedger'])->middleware('permission:sales.view')->name('customers.print');
    Route::get('/customers/export-xlsx', [CustomerController::class, 'exportExcel'])->middleware('permission:sales.view')->name('customers.export-xlsx');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:sales.create')->name('customers.store');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:sales.create')->name('customers.edit');
    Route::post('/customers/{customer}/update', [CustomerController::class, 'update'])->middleware('permission:sales.create')->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:sales.create')->name('customers.destroy');
    Route::post('/customers/pay', [CustomerController::class, 'receivePayment'])->middleware('permission:sales.create')->name('customers.pay');
    Route::post('/customers/{customer}/limit', [CustomerController::class, 'updateLimit'])->middleware('permission:sales.create')->name('customers.limit');
    Route::post('/customers/{customer}/email-statement', [CustomerController::class, 'sendUdharEmail'])->middleware('permission:sales.view')->name('customers.email');

    // Finance & Expenses
    Route::get('/finance', [FinanceController::class, 'index'])->middleware('permission:expenses.view')->name('finance.index');
    Route::get('/finance/accounts/create', [FinanceController::class, 'createAccount'])->middleware('permission:expenses.manage')->name('finance.accounts.create');
    Route::get('/finance/transfer/create', [FinanceController::class, 'createTransfer'])->middleware('permission:expenses.manage')->name('finance.transfer.create');
    Route::get('/expenses', [FinanceController::class, 'expensesIndex'])->middleware('permission:expenses.view')->name('expenses.index');
    Route::get('/expenses/create', [FinanceController::class, 'createExpense'])->middleware('permission:expenses.manage')->name('expenses.create');
    Route::post('/finance/accounts', [FinanceController::class, 'storeAccount'])->middleware('permission:expenses.manage')->name('finance.accounts.store');
    Route::post('/finance/expenses', [FinanceController::class, 'storeExpense'])->middleware('permission:expenses.manage')->name('finance.expenses.store');
    Route::post('/finance/transfer', [FinanceController::class, 'transferFunds'])->middleware('permission:expenses.manage')->name('finance.transfer');

    // Employees, Roles & Closings
    Route::get('/employees', [EmployeeController::class, 'index'])->middleware('permission:employees.view')->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->middleware('permission:employees.manage')->name('employees.create');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->middleware('permission:employees.manage')->name('employees.edit');
    Route::get('/employees/roles/create', [EmployeeController::class, 'createRole'])->middleware('permission:employees.manage')->name('employees.roles.create');
    Route::get('/employees/roles/{role}/edit', [EmployeeController::class, 'editRole'])->middleware('permission:employees.manage')->name('employees.roles.edit');
    Route::post('/employees', [EmployeeController::class, 'store'])->middleware('permission:employees.manage')->name('employees.store');
    Route::post('/employees/{employee}/update', [EmployeeController::class, 'updateEmployee'])->middleware('permission:employees.manage')->name('employees.update');
    Route::post('/employees/{employee}/toggle', [EmployeeController::class, 'toggleStatus'])->middleware('permission:employees.manage')->name('employees.toggle');
    Route::post('/employees/roles', [EmployeeController::class, 'storeRole'])->middleware('permission:employees.manage')->name('employees.roles.store');
    Route::post('/employees/roles/{role}/permissions', [EmployeeController::class, 'updateRolePermissions'])->middleware('permission:employees.manage')->name('employees.roles.permissions');
    Route::delete('/employees/roles/{role}', [EmployeeController::class, 'destroyRole'])->middleware('permission:employees.manage')->name('employees.roles.destroy');

    Route::get('/closings', [ShiftClosingController::class, 'index'])->middleware('permission:daily_closing.view')->name('closings.index');
    Route::get('/closings/shifts/create', [ShiftClosingController::class, 'createShift'])->middleware('permission:daily_closing.view')->name('closings.shifts.create');
    Route::get('/closings/create', [ShiftClosingController::class, 'createClosing'])->middleware('permission:daily_closing.view')->name('closings.create');
    Route::post('/closings/shifts', [ShiftClosingController::class, 'openShift'])->middleware('permission:daily_closing.view')->name('closings.shifts.open');
    Route::post('/closings/shifts/{shift}/close', [ShiftClosingController::class, 'closeShift'])->middleware('permission:daily_closing.view')->name('closings.shifts.close');
    Route::post('/closings', [ShiftClosingController::class, 'storeClosing'])->middleware('permission:daily_closing.view')->name('closings.store');
    Route::post('/closings/{closing}/approve', [ShiftClosingController::class, 'approveClosing'])->middleware('permission:daily_closing.approve')->name('closings.approve');

    // Accounting & Reports
    Route::get('/accounting', [AccountingController::class, 'index'])->middleware('permission:accounting.view')->name('accounting.index');
    Route::get('/accounting/entries/create', [AccountingController::class, 'createEntry'])->middleware('permission:accounting.manage')->name('accounting.entries.create');
    Route::post('/accounting/entries', [AccountingController::class, 'storeEntry'])->middleware('permission:accounting.manage')->name('accounting.entries.store');
    Route::post('/accounting/entries/{entry}/reverse', [AccountingController::class, 'reverseEntry'])->middleware('permission:accounting.manage')->name('accounting.entries.reverse');
    Route::get('/accounting/profit-loss', [AccountingController::class, 'profitAndLoss'])->middleware('permission:accounting.view')->name('accounting.profit-loss');
    Route::get('/accounting/profit-loss/print', [AccountingController::class, 'printProfitAndLoss'])->middleware('permission:accounting.view')->name('accounting.profit-loss.print');
    Route::get('/accounting/profit-loss/csv', [AccountingController::class, 'exportProfitAndLossCsv'])->middleware('permission:accounting.view')->name('accounting.profit-loss.csv');
    Route::get('/accounting/profit-loss/pdf', [AccountingController::class, 'exportProfitAndLossPdf'])->middleware('permission:accounting.view')->name('accounting.profit-loss.pdf');
    Route::get('/accounting/balance-sheet', [AccountingController::class, 'balanceSheet'])->middleware('permission:accounting.view')->name('accounting.balance-sheet');
    Route::get('/accounting/balance-sheet/print', [AccountingController::class, 'printBalanceSheet'])->middleware('permission:accounting.view')->name('accounting.balance-sheet.print');
    Route::get('/accounting/balance-sheet/pdf', [AccountingController::class, 'exportBalanceSheetPdf'])->middleware('permission:accounting.view')->name('accounting.balance-sheet.pdf');
    Route::get('/accounting/profit-loss/xlsx', [AccountingController::class, 'exportProfitAndLossExcel'])->middleware('permission:accounting.view')->name('accounting.profit-loss.xlsx');
    Route::get('/accounting/balance-sheet/xlsx', [AccountingController::class, 'exportBalanceSheetExcel'])->middleware('permission:accounting.view')->name('accounting.balance-sheet.xlsx');

    // Phase 3: stock movement ledger + audit trail
    Route::get('/stock-ledger', [StockLedgerController::class, 'index'])->middleware('permission:stock.view')->name('stock-ledger.index');
    Route::get('/stock-ledger/print', [StockLedgerController::class, 'printLedger'])->middleware('permission:stock.view')->name('stock-ledger.print');
    Route::get('/stock-ledger/csv', [StockLedgerController::class, 'exportCsv'])->middleware('permission:stock.view')->name('stock-ledger.csv');
    Route::get('/stock-ledger/pdf', [StockLedgerController::class, 'exportPdf'])->middleware('permission:stock.view')->name('stock-ledger.pdf');
    Route::get('/stock-ledger/xlsx', [StockLedgerController::class, 'exportExcel'])->middleware('permission:stock.view')->name('stock-ledger.xlsx');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');

    Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'printReport'])->middleware('permission:reports.view')->name('reports.print');
    Route::get('/reports/stock', [ReportController::class, 'stockReport'])->middleware('permission:reports.view')->name('reports.stock');
    Route::post('/reports/stock/snapshot', [ReportController::class, 'generateStockSnapshot'])->middleware('permission:reports.view')->name('reports.stock.snapshot');
    Route::get('/reports/stock/print', [ReportController::class, 'printStockReport'])->middleware('permission:reports.view')->name('reports.stock.print');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->middleware('permission:reports.export')->name('reports.export');
    Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->middleware('permission:reports.export')->name('reports.pdf');
    Route::get('/reports/export-xlsx', [ReportController::class, 'exportExcel'])->middleware('permission:reports.export')->name('reports.export-xlsx');

    // Tenant Site Settings (client-managed branding inside their own account)
    Route::get('/site-settings', [TenantSiteSettingController::class, 'index'])->middleware('permission:settings.manage')->name('site-settings.index');
    Route::post('/site-settings', [TenantSiteSettingController::class, 'update'])->middleware('permission:settings.manage')->name('site-settings.update');
});
