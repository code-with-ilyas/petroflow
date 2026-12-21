<?php

namespace Tests\Feature;

use App\Models\FuelTank;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseThreeOperationsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_price_update_logs_price_history(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $product = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'petrol')
            ->firstOrFail();

        $this->post(route('products.price', $product), [
            'purchase_price' => 260.00,
            'selling_price' => 275.00,
        ])->assertRedirect();

        $this->assertDatabaseHas('product_price_histories', [
            'product_id' => $product->id,
            'new_selling_price' => 275.00,
        ]);
    }

    public function test_meter_reading_calculates_litres_updates_tank_and_blocks_duplicates(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $initialTankStock = (float) FuelTank::findOrFail($nozzle->tank_id)->current_stock;
        $prevReading = (float) $nozzle->current_reading;

        $this->post(route('meters.reading'), [
            'nozzle_id' => $nozzle->id,
            'current_reading' => $prevReading + 100,
            'reading_date' => '2026-11-27',
            'shift_label' => 'Morning',
        ])->assertRedirect();

        $this->assertEquals($initialTankStock - 100, (float) FuelTank::findOrFail($nozzle->tank_id)->current_stock);
        $this->assertDatabaseHas('meter_readings', [
            'nozzle_id' => $nozzle->id,
            'quantity_sold' => 100.00,
        ]);

        // Duplicate reading for same nozzle, date, and shift must trigger modal
        $this->post(route('meters.reading'), [
            'nozzle_id' => $nozzle->id,
            'current_reading' => $prevReading + 150,
            'reading_date' => '2026-11-27',
            'shift_label' => 'Morning',
        ])->assertRedirect()->assertSessionHas('limit_modal');
    }

    public function test_manual_sale_and_controlled_reversal_updates_stock_correctly(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $product = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'engine_oil')
            ->firstOrFail();
        $initialStock = (float) $product->current_stock;

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => 4850,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $this->assertEquals($initialStock - 5, (float) $product->fresh()->current_stock);

        $sale = Sale::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
        $this->post(route('sales.reverse', $sale), [
            'reversal_reason' => 'Customer returned',
        ])->assertRedirect();

        $this->assertEquals('reversed', $sale->fresh()->status);
        $this->assertEquals($initialStock, (float) $product->fresh()->current_stock);
    }

    public function test_cross_tenant_product_access_is_blocked(): void
    {
        $singleOwner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $multiTenant = Tenant::where('slug', 'pso-highway-network')->firstOrFail();
        $multiProduct = Product::where('tenant_id', $multiTenant->id)->firstOrFail();

        $this->actingAs($singleOwner);

        $this->post(route('products.price', $multiProduct), [
            'purchase_price' => 100,
            'selling_price' => 120,
        ])->assertStatus(403);
    }
}
