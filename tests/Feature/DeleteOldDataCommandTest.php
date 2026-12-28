<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Station;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * old-data:delete — list first, delete only with --force.
 * Old hisaab goes, accounts/settings/setup stay, stock/balance
 * reset to zero. --all also removes setup/master records.
 * The sidebar scroll line stays hidden while scrolling works.
 */
class DeleteOldDataCommandTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;
    private Station $station;
    private User $admin;
    private Product $product;
    private Customer $customer;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Old Data Test Pump',
            'slug' => 'old-data-test-pump',
            'owner_name' => 'Old Data Owner',
            'email' => 'old-data-owner@example.com',
            'pump_mode' => 'single',
            'station_limit' => 1,
            'status' => 'active',
        ]);

        $this->station = Station::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Old Data Test Pump',
            'code' => 'ODT-1',
            'is_active' => true,
            'has_petrol' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Old Data Super Admin',
            'email' => 'old-data-admin@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $this->admin->assignRole('Super Admin');

        $this->product = Product::create([
            'tenant_id' => $this->tenant->id,
            'station_id' => $this->station->id,
            'name' => 'Petrol',
            'category' => 'petrol',
            'unit' => 'Litre',
            'purchase_price' => 250,
            'selling_price' => 280,
            'current_stock' => 5000,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'station_id' => $this->station->id,
            'name' => 'Udhar Customer',
            'balance' => 12000,
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'station_id' => $this->station->id,
            'name' => 'PSO Supplier',
            'balance' => 80000,
            'is_active' => true,
        ]);

        DB::table('sales')->insert([
            'tenant_id' => $this->tenant->id,
            'station_id' => $this->station->id,
            'invoice_no' => 'OLD-1',
            'sale_type' => 'manual',
            'product_id' => $this->product->id,
            'quantity' => 100,
            'unit_price' => 280,
            'total_amount' => 28000,
            'payment_method' => 'cash',
            'status' => 'completed',
            'sold_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('purchases')->insert([
            'tenant_id' => $this->tenant->id,
            'station_id' => $this->station->id,
            'supplier_id' => $this->supplier->id,
            'product_id' => $this->product->id,
            'invoice_no' => 'PUR-OLD-1',
            'quantity' => 5000,
            'rate' => 250,
            'total_amount' => 1250000,
            'paid_amount' => 0,
            'status' => 'completed',
            'purchased_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_list_only_deletes_nothing(): void
    {
        $this->artisan('old-data:delete')
            ->expectsOutputToContain('Nothing deleted')
            ->assertExitCode(0);

        $this->assertDatabaseHas('sales', ['invoice_no' => 'OLD-1']);
        $this->assertDatabaseHas('purchases', ['invoice_no' => 'PUR-OLD-1']);
        $this->assertSame(5000.0, (float) $this->product->fresh()->current_stock);
    }

    public function test_force_deletes_old_hisaab_keeps_accounts_and_setup(): void
    {
        $this->artisan('old-data:delete --force --no-backup')
            ->expectsOutputToContain('Old data deleted')
            ->assertExitCode(0);

        // Old hisaab gone.
        $this->assertDatabaseMissing('sales', ['invoice_no' => 'OLD-1']);
        $this->assertDatabaseMissing('purchases', ['invoice_no' => 'PUR-OLD-1']);

        // Accounts and setup stay.
        $this->assertNotNull(User::find($this->admin->id));
        $this->assertNotNull(Tenant::find($this->tenant->id));
        $this->assertNotNull(Station::find($this->station->id));
        $this->assertNotNull(Product::find($this->product->id));
        $this->assertNotNull(Customer::find($this->customer->id));
        $this->assertNotNull(Supplier::find($this->supplier->id));

        // Stock and balances reset for the fresh start.
        $this->assertSame(0.0, (float) $this->product->fresh()->current_stock);
        $this->assertSame(0.0, (float) $this->customer->fresh()->balance);
        $this->assertSame(0.0, (float) $this->supplier->fresh()->balance);
    }

    public function test_all_also_deletes_setup_master_data_but_keeps_login(): void
    {
        $this->artisan('old-data:delete --all --force --no-backup')
            ->assertExitCode(0);

        $this->assertNull(Product::find($this->product->id));
        $this->assertNull(Customer::find($this->customer->id));
        $this->assertNull(Supplier::find($this->supplier->id));

        $this->assertNotNull(User::find($this->admin->id));
        $this->assertNotNull(Tenant::find($this->tenant->id));
        $this->assertNotNull(Station::find($this->station->id));
    }

    public function test_sidebar_scroll_line_hidden_scroll_still_works(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('sidebar-scroll', false)
            ->assertSee('scrollbar-width: none', false)
            ->assertSee('.sidebar-scroll::-webkit-scrollbar', false)
            ->assertSee('lg:overflow-y-auto', false);
    }
}
