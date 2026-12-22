<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyClosing;
use App\Models\FinancialAccount;
use App\Models\MeterReading;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhaseOneSafetyFixesTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'single@pso-erp.com')->firstOrFail();
    }

    // 1.1 Stock rok -------------------------------------------------

    public function test_sale_over_stock_is_blocked_and_stock_never_negative(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $product = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'engine_oil')->firstOrFail();
        $product->update(['current_stock' => 45]);
        $salesBefore = Sale::where('tenant_id', $owner->tenant_id)->count();

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 145,
            'unit_price' => 100,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Insufficient Stock');

        $this->assertEquals(45.0, (float) $product->fresh()->current_stock);
        $this->assertEquals($salesBefore, Sale::where('tenant_id', $owner->tenant_id)->count());
    }

    public function test_sale_equal_to_stock_is_allowed(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $product = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'engine_oil')->firstOrFail();
        $product->update(['current_stock' => 10]);

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_price' => 100,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionMissing('limit_modal');

        $this->assertEquals(0.0, (float) $product->fresh()->current_stock);
    }

    public function test_meter_reading_over_stock_is_blocked(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $product = Product::findOrFail($nozzle->product_id);
        $product->update(['current_stock' => 50]);
        if ($nozzle->tank_id) {
            DB::table('fuel_tanks')->where('id', $nozzle->tank_id)->update(['current_stock' => 50]);
        }
        $readingsBefore = MeterReading::where('nozzle_id', $nozzle->id)->count();

        $this->post(route('meters.reading'), [
            'nozzle_id' => $nozzle->id,
            'current_reading' => (float) $nozzle->current_reading + 100,
            'reading_date' => today()->toDateString(),
            'shift_label' => 'Phase1Test',
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Insufficient Stock');

        $this->assertEquals($readingsBefore, MeterReading::where('nozzle_id', $nozzle->id)->count());
        $this->assertEquals(50.0, (float) $product->fresh()->current_stock);
    }

    public function test_cng_reading_over_stock_is_blocked(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $product = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'cng')->firstOrFail();
        $product->update(['current_stock' => 10]);

        $this->post(route('meters.cng'), [
            'product_id' => $product->id,
            'compressor_name' => 'Phase1 Compressor',
            'previous_meter' => 0,
            'current_meter' => 25,
            'reading_date' => today()->toDateString(),
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Insufficient Stock');

        $this->assertEquals(10.0, (float) $product->fresh()->current_stock);
    }

    // 1.2 Closing lock ----------------------------------------------

    private function approveClosing(User $owner, int $stationId, string $date): DailyClosing
    {
        return DailyClosing::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $stationId,
            'closing_date' => $date,
            'status' => 'approved',
            'approved_by' => $owner->id,
            'approved_at' => now(),
            'created_by' => $owner->id,
        ]);
    }

    public function test_approved_closing_locks_meter_expense_and_reversal_but_not_next_day_sale(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $yesterday = today()->subDay()->toDateString();
        $this->approveClosing($owner, $nozzle->station_id, $yesterday);

        // Meter reading dated the approved day is blocked.
        $this->post(route('meters.reading'), [
            'nozzle_id' => $nozzle->id,
            'current_reading' => (float) $nozzle->current_reading + 10,
            'reading_date' => $yesterday,
            'shift_label' => 'Phase1Lock',
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Daily Closing Locked');

        // Expense dated the approved day is blocked.
        $account = FinancialAccount::where('tenant_id', $owner->tenant_id)
            ->where('station_id', $nozzle->station_id)->firstOrFail();
        $this->post(route('finance.expenses.store'), [
            'account_id' => $account->id,
            'category' => 'other',
            'title' => 'Phase1 locked expense',
            'amount' => 100,
            'expense_date' => $yesterday,
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Daily Closing Locked');

        // Reversal of a sale from the approved day is blocked.
        $product = Product::where('tenant_id', $owner->tenant_id)
            ->where('station_id', $nozzle->station_id)->firstOrFail();
        $oldSale = Sale::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $nozzle->station_id,
            'invoice_no' => 'INV-PHASE1-LOCK',
            'sale_type' => 'manual',
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'total_amount' => 100,
            'payment_method' => 'cash',
            'status' => 'completed',
            'sold_at' => today()->subDay(),
            'created_by' => $owner->id,
        ]);
        $this->post(route('sales.reverse', $oldSale), [
            'reversal_reason' => 'Phase1 test',
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Daily Closing Locked');
        $this->assertEquals('completed', $oldSale->fresh()->status);

        // Today's sale (after the approved closing) is still allowed.
        $oil = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'engine_oil')->firstOrFail();
        $oil->update(['current_stock' => 20]);
        $this->post(route('sales.store'), [
            'product_id' => $oil->id,
            'quantity' => 2,
            'unit_price' => 100,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionMissing('limit_modal');
    }

    public function test_approved_closing_today_blocks_today_sale(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $oil = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'engine_oil')->firstOrFail();
        $oil->update(['current_stock' => 20]);
        $this->approveClosing($owner, $oil->station_id, today()->toDateString());

        $this->post(route('sales.store'), [
            'product_id' => $oil->id,
            'quantity' => 2,
            'unit_price' => 100,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Daily Closing Locked');

        $this->assertEquals(20.0, (float) $oil->fresh()->current_stock);
    }

    // 1.3 Home privacy ----------------------------------------------

    public function test_home_guest_with_client_slug_sees_no_tenant_figures(): void
    {
        $owner = $this->owner();
        $tenant = Tenant::findOrFail($owner->tenant_id);
        $product = Product::where('tenant_id', $owner->tenant_id)->firstOrFail();

        Sale::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $product->station_id,
            'invoice_no' => 'INV-PHASE1-PRIVACY',
            'sale_type' => 'manual',
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 7777,
            'total_amount' => 7777,
            'payment_method' => 'cash',
            'status' => 'completed',
            'sold_at' => now(),
            'created_by' => $owner->id,
        ]);

        $totalSales = (float) Sale::where('tenant_id', $owner->tenant_id)
            ->where('status', 'completed')->sum('total_amount');

        // Guest with the client slug: branding only, no figures.
        $this->get('/?client=' . $tenant->slug)
            ->assertOk()
            ->assertSee('Private')
            ->assertDontSee('Rs. ' . number_format($totalSales));

        // Logged-in owner of that tenant still sees live figures.
        $this->actingAs($owner)
            ->get('/?client=' . $tenant->slug)
            ->assertOk()
            ->assertSee('Rs. ' . number_format($totalSales));
    }

    // 1.4 Overpayment rok -------------------------------------------

    public function test_customer_overpayment_is_blocked_and_exact_payment_allowed(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $customer = Customer::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $customer->update(['balance' => 25000]);
        $account = FinancialAccount::where('tenant_id', $owner->tenant_id)
            ->where('type', 'cash')->firstOrFail();

        $this->post(route('customers.pay'), [
            'customer_id' => $customer->id,
            'account_id' => $account->id,
            'amount' => 30000,
        ])->assertRedirect()->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Payment Exceeds Balance');

        $this->assertEquals(25000.0, (float) $customer->fresh()->balance);

        $this->post(route('customers.pay'), [
            'customer_id' => $customer->id,
            'account_id' => $account->id,
            'amount' => 25000,
        ])->assertRedirect()->assertSessionMissing('limit_modal');

        $this->assertEquals(0.0, (float) $customer->fresh()->balance);
    }

    // 1.5 Meter duplicate DB unique ---------------------------------

    public function test_meter_reading_unique_index_exists_and_blocks_duplicate_insert(): void
    {
        $indexes = collect(Schema::getIndexes('meter_readings'))
            ->pluck('name')->all();
        $this->assertContains('meter_readings_nozzle_date_shift_unique', $indexes);

        $owner = $this->owner();
        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();

        $row = [
            'tenant_id' => $owner->tenant_id,
            'station_id' => $nozzle->station_id,
            'nozzle_id' => $nozzle->id,
            'product_id' => $nozzle->product_id,
            'previous_reading' => 0,
            'current_reading' => 10,
            'quantity_sold' => 10,
            'rate' => 100,
            'total_amount' => 1000,
            'reading_date' => '2026-12-20',
            'shift_label' => 'Phase1Unique',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('meter_readings')->insert($row);

        $this->expectException(QueryException::class);
        DB::table('meter_readings')->insert($row);
    }

    // 1.6 Setup fixes ------------------------------------------------

    public function test_timezone_is_asia_karachi(): void
    {
        $this->assertSame('Asia/Karachi', config('app.timezone'));
    }

    public function test_database_seeder_demo_guard_and_env_super_admin(): void
    {
        $tenantsBefore = Tenant::count();

        foreach ([
            'SEED_DEMO' => 'false',
            'SUPER_ADMIN_EMAIL' => 'phase1-admin@example.com',
            'SUPER_ADMIN_PASSWORD' => 'phase1-secret-pass',
            'SUPER_ADMIN_NAME' => 'Phase1 Admin',
        ] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        try {
            (new DatabaseSeeder)->run();
        } finally {
            putenv('SEED_DEMO');
            putenv('SUPER_ADMIN_EMAIL');
            putenv('SUPER_ADMIN_PASSWORD');
            putenv('SUPER_ADMIN_NAME');
            unset($_ENV['SEED_DEMO'], $_ENV['SUPER_ADMIN_EMAIL'], $_ENV['SUPER_ADMIN_PASSWORD'], $_ENV['SUPER_ADMIN_NAME']);
            unset($_SERVER['SEED_DEMO'], $_SERVER['SUPER_ADMIN_EMAIL'], $_SERVER['SUPER_ADMIN_PASSWORD'], $_SERVER['SUPER_ADMIN_NAME']);
        }

        // No demo tenants created; one Super Admin from .env exists.
        $this->assertSame($tenantsBefore, Tenant::count());
        $admin = User::where('email', 'phase1-admin@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('Super Admin'));
    }
}
