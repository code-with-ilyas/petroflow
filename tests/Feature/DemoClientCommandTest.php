<?php

namespace Tests\Feature;

use App\Models\CashBookEntry;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\DailyClosing;
use App\Models\DailySalePayment;
use App\Models\Driver;
use App\Models\DriverTrip;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\MeterReading;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Station;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\TankDipReading;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * demo:client — local client demo, har main page par 3 real entries.
 * Dobara chalane par data double nahi hona chahiye.
 */
class DemoClientCommandTest extends TestCase
{
    use DatabaseTransactions;

    private function emptyTenantWithOwner(): array
    {
        $slug = 'demo-client-'.uniqid();
        $tenant = Tenant::create([
            'name' => 'Ghaffar Filling Station',
            'slug' => $slug,
            'owner_name' => 'Tariq Nasir',
            'email' => $slug.'@example.com',
            'phone' => '0300-0000000',
            'address' => 'Main GT Road',
            'pump_mode' => 'single',
            'station_limit' => 1,
            'status' => 'active',
        ]);

        $station = Station::create([
            'tenant_id' => $tenant->id,
            'name' => 'Ghaffar Filling Station',
            'code' => 'ST-01',
            'is_active' => true,
            'has_petrol' => true,
            'has_diesel' => true,
            'has_hobc' => false,
            'has_cng' => false,
            'has_lubricants' => true,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'current_station_id' => $station->id,
            'name' => 'Tariq Nasir',
            'email' => $slug.'@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        return [$tenant, $station, $owner];
    }

    public function test_demo_client_creates_three_entries_per_page(): void
    {
        [$tenant] = $this->emptyTenantWithOwner();

        $this->artisan('demo:client', ['--tenant' => (string) $tenant->id])->assertExitCode(0);

        // Har main page par 3 entries
        $this->assertSame(3, Product::where('tenant_id', $tenant->id)->count(), 'Products');
        $this->assertSame(0, Product::where('tenant_id', $tenant->id)->where('category', 'cng')->count(), 'CNG select nahi, nazar na aye');
        $this->assertSame(3, FuelTank::where('tenant_id', $tenant->id)->count(), 'Tanks');
        $this->assertSame(3, Nozzle::where('tenant_id', $tenant->id)->count(), 'Nozzles');
        $this->assertSame(3, Customer::where('tenant_id', $tenant->id)->count(), 'Customers');
        $this->assertSame(3, CustomerPayment::where('tenant_id', $tenant->id)->count(), 'Customer payments');
        $this->assertSame(3, Supplier::where('tenant_id', $tenant->id)->count(), 'Suppliers');
        $this->assertSame(3, Purchase::where('tenant_id', $tenant->id)->count(), 'Purchases');
        $this->assertSame(3, SupplierPayment::where('tenant_id', $tenant->id)->count(), 'Supplier payments');
        $this->assertSame(3, DailySalePayment::where('tenant_id', $tenant->id)->count(), 'Daily Entry 3 din');
        $this->assertSame(9, MeterReading::where('tenant_id', $tenant->id)->count(), 'Meter readings 3 nozzle x 3 din');
        $this->assertSame(3, Expense::where('tenant_id', $tenant->id)->count(), 'Expenses');
        $this->assertSame(3, CashBookEntry::where('tenant_id', $tenant->id)->count(), 'Cash Book kharchay');
        $this->assertSame(3, Driver::where('tenant_id', $tenant->id)->count(), 'Drivers');
        $this->assertSame(3, DriverTrip::where('tenant_id', $tenant->id)->count(), 'Trips');
        $this->assertSame(4, User::where('tenant_id', $tenant->id)->count(), 'Owner + 3 employees');
        $this->assertSame(3, FinancialAccount::where('tenant_id', $tenant->id)->count(), 'Finance accounts');
        $this->assertSame(3, Shift::where('tenant_id', $tenant->id)->count(), 'Shifts');
        $this->assertSame(3, DailyClosing::where('tenant_id', $tenant->id)->count(), 'Daily closings');
        $this->assertSame(3, TankDipReading::where('tenant_id', $tenant->id)->count(), 'Dip readings');
        $this->assertGreaterThanOrEqual(12, Sale::where('tenant_id', $tenant->id)->count(), 'Nozzle + lub + trip sales');

        // Stock purchase se automatic barha, sale se kam hua, negative nahi.
        foreach (Product::where('tenant_id', $tenant->id)->get() as $product) {
            $this->assertGreaterThan(0, (float) $product->current_stock, "{$product->name} stock bacha ho");
            $ledger = (float) StockMovement::where('product_id', $product->id)
                ->selectRaw('COALESCE(SUM(qty_in) - SUM(qty_out), 0) as bal')->value('bal');
            $this->assertEqualsWithDelta((float) $product->current_stock, $ledger, 0.01, "Ledger != stock {$product->name}");
        }

        // Payment split har din total ke barabar.
        foreach (DailySalePayment::where('tenant_id', $tenant->id)->get() as $payment) {
            $split = (float) $payment->cash_amount + (float) $payment->pso_card_amount
                + (float) $payment->bank_amount + (float) $payment->udhar_amount;
            $this->assertEqualsWithDelta((float) $payment->total_amount, $split, 0.01);
            $this->assertGreaterThan(0, (float) $payment->udhar_amount);
            $this->assertNotNull($payment->customer_id);
        }

        // Closing cash difference zero — hisaab match.
        foreach (DailyClosing::where('tenant_id', $tenant->id)->get() as $closing) {
            $this->assertEqualsWithDelta(0.0, (float) $closing->cash_difference, 0.01);
        }

        // Dashboard login ke liye subscription mojood.
        $this->assertTrue($tenant->fresh()->hasValidSubscription());
    }

    public function test_demo_client_second_run_does_not_double_data(): void
    {
        [$tenant] = $this->emptyTenantWithOwner();

        $this->artisan('demo:client', ['--tenant' => (string) $tenant->id])->assertExitCode(0);
        $sales = Sale::where('tenant_id', $tenant->id)->count();
        $purchases = Purchase::where('tenant_id', $tenant->id)->count();
        $stock = (float) Product::where('tenant_id', $tenant->id)->sum('current_stock');

        // Dobara chalao — ruk jaye, double na ho.
        $this->artisan('demo:client', ['--tenant' => (string) $tenant->id])->assertExitCode(0);

        $this->assertSame($sales, Sale::where('tenant_id', $tenant->id)->count());
        $this->assertSame($purchases, Purchase::where('tenant_id', $tenant->id)->count());
        $this->assertEqualsWithDelta($stock, (float) Product::where('tenant_id', $tenant->id)->sum('current_stock'), 0.01);
        $this->assertSame(3, DailySalePayment::where('tenant_id', $tenant->id)->count());
    }

    public function test_demo_client_refuses_to_mix_with_existing_transactions(): void
    {
        [$tenant, $station, $owner] = $this->emptyTenantWithOwner();

        $product = Product::create([
            'tenant_id' => $tenant->id, 'station_id' => $station->id, 'name' => 'Super Petrol',
            'category' => 'petrol', 'unit' => 'Litre', 'purchase_price' => 255,
            'selling_price' => 268, 'current_stock' => 1000, 'is_active' => true,
        ]);
        Sale::create([
            'tenant_id' => $tenant->id, 'station_id' => $station->id,
            'invoice_no' => 'REAL-1', 'sale_type' => 'manual', 'product_id' => $product->id,
            'quantity' => 10, 'unit_price' => 268, 'total_amount' => 2680,
            'payment_method' => 'cash', 'status' => 'completed',
            'sold_at' => now(), 'created_by' => $owner->id,
        ]);

        $this->artisan('demo:client', ['--tenant' => (string) $tenant->id])->assertExitCode(1);
        $this->assertSame(1, Sale::where('tenant_id', $tenant->id)->count(), 'Asal data mein mix nahi hua');
    }

    public function test_demo_client_without_tenant_option_fails_in_non_interactive(): void
    {
        $this->artisan('demo:client', ['--no-interaction' => true])->assertExitCode(1);
    }
}
