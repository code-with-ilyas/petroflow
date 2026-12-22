<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyClosing;
use App\Models\MeterReading;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Station;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FinancialReportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * demo:fill — client-demo data for an existing empty tenant
 * (Ghaffar Filling Station case: tenant + owner exist, no data).
 */
class DemoFillCommandTest extends TestCase
{
    use DatabaseTransactions;

    private function emptyTenantWithOwner(): array
    {
        $tenant = Tenant::create([
            'name' => 'Ghaffar Filling Station',
            'slug' => 'ghaffar-filling-station-test',
            'owner_name' => 'Tariq Nasir',
            'email' => 'tariqnasir-test@example.com',
            'phone' => '0300-0000000',
            'address' => 'Main GT Road',
            'pump_mode' => 'single',
            'station_limit' => 1,
            'status' => 'active',
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Tariq Nasir',
            'email' => 'tariqnasir-test@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $owner->assignRole('Business Owner');

        return [$tenant, $owner];
    }

    public function test_demo_fill_fills_empty_tenant_with_consistent_data(): void
    {
        [$tenant, $owner] = $this->emptyTenantWithOwner();

        $this->artisan('demo:fill', ['--tenant' => 'tariqnasir-test@example.com'])
            ->assertExitCode(0);

        $this->assertGreaterThanOrEqual(4, Product::where('tenant_id', $tenant->id)->count());
        // Pure demo: no CNG selected/recorded => zero CNG anywhere.
        $this->assertSame(0, Product::where('tenant_id', $tenant->id)->where('category', 'cng')->count());
        $this->assertSame(0, \App\Models\CngReading::where('tenant_id', $tenant->id)->count());
        $this->assertGreaterThan(0, Purchase::where('tenant_id', $tenant->id)->count());
        $this->assertGreaterThan(20, Sale::where('tenant_id', $tenant->id)->count());
        $this->assertGreaterThan(20, MeterReading::where('tenant_id', $tenant->id)->count());
        $this->assertGreaterThan(0, Customer::where('tenant_id', $tenant->id)->count());
        $this->assertSame(1, DailyClosing::where('tenant_id', $tenant->id)->where('status', 'approved')->count());
        $this->assertGreaterThan(1, User::where('tenant_id', $tenant->id)->count(), 'Employees created');

        // Station created and owner attached.
        $station = Station::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertTrue($owner->fresh()->hasStationAccess($station));

        // Demo subscription created so dashboard login works.
        $this->assertTrue($tenant->fresh()->hasValidSubscription());

        // Stock ledger balance equals stock for every product, and
        // stock never went negative.
        foreach (Product::where('tenant_id', $tenant->id)->get() as $product) {
            $ledger = (float) StockMovement::where('product_id', $product->id)
                ->selectRaw('COALESCE(SUM(qty_in) - SUM(qty_out), 0) as bal')
                ->value('bal');

            $this->assertEqualsWithDelta((float) $product->current_stock, $ledger, 0.01, "Ledger != stock for {$product->name}");
            $this->assertGreaterThan(0, (float) $product->current_stock, "{$product->name} stock should remain for demo");
        }

        // P&L has revenue and Balance Sheet balances with inventory
        // line equal to stock value.
        $reports = app(FinancialReportService::class);
        $pnl = $reports->profitAndLoss($tenant->id, [$station->id], now()->subDays(30)->toDateString(), now()->toDateString());
        $this->assertGreaterThan(0, $pnl['revenueTotal']);
        $this->assertGreaterThan(0, $pnl['cogsTotal']);

        $sheet = $reports->balanceSheet($tenant->id, [$station->id], now()->toDateString());
        $this->assertEqualsWithDelta(0.0, $sheet['difference'], 0.01, 'Balance sheet must balance');

        $inventoryRow = collect($sheet['assetRows'])->first(fn ($r) => $r['account']->code === '1200');
        $this->assertEqualsWithDelta($sheet['stockValueAtAvgCost'], $inventoryRow['balance'], 0.01);
    }

    public function test_demo_fill_refuses_second_run_without_force(): void
    {
        [$tenant] = $this->emptyTenantWithOwner();

        $this->artisan('demo:fill', ['--tenant' => (string) $tenant->id])->assertExitCode(0);
        $salesAfterFirst = Sale::where('tenant_id', $tenant->id)->count();

        $this->artisan('demo:fill', ['--tenant' => (string) $tenant->id])->assertExitCode(1);

        $this->assertSame($salesAfterFirst, Sale::where('tenant_id', $tenant->id)->count());
    }

    public function test_demo_fill_does_not_touch_other_tenants(): void
    {
        [$tenant] = $this->emptyTenantWithOwner();

        $other = Tenant::where('slug', 'al-noor-petrol-pump')->firstOrFail();
        $otherProducts = Product::where('tenant_id', $other->id)->count();
        $otherSales = Sale::where('tenant_id', $other->id)->count();
        $otherStock = Product::where('tenant_id', $other->id)->sum('current_stock');

        $this->artisan('demo:fill', ['--tenant' => $tenant->slug])->assertExitCode(0);

        $this->assertSame($otherProducts, Product::where('tenant_id', $other->id)->count());
        $this->assertSame($otherSales, Sale::where('tenant_id', $other->id)->count());
        $this->assertEqualsWithDelta((float) $otherStock, (float) Product::where('tenant_id', $other->id)->sum('current_stock'), 0.01);
    }

    public function test_demo_fill_without_tenant_option_fails_in_non_interactive(): void
    {
        $this->artisan('demo:fill', ['--no-interaction' => true])->assertExitCode(1);
    }
}
