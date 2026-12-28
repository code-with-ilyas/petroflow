<?php

namespace Tests\Feature;

use App\Models\FuelTank;
use App\Models\Product;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Simple CRUD: Create page alag, Save ke baad Index, Edit page alag.
 * Index par create form nahi, create page par list nahi.
 * Purchase save par stock automatic (product + tank) barhta hai.
 */
class SimpleCrudPagesTest extends TestCase
{
    use DatabaseTransactions;

    private function setupStation(): array
    {
        $slug = 'simple'.uniqid();
        $tenant = Tenant::create(['name' => 'Simple Station', 'slug' => $slug, 'owner_name' => 'Owner',
            'email' => $slug.'@example.com', 'pump_mode' => 'single', 'station_limit' => 1, 'status' => 'active']);
        $station = Station::create(['tenant_id' => $tenant->id, 'name' => 'Simple Station', 'code' => 'SM-01',
            'is_active' => true, 'has_petrol' => true, 'has_diesel' => true, 'has_hobc' => true,
            'has_cng' => false, 'has_lubricants' => true]);
        Subscription::create(['tenant_id' => $tenant->id, 'plan_name' => 'Lifetime', 'billing_type' => 'lifetime',
            'amount' => 0, 'starts_at' => now(), 'status' => 'active']);
        $owner = User::create(['tenant_id' => $tenant->id, 'current_station_id' => $station->id, 'name' => 'Owner',
            'email' => $slug.'@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        $diesel = Product::create(['tenant_id' => $tenant->id, 'station_id' => $station->id, 'name' => 'Diesel',
            'category' => 'diesel', 'unit' => 'Litre', 'purchase_price' => 250, 'selling_price' => 300,
            'current_stock' => 1000, 'is_active' => true]);
        $tank = FuelTank::create(['tenant_id' => $tenant->id, 'station_id' => $station->id, 'product_id' => $diesel->id,
            'name' => 'Diesel Tank', 'capacity' => 20000, 'current_stock' => 1000, 'is_active' => true]);

        return [$tenant, $station, $owner, $diesel, $tank];
    }

    public function test_create_pages_are_separate_from_index_pages(): void
    {
        [, , $owner] = $this->setupStation();

        // Index: list hai, create form nahi
        $this->actingAs($owner)->get(route('products.index'))->assertOk()
            ->assertSee('Station Products')->assertDontSee('Add Product</h3>', false);
        $this->actingAs($owner)->get(route('purchases.index'))->assertOk()
            ->assertSee('Recent Purchases')->assertDontSee('Register New Supplier');
        $this->actingAs($owner)->get(route('customers.index'))->assertOk()
            ->assertDontSee('Add Customer Manually');
        $this->actingAs($owner)->get(route('employees.index'))->assertOk()
            ->assertDontSee('Register Employee</h3>', false);

        // Create: form hai, list nahi
        $this->actingAs($owner)->get(route('products.create'))->assertOk()
            ->assertSee('Add Product')->assertDontSee('Station Products');
        $this->actingAs($owner)->get(route('purchases.create'))->assertOk()
            ->assertSee('Record Fuel / Product Purchase')->assertDontSee('Recent Purchases');
        $this->actingAs($owner)->get(route('purchases.suppliers.create'))->assertOk()
            ->assertSee('Register New Supplier');
        $this->actingAs($owner)->get(route('customers.create'))->assertOk()
            ->assertSee('Add Customer Manually');
        $this->actingAs($owner)->get(route('customers.pay.create'))->assertOk()
            ->assertSee('Receive Udhar Payment');
        $this->actingAs($owner)->get(route('tanks.create'))->assertOk()->assertSee('Add Fuel Tank');
        $this->actingAs($owner)->get(route('drivers.create'))->assertOk()->assertSee('Register Driver');
        $this->actingAs($owner)->get(route('expenses.create'))->assertOk()
            ->assertSee('Record Station Expense');
        $this->actingAs($owner)->get(route('employees.create'))->assertOk()
            ->assertSee('Register Employee');
        $this->actingAs($owner)->get(route('cash-book-entry-names.create'))->assertOk();
        $this->actingAs($owner)->get(route('closings.create'))->assertOk()
            ->assertSee('Generate Daily Closing');
        $this->actingAs($owner)->get(route('accounting.entries.create'))->assertOk()
            ->assertSee('Post Double-Entry Journal');
    }

    public function test_purchase_save_increases_stock_automatically_and_redirects_to_index(): void
    {
        [$tenant, $station, $owner, $diesel, $tank] = $this->setupStation();
        $supplier = Supplier::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'PSO Dealer', 'balance' => 0]);

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $diesel->id,
            'quantity' => 500,
            'rate' => 250,
            'paid_amount' => 0,
        ])->assertRedirect(route('purchases.index'));

        // Manual stock entry nahi — purchase se hi stock barh gaya
        $this->assertEqualsWithDelta(1500, (float) $diesel->fresh()->current_stock, 0.01);
        $this->assertEqualsWithDelta(1500, (float) $tank->fresh()->current_stock, 0.01);
    }
}
