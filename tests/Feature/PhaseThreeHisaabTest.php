<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\FinancialReportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 3 — Hisaab Pakka:
 * 3.1 stock ledger, 3.2 weighted-average COGS, 3.3 P&L,
 * 3.4 Balance Sheet, 3.5 audit trail. Runs on the demo seed.
 */
class PhaseThreeHisaabTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'single@pso-erp.com')->firstOrFail();
    }

    private function petrol(User $owner): Product
    {
        return Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'petrol')->firstOrFail();
    }

    private function ledgerBalance(int $productId): float
    {
        return (float) StockMovement::where('product_id', $productId)
            ->selectRaw('COALESCE(SUM(qty_in) - SUM(qty_out), 0) as bal')
            ->value('bal');
    }

    // 3.1 Stock ledger ----------------------------------------------

    public function test_opening_backfill_ledger_balance_equals_stock(): void
    {
        $owner = $this->owner();

        foreach (Product::where('tenant_id', $owner->tenant_id)->get() as $product) {
            $this->assertEqualsWithDelta(
                (float) $product->current_stock,
                $this->ledgerBalance($product->id),
                0.01,
                "Ledger balance must equal stock for {$product->name}"
            );
        }

        foreach (FuelTank::where('tenant_id', $owner->tenant_id)->get() as $tank) {
            $tankBalance = (float) StockMovement::where('tank_id', $tank->id)
                ->selectRaw('COALESCE(SUM(tank_qty_in) - SUM(tank_qty_out), 0) as bal')
                ->value('bal');
            $this->assertEqualsWithDelta((float) $tank->current_stock, $tankBalance, 0.01);
        }
    }

    public function test_mixed_operations_keep_ledger_equal_to_stock(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $petrol = $this->petrol($owner);
        $supplier = Supplier::where('tenant_id', $owner->tenant_id)->firstOrFail();

        // Purchase in
        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $petrol->id,
            'quantity' => 1000,
            'rate' => 260,
            'paid_amount' => 0,
        ])->assertRedirect();

        // Sale out
        $this->post(route('sales.store'), [
            'product_id' => $petrol->id,
            'quantity' => 100,
            'unit_price' => 268,
            'payment_method' => 'cash',
        ])->assertRedirect();

        // Reverse that sale (stock back in)
        $sale = Sale::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
        $this->post(route('sales.reverse', $sale), [
            'reversal_reason' => 'Test reversal',
        ])->assertRedirect();

        // Dip reconcile (shortage)
        $tank = FuelTank::where('product_id', $petrol->id)->firstOrFail();
        $measured = (float) $tank->fresh()->current_stock - 25;
        $this->post(route('tanks.dip'), [
            'tank_id' => $tank->id,
            'measured_stock' => $measured,
            'reconcile_stock' => 1,
        ])->assertRedirect();

        $petrol->refresh();
        $tank->refresh();

        $this->assertEqualsWithDelta((float) $petrol->current_stock, $this->ledgerBalance($petrol->id), 0.01);

        $tankBalance = (float) StockMovement::where('tank_id', $tank->id)
            ->selectRaw('COALESCE(SUM(tank_qty_in) - SUM(tank_qty_out), 0) as bal')
            ->value('bal');
        $this->assertEqualsWithDelta((float) $tank->current_stock, $tankBalance, 0.01);

        // Movement types recorded
        foreach (['purchase', 'sale', 'sale_reversal', 'dip_adjustment'] as $type) {
            $this->assertTrue(
                StockMovement::where('product_id', $petrol->id)->where('movement_type', $type)->exists(),
                "Missing {$type} movement"
            );
        }

        // Ledger page opens with balance check
        $this->get(route('stock-ledger.index'))
            ->assertOk()
            ->assertSee('Stock Ledger')
            ->assertSee('matches stock');
    }

    // 3.2 Weighted-average COGS --------------------------------------

    public function test_weighted_average_cost_and_cogs_journal(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        // Fresh product: 100 units @ Rs. 100 opening.
        $station = $petrolStation = $this->petrol($owner)->station;
        $this->post(route('products.store'), [
            'station_id' => $station->id,
            'name' => 'Test Lubricant Phase3',
            'category' => 'lubricant',
            'unit' => 'Bottle',
            'purchase_price' => 100,
            'selling_price' => 150,
            'current_stock' => 100,
        ])->assertRedirect();

        $product = Product::where('name', 'Test Lubricant Phase3')->firstOrFail();
        $supplier = Supplier::where('tenant_id', $owner->tenant_id)->firstOrFail();

        // Purchase 100 more @ Rs. 200 → weighted average = 150.
        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $product->id,
            'quantity' => 100,
            'rate' => 200,
            'paid_amount' => 0,
        ])->assertRedirect();

        $product->refresh();
        $this->assertEqualsWithDelta(150.0, (float) $product->average_cost, 0.01);
        $this->assertEqualsWithDelta(200.0, (float) $product->current_stock, 0.01);

        $accounting = app(AccountingService::class);
        $cogsBefore = $accounting->accountBalance($owner->tenant_id, '5010');
        $inventoryBefore = $accounting->accountBalance($owner->tenant_id, '1200');

        // Sell 10 @ 150 → COGS = 10 × 150 = 1,500.
        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_price' => 150,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $this->assertEqualsWithDelta(1500.0, $accounting->accountBalance($owner->tenant_id, '5010') - $cogsBefore, 0.01);
        $this->assertEqualsWithDelta(-1500.0, $accounting->accountBalance($owner->tenant_id, '1200') - $inventoryBefore, 0.01);

        // Reversal reverses COGS too.
        $sale = Sale::where('product_id', $product->id)->latest('id')->firstOrFail();
        $this->post(route('sales.reverse', $sale), [
            'reversal_reason' => 'COGS reversal test',
        ])->assertRedirect();

        $this->assertEqualsWithDelta(0.0, $accounting->accountBalance($owner->tenant_id, '5010') - $cogsBefore, 0.01);
        $this->assertEqualsWithDelta(200.0, (float) $product->fresh()->current_stock, 0.01);
        $this->assertEqualsWithDelta(200.0, $this->ledgerBalance($product->id), 0.01);
    }

    // 3.3 Profit & Loss ----------------------------------------------

    public function test_profit_and_loss_reconciles_with_journals(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $petrol = $this->petrol($owner);
        $account = FinancialAccount::where('tenant_id', $owner->tenant_id)->firstOrFail();

        $reports = app(FinancialReportService::class);
        $stationIds = $owner->accessibleStations()->pluck('id')->all();
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $before = $reports->profitAndLoss($owner->tenant_id, $stationIds, $from, $to);

        // Sale 100 L @ 268, avg cost 255 → revenue +26,800, COGS +25,500.
        $this->post(route('sales.store'), [
            'product_id' => $petrol->id,
            'quantity' => 100,
            'unit_price' => 268,
            'payment_method' => 'cash',
        ])->assertRedirect();

        // Expense Rs. 1,000.
        $this->post(route('finance.expenses.store'), [
            'account_id' => $account->id,
            'category' => 'other',
            'title' => 'Phase3 test expense',
            'amount' => 1000,
            'expense_date' => now()->toDateString(),
        ])->assertRedirect();

        $after = $reports->profitAndLoss($owner->tenant_id, $stationIds, $from, $to);

        $this->assertEqualsWithDelta(26800.0, $after['revenueTotal'] - $before['revenueTotal'], 0.01);
        $this->assertEqualsWithDelta(25500.0, $after['cogsTotal'] - $before['cogsTotal'], 0.01);
        $this->assertEqualsWithDelta(1300.0, $after['grossProfit'] - $before['grossProfit'], 0.01);
        $this->assertEqualsWithDelta(1000.0, $after['expenseTotal'] - $before['expenseTotal'], 0.01);
        $this->assertEqualsWithDelta(300.0, $after['netProfit'] - $before['netProfit'], 0.01);

        $this->get(route('accounting.profit-loss'))->assertOk()->assertSee('Profit & Loss');
        $this->get(route('accounting.profit-loss.print'))->assertOk();
        $this->get(route('accounting.profit-loss.csv'))->assertOk();
    }

    // 3.4 Balance Sheet ----------------------------------------------

    public function test_balance_sheet_balances_with_demo_data(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $reports = app(FinancialReportService::class);
        $stationIds = $owner->accessibleStations()->pluck('id')->all();
        $sheet = $reports->balanceSheet($owner->tenant_id, $stationIds, now()->toDateString());

        $this->assertEqualsWithDelta(0.0, $sheet['difference'], 0.01, 'Balance sheet must balance');
        $this->assertEqualsWithDelta($sheet['assetTotal'], $sheet['liabilitiesAndEquity'], 0.01);

        // Inventory account equals stock value at average cost after
        // the Phase 3 opening true-up.
        $inventoryRow = collect($sheet['assetRows'])->first(fn ($r) => $r['account']->code === '1200');
        $this->assertNotNull($inventoryRow);
        $this->assertEqualsWithDelta($sheet['stockValueAtAvgCost'], $inventoryRow['balance'], 0.01);

        $this->get(route('accounting.balance-sheet'))
            ->assertOk()
            ->assertSee('Balance Sheet')
            ->assertSee('Balanced');
        $this->get(route('accounting.balance-sheet.print'))->assertOk();
    }

    // 3.5 Audit trail --------------------------------------------------

    public function test_audit_rows_created_for_key_actions(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $petrol = $this->petrol($owner);
        $supplier = Supplier::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $customer = Customer::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $account = FinancialAccount::where('tenant_id', $owner->tenant_id)->firstOrFail();

        $count = fn (string $action) => AuditLog::where('tenant_id', $owner->tenant_id)
            ->where('action', $action)->count();

        $before = collect(['sale.created', 'purchase.created', 'product.price_changed', 'product.deactivated', 'closing.approved'])
            ->mapWithKeys(fn ($a) => [$a => $count($a)]);

        $this->post(route('sales.store'), [
            'product_id' => $petrol->id,
            'quantity' => 10,
            'unit_price' => 268,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $petrol->id,
            'quantity' => 100,
            'rate' => 260,
            'paid_amount' => 0,
        ])->assertRedirect();

        $this->post(route('products.price', $petrol), [
            'purchase_price' => 256,
            'selling_price' => 269,
        ])->assertRedirect();

        $oil = Product::where('tenant_id', $owner->tenant_id)->where('category', 'engine_oil')->firstOrFail();
        $this->post(route('products.toggle', $oil))->assertRedirect();

        foreach ($before as $action => $n) {
            if ($action === 'closing.approved') {
                continue;
            }
            $this->assertSame($n + 1, $count($action), "Audit row missing for {$action}");
        }

        // Audit page opens for owner, shows actions.
        $this->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Audit Trail')
            ->assertSee('sale.created');
    }

    public function test_audit_page_blocked_for_cashier_and_login_audited(): void
    {
        $owner = $this->owner();

        $cashier = User::create([
            'tenant_id' => $owner->tenant_id,
            'name' => 'Phase3 Cashier',
            'email' => 'phase3-cashier@pso-erp.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $cashier->assignRole('Cashier');
        $cashier->stations()->sync($owner->accessibleStations()->pluck('id')->all());

        $this->actingAs($cashier);
        $this->get(route('audit.index'))->assertForbidden();
        // Cashier can still see the stock ledger (stock.view).
        $this->get(route('stock-ledger.index'))->assertOk();
        // But not P&L / Balance Sheet (accounting.view).
        $this->get(route('accounting.profit-loss'))->assertForbidden();
        $this->get(route('accounting.balance-sheet'))->assertForbidden();

        // Login writes an audit row.
        $this->post(route('logout'));
        $before = AuditLog::where('action', 'auth.login')->where('user_id', $cashier->id)->count();
        $this->post(route('login.submit'), [
            'email' => 'phase3-cashier@pso-erp.com',
            'password' => 'password',
        ])->assertRedirect();
        $this->assertSame($before + 1, AuditLog::where('action', 'auth.login')->where('user_id', $cashier->id)->count());
    }

    public function test_chart_of_accounts_has_stock_variance_for_existing_tenant(): void
    {
        $owner = $this->owner();
        app(AccountingService::class)->ensureDefaultAccounts($owner->tenant_id);

        $this->assertTrue(ChartOfAccount::where('tenant_id', $owner->tenant_id)
            ->where('code', '5030')->exists());
        $this->assertTrue(JournalEntry::where('tenant_id', $owner->tenant_id)
            ->where('reference_type', 'phase3_opening_inventory')->exists());
    }
}
