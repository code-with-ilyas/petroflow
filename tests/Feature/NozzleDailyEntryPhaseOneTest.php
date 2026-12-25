<?php

namespace Tests\Feature;

use App\Models\Dispenser;
use App\Models\FuelTank;
use App\Models\MeterReading;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Phase 1 Daily Sale Flow: nozzle sheet, test litre, shift setting, HOBC, 12 setup. */
class NozzleDailyEntryPhaseOneTest extends TestCase
{
    use DatabaseTransactions;

    private function makeOwner(array $types = ['petrol', 'diesel', 'hobc']): array
    {
        $slug = 'nozzle'.uniqid();
        $tenant = Tenant::create([
            'name' => 'Nozzle Test Station', 'slug' => $slug, 'owner_name' => 'Owner',
            'email' => $slug.'@example.com', 'pump_mode' => 'single', 'station_limit' => 1, 'status' => 'active',
        ]);
        $station = Station::create([
            'tenant_id' => $tenant->id, 'name' => 'Nozzle Test Station', 'code' => 'NZ-01', 'is_active' => true,
            'has_petrol' => in_array('petrol', $types, true),
            'has_diesel' => in_array('diesel', $types, true),
            'has_hobc' => in_array('hobc', $types, true),
            'has_cng' => false, 'has_lubricants' => false,
        ]);
        Subscription::create([
            'tenant_id' => $tenant->id, 'plan_name' => 'Lifetime Plan', 'billing_type' => 'lifetime',
            'amount' => 0, 'starts_at' => now(), 'status' => 'active',
        ]);
        $owner = User::create([
            'tenant_id' => $tenant->id, 'current_station_id' => $station->id, 'name' => 'Owner',
            'email' => $slug.'@example.com', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        return [$tenant, $station, $owner];
    }

    private function product($tenant, $station, string $category, float $stock = 10000, float $price = 300): Product
    {
        return Product::create([
            'tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => ucfirst($category).' Product', 'category' => $category, 'unit' => 'Litre',
            'purchase_price' => 250, 'selling_price' => $price, 'current_stock' => $stock, 'is_active' => true,
        ]);
    }

    private function nozzle($tenant, $station, Product $product, int $number, float $reading = 1000, bool $active = true): Nozzle
    {
        $dispenser = Dispenser::firstOrCreate(
            ['tenant_id' => $tenant->id, 'station_id' => $station->id, 'name' => 'Dispenser 1'],
            ['code' => 'DISP-1', 'is_active' => true]
        );
        $tank = FuelTank::firstOrCreate(
            ['tenant_id' => $tenant->id, 'station_id' => $station->id, 'product_id' => $product->id],
            ['name' => $product->name.' Tank', 'capacity' => 20000, 'current_stock' => $product->current_stock, 'is_active' => true]
        );

        return Nozzle::create([
            'tenant_id' => $tenant->id, 'station_id' => $station->id, 'dispenser_id' => $dispenser->id,
            'tank_id' => $tank->id, 'product_id' => $product->id,
            'name' => ucfirst($product->category).' Nozzle '.$number, 'nozzle_number' => $number,
            'current_reading' => $reading, 'is_active' => $active,
        ]);
    }

    public function test_sheet_shows_active_nozzles_only_with_hobc_and_setting(): void
    {
        [$tenant, $station, $owner] = $this->makeOwner();
        $this->nozzle($tenant, $station, $this->product($tenant, $station, 'diesel'), 1);
        $this->nozzle($tenant, $station, $this->product($tenant, $station, 'hobc'), 2);
        $this->nozzle($tenant, $station, $this->product($tenant, $station, 'petrol'), 3, 1000, false);

        $this->actingAs($owner)->get(route('nozzle-entry.index'))->assertOk()
            ->assertSee('Daily Nozzle Entry')->assertSee('One Shift')->assertSee('Shift Wise')
            ->assertSee('HOBC')->assertSee('Diesel Nozzle 1')->assertSee('Manage Nozzles')->assertSee('Petrol Nozzle 3')->assertSee('Activate')->assertDontSee('Step 1')->assertDontSee('Step 2')->assertDontSee('Step 3');
    }

    public function test_save_calculates_net_after_test_and_updates_stock_once(): void
    {
        [$tenant, $station, $owner] = $this->makeOwner();
        $diesel = $this->product($tenant, $station, 'diesel', 5000, 300);
        $nozzle = $this->nozzle($tenant, $station, $diesel, 1, 1000);

        $payload = [
            'station_id' => $station->id, 'reading_date' => today()->toDateString(),
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1100, 'test_quantity' => 5]],
        ];
        $this->actingAs($owner)->post(route('nozzle-entry.store'), $payload)->assertSessionHas('status');

        $reading = MeterReading::where('nozzle_id', $nozzle->id)->firstOrFail();
        $this->assertSame('100.00', (string) $reading->gross_quantity);
        $this->assertSame('5.00', (string) $reading->test_quantity);
        $this->assertSame('95.00', (string) $reading->quantity_sold);
        $this->assertSame('Daily', $reading->shift_label);
        $this->assertEqualsWithDelta(4905, (float) $diesel->fresh()->current_stock, 0.01);
        $this->assertEqualsWithDelta(1100, (float) $nozzle->fresh()->current_reading, 0.01);
        $this->assertSame(1, Sale::where('tenant_id', $tenant->id)->where('sale_type', 'meter')->count());

        // Dobara save = duplicate, sale double nahi.
        $this->actingAs($owner)->post(route('nozzle-entry.store'), $payload)->assertSessionHas('limit_modal');
        $this->assertSame(1, MeterReading::where('nozzle_id', $nozzle->id)->count());
    }

