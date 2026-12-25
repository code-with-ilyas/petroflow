<?php

namespace Tests\Feature;

use App\Models\CngReading;
use App\Models\Dispenser;
use App\Models\FuelTank;
use App\Models\MeterReading;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\Station;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Phase 2 — Setup Mukammal:
 * 2.1 Dispenser/Nozzle pages, 2.2 product/tank edit-deactivate,
 * 2.3 CNG reading chain. Runs on the demo seed like the other suites.
 */
class PhaseTwoSetupTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'single@pso-erp.com')->firstOrFail();
    }

    private function station(User $owner): Station
    {
        return Station::where('tenant_id', $owner->tenant_id)->firstOrFail();
    }

    private function product(User $owner, string $category): Product
    {
        return Product::where('tenant_id', $owner->tenant_id)
            ->where('category', $category)->firstOrFail();
    }

    // 2.1 Dispenser / Nozzle pages ----------------------------------

    public function test_seeded_dispenser_and_nozzles_show_and_edit(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $dispenser = Dispenser::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();

        $this->get(route('dispensers.index'))
            ->assertOk()
            ->assertSee($dispenser->name)
            ->assertSee($nozzle->name)
            ->assertSee('Dispensers & Nozzles');

        $this->post(route('dispensers.update', $dispenser), [
            'name' => 'Dispenser Unit 1 (Renamed)',
            'code' => $dispenser->code,
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertEquals('Dispenser Unit 1 (Renamed)', $dispenser->fresh()->name);

        $this->post(route('nozzles.update', $nozzle), [
            'dispenser_id' => $dispenser->id,
            'product_id' => $nozzle->product_id,
            'tank_id' => $nozzle->tank_id,
            'name' => $nozzle->name,
            'nozzle_number' => $nozzle->nozzle_number,
            'current_reading' => $nozzle->current_reading,
        ])->assertRedirect()->assertSessionHas('status');
    }

    public function test_create_dispenser_and_nozzle_with_tank_link_and_duplicate_code_blocked(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $station = $this->station($owner);
        $petrol = $this->product($owner, 'petrol');
        $tank = FuelTank::where('tenant_id', $owner->tenant_id)
            ->where('product_id', $petrol->id)->firstOrFail();

        $this->post(route('dispensers.store'), [
            'station_id' => $station->id,
            'name' => 'Dispenser Unit 2',
            'code' => 'DISP-02',
        ])->assertRedirect()->assertSessionHas('status');

        $dispenser = Dispenser::where('code', 'DISP-02')->firstOrFail();

        // Duplicate code on the same station is rejected.
        $this->post(route('dispensers.store'), [
            'station_id' => $station->id,
            'name' => 'Copycat',
            'code' => 'DISP-02',
        ])->assertSessionHasErrors('code');

        $this->post(route('nozzles.store'), [
            'dispenser_id' => $dispenser->id,
            'product_id' => $petrol->id,
            'tank_id' => $tank->id,
            'name' => 'Petrol Nozzle 3',
            'nozzle_number' => 'N3',
            'current_reading' => 500,
        ])->assertRedirect()->assertSessionHas('status');

        $nozzle = Nozzle::where('name', 'Petrol Nozzle 3')->firstOrFail();
        $this->assertEquals($tank->id, $nozzle->tank_id);
        $this->assertEquals(500.0, (float) $nozzle->current_reading);

        // New nozzle appears in the meter dropdown data.
        $nozzleIds = $this->get(route('meters.index'))->assertOk()->viewData('nozzles')->pluck('id');
        $this->assertTrue($nozzleIds->contains($nozzle->id));
    }

    public function test_nozzle_tank_product_mismatch_is_rejected(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $dispenser = Dispenser::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $petrol = $this->product($owner, 'petrol');
        $diesel = $this->product($owner, 'diesel');
        $dieselTank = FuelTank::where('tenant_id', $owner->tenant_id)
            ->where('product_id', $diesel->id)->firstOrFail();

        $this->post(route('nozzles.store'), [
            'dispenser_id' => $dispenser->id,
            'product_id' => $petrol->id,
            'tank_id' => $dieselTank->id,
            'name' => 'Wrong Tank Nozzle',
            'nozzle_number' => 'N9',
            'current_reading' => 0,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('nozzles', ['name' => 'Wrong Tank Nozzle']);
    }

    public function test_cashier_can_view_but_cannot_manage_dispensers(): void
    {
        $owner = $this->owner();
        $station = $this->station($owner);

        $cashier = User::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $station->id,
            'name' => 'Phase2 Cashier',
            'email' => 'phase2-cashier@pso-erp.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $cashier->assignRole('Cashier');
        $cashier->stations()->attach($station->id, ['is_primary' => true]);

        $this->actingAs($cashier);

        $this->get(route('dispensers.index'))->assertOk()->assertDontSee('+ Add Dispenser');

        $this->post(route('dispensers.store'), [
            'station_id' => $station->id,
            'name' => 'Cashier Dispenser',
            'code' => 'DISP-CASH',
        ])->assertForbidden();

        $dispenser = Dispenser::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $this->post(route('dispensers.toggle', $dispenser))->assertForbidden();
        $this->post(route('products.toggle', $this->product($owner, 'petrol')))->assertForbidden();
    }

    public function test_delete_blocked_when_readings_exist_but_allowed_without(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();

        MeterReading::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $nozzle->station_id,
            'nozzle_id' => $nozzle->id,
            'product_id' => $nozzle->product_id,
            'previous_reading' => 100,
            'current_reading' => 110,
            'quantity_sold' => 10,
            'rate' => 100,
            'total_amount' => 1000,
            'reading_date' => today()->toDateString(),
            'shift_label' => 'Phase2Test',
            'recorded_by' => $owner->id,
        ]);

        $this->post(route('nozzles.destroy', $nozzle))
            ->assertRedirect()
            ->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Cannot Delete Nozzle');
        $this->assertDatabaseHas('nozzles', ['id' => $nozzle->id]);

        $this->post(route('dispensers.destroy', $nozzle->dispenser_id))
            ->assertRedirect()
            ->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Cannot Delete Dispenser');
        $this->assertDatabaseHas('dispensers', ['id' => $nozzle->dispenser_id]);

        // A fresh nozzle/dispenser with no readings deletes cleanly.
        $station = $this->station($owner);
        $this->post(route('dispensers.store'), [
            'station_id' => $station->id, 'name' => 'Temp Dispenser', 'code' => 'DISP-TMP',
        ]);
        $temp = Dispenser::where('code', 'DISP-TMP')->firstOrFail();
        $this->post(route('nozzles.store'), [
            'dispenser_id' => $temp->id,
            'product_id' => $nozzle->product_id,
            'name' => 'Temp Nozzle',
            'nozzle_number' => 'NT',
            'current_reading' => 0,
        ]);
        $tempNozzle = Nozzle::where('name', 'Temp Nozzle')->firstOrFail();

        $this->post(route('nozzles.destroy', $tempNozzle))->assertSessionHas('status');
        $this->assertDatabaseMissing('nozzles', ['id' => $tempNozzle->id]);

        $this->post(route('dispensers.destroy', $temp))->assertSessionHas('status');
        $this->assertDatabaseMissing('dispensers', ['id' => $temp->id]);
    }

    public function test_deactivated_nozzle_and_dispenser_hide_from_meter_dropdown_and_block_reading(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();

        $this->post(route('nozzles.toggle', $nozzle))->assertSessionHas('status');
        $this->assertFalse($nozzle->fresh()->is_active);

        $nozzleIds = $this->get(route('meters.index'))->viewData('nozzles')->pluck('id');
        $this->assertFalse($nozzleIds->contains($nozzle->id));

        $this->post(route('meters.reading'), [
            'nozzle_id' => $nozzle->id,
            'current_reading' => (float) $nozzle->current_reading + 10,
            'reading_date' => today()->toDateString(),
            'shift_label' => 'Phase2Test',
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Nozzle Inactive');

        // Reactivate nozzle, deactivate its dispenser: still hidden.
        $this->post(route('nozzles.toggle', $nozzle));
        $this->post(route('dispensers.toggle', $nozzle->dispenser_id));
        $nozzleIds = $this->get(route('meters.index'))->viewData('nozzles')->pluck('id');
        $this->assertFalse($nozzleIds->contains($nozzle->id));

        $this->post(route('dispensers.toggle', $nozzle->dispenser_id));
        $nozzleIds = $this->get(route('meters.index'))->viewData('nozzles')->pluck('id');
        $this->assertTrue($nozzleIds->contains($nozzle->id));
    }

    // 2.2 Product / tank edit-deactivate ----------------------------

    public function test_product_edit_logs_price_history_and_deactivate_hides_from_sale(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $product = $this->product($owner, 'engine_oil');
        $historyBefore = ProductPriceHistory::where('product_id', $product->id)->count();

        $this->post(route('products.update', $product), [
            'name' => 'Engine Oil Premium',
            'category' => 'engine_oil',
            'unit' => 'Bottle',
            'purchase_price' => 4300,
            'selling_price' => 4999,
            'minimum_stock_alert' => 5,
        ])->assertRedirect()->assertSessionHas('status');

        $fresh = $product->fresh();
        $this->assertEquals('Engine Oil Premium', $fresh->name);
        $this->assertEquals(4999.0, (float) $fresh->selling_price);
        $this->assertEquals($historyBefore + 1, ProductPriceHistory::where('product_id', $product->id)->count());

        $this->post(route('products.toggle', $product))->assertSessionHas('status');
        $this->assertFalse($product->fresh()->is_active);

        $saleProductIds = $this->get(route('cash-sale.index'))->viewData('lubProducts')->pluck('id');
        $this->assertFalse($saleProductIds->contains($product->id));

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 4999,
            'payment_method' => 'cash',
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Product Inactive');

        $this->post(route('products.toggle', $product));
        $saleProductIds = $this->get(route('cash-sale.index'))->viewData('lubProducts')->pluck('id');
        $this->assertTrue($saleProductIds->contains($product->id));
    }

    public function test_tank_edit_capacity_guard_and_deactivate_hides_nozzles(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $petrol = $this->product($owner, 'petrol');
        $tank = FuelTank::where('tenant_id', $owner->tenant_id)
            ->where('product_id', $petrol->id)->firstOrFail();
        $tank->update(['current_stock' => 5000, 'capacity' => 20000]);
        $nozzle = Nozzle::where('tank_id', $tank->id)->firstOrFail();

        // Capacity below current stock is blocked with the modal.
        $this->post(route('tanks.update', $tank), [
            'name' => $tank->name,
            'capacity' => 4000,
            'minimum_stock_alert' => 1000,
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Capacity Below Current Stock');
        $this->assertEquals(20000.0, (float) $tank->fresh()->capacity);

        // Valid edit works and stock is untouched.
        $this->post(route('tanks.update', $tank), [
            'name' => 'Tank 1 — Super Petrol (Edited)',
            'capacity' => 25000,
            'minimum_stock_alert' => 2000,
        ])->assertSessionHas('status');
        $this->assertEquals(5000.0, (float) $tank->fresh()->current_stock);
        $this->assertEquals(25000.0, (float) $tank->fresh()->capacity);

        // Deactivate: its nozzle leaves the meter dropdown, dip blocked.
        $this->post(route('tanks.toggle', $tank))->assertSessionHas('status');
        $nozzleIds = $this->get(route('meters.index'))->viewData('nozzles')->pluck('id');
        $this->assertFalse($nozzleIds->contains($nozzle->id));

        $this->post(route('tanks.dip'), [
            'tank_id' => $tank->id,
            'measured_stock' => 4900,
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Tank Inactive');

        $this->post(route('tanks.toggle', $tank));
        $nozzleIds = $this->get(route('meters.index'))->viewData('nozzles')->pluck('id');
        $this->assertTrue($nozzleIds->contains($nozzle->id));
    }

    // 2.3 CNG chain --------------------------------------------------

    public function test_cng_chain_prefill_duplicate_and_stock_deduction(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $cng = $this->product($owner, 'cng');
        $cng->update(['current_stock' => 1000, 'selling_price' => 200]);
        // Demo seed has an approved closing for yesterday (Phase 1 lock),
        // so the chain runs today -> tomorrow.
        $yesterday = today()->toDateString();
        $today = today()->addDay()->toDateString();

        // First reading opens the chain.
        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Comp',
            'previous_meter' => 100,
            'current_meter' => 160,
            'reading_date' => $yesterday,
        ])->assertSessionMissing('limit_modal');
        $this->assertEquals(940.0, (float) $cng->fresh()->current_stock);

        // Broken chain (previous != last current) is blocked.
        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Comp',
            'previous_meter' => 150,
            'current_meter' => 200,
            'reading_date' => $today,
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'CNG Meter Chain Broken');
        $this->assertEquals(940.0, (float) $cng->fresh()->current_stock);

        // Correct chain continues and deducts stock.
        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Comp',
            'previous_meter' => 160,
            'current_meter' => 210,
            'reading_date' => $today,
        ])->assertSessionMissing('limit_modal');
        $this->assertEquals(890.0, (float) $cng->fresh()->current_stock);

        // Same compressor + date again: duplicate modal.
        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Comp',
            'previous_meter' => 210,
            'current_meter' => 220,
            'reading_date' => $today,
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Duplicate CNG Reading');

        // Form data carries the chain head for prefill.
        $last = $this->get(route('meters.index'))->viewData('lastCngReadings')
            ->firstWhere('compressor_name', 'Phase2 Comp');
        $this->assertNotNull($last);
        $this->assertEquals(210.0, $last['current_meter']);
    }

    public function test_cng_duplicate_blocked_by_database_unique_index(): void
    {
        $owner = $this->owner();
        $cng = $this->product($owner, 'cng');

        $row = [
            'tenant_id' => $owner->tenant_id,
            'station_id' => $cng->station_id,
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 DB Comp',
            'previous_meter' => 0,
            'current_meter' => 10,
            'kg_sold' => 10,
            'rate' => 200,
            'total_amount' => 2000,
            'reading_date' => today()->toDateString(),
            'recorded_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('cng_readings')->insert($row);

        $this->expectException(QueryException::class);
        DB::table('cng_readings')->insert($row);
    }

    public function test_cng_tank_deduction_and_stock_rok_with_tank(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $cng = $this->product($owner, 'cng');
        $cng->update(['current_stock' => 500, 'selling_price' => 200]);

        $tank = FuelTank::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $cng->station_id,
            'product_id' => $cng->id,
            'name' => 'CNG Storage Tank',
            'capacity' => 1000,
            'current_stock' => 80,
            'minimum_stock_alert' => 10,
            'is_active' => true,
        ]);

        // Tank stock (80) is the limit even though product stock is 500.
        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Tank Comp',
            'previous_meter' => 0,
            'current_meter' => 100,
            'reading_date' => today()->toDateString(),
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Insufficient Stock');
        $this->assertEquals(80.0, (float) $tank->fresh()->current_stock);

        // Within tank stock: both tank and product deduct.
        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Tank Comp',
            'previous_meter' => 0,
            'current_meter' => 50,
            'reading_date' => today()->toDateString(),
        ])->assertSessionMissing('limit_modal');
        $this->assertEquals(30.0, (float) $tank->fresh()->current_stock);
        $this->assertEquals(450.0, (float) $cng->fresh()->current_stock);

        // Inactive tank blocks the next reading.
        $tank->update(['is_active' => false]);
        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Tank Comp',
            'previous_meter' => 50,
            'current_meter' => 60,
            'reading_date' => today()->addDay()->toDateString(),
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Tank Inactive');
    }

    public function test_inactive_cng_product_blocked_and_hidden_from_dropdown(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $cng = $this->product($owner, 'cng');

        $this->post(route('products.toggle', $cng));

        $cngIds = $this->get(route('meters.index'))->viewData('cngProducts')->pluck('id');
        $this->assertFalse($cngIds->contains($cng->id));

        $this->post(route('meters.cng'), [
            'product_id' => $cng->id,
            'compressor_name' => 'Phase2 Inactive Comp',
            'previous_meter' => 0,
            'current_meter' => 10,
            'reading_date' => today()->toDateString(),
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Product Inactive');

        $this->assertEquals(0, CngReading::where('compressor_name', 'Phase2 Inactive Comp')->count());
    }
}