    public function test_shift_wise_setting_uses_selected_shift(): void
    {
        [$tenant, $station, $owner] = $this->makeOwner();
        $nozzle = $this->nozzle($tenant, $station, $this->product($tenant, $station, 'petrol'), 1, 500);

        $this->actingAs($owner)->post(route('nozzle-entry.mode'), [
            'station_id' => $station->id, 'nozzle_entry_mode' => 'shift_wise',
        ])->assertSessionHas('status');
        $this->assertSame('shift_wise', $station->fresh()->nozzle_entry_mode);

        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => today()->toDateString(), 'shift_label' => 'Evening',
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 550, 'test_quantity' => 0]],
        ])->assertSessionHas('status');
        $this->assertSame('Evening', MeterReading::where('nozzle_id', $nozzle->id)->firstOrFail()->shift_label);
    }

    public function test_setup_creates_twelve_deactive_nozzles_and_hobc_is_selectable_type(): void
    {
        [$tenant, $station, $owner] = $this->makeOwner();
        $this->product($tenant, $station, 'diesel');
        $this->product($tenant, $station, 'hobc');

        $this->assertTrue($tenant->fresh()->hasFuelType('hobc'));
        $this->assertContains('hobc', $tenant->fresh()->allowedProductCategories());

        $this->actingAs($owner)->post(route('nozzle-entry.setup'), ['station_id' => $station->id])
            ->assertSessionHas('status');
        $this->assertSame(12, Nozzle::where('station_id', $station->id)->count());
        $this->assertSame(0, Nozzle::where('station_id', $station->id)->where('is_active', true)->count());
        $this->assertTrue(Nozzle::where('station_id', $station->id)->whereHas('product', fn ($q) => $q->where('category', 'hobc'))->exists());
    }

    public function test_test_litre_cannot_exceed_sales(): void
    {
        [$tenant, $station, $owner] = $this->makeOwner();
        $nozzle = $this->nozzle($tenant, $station, $this->product($tenant, $station, 'diesel'), 1, 1000);

        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => today()->toDateString(),
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1010, 'test_quantity' => 20]],
        ])->assertSessionHas('limit_modal');
        $this->assertSame(0, MeterReading::where('nozzle_id', $nozzle->id)->count());
    }
}
