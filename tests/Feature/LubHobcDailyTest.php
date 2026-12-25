<?php

namespace Tests\Feature;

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

class LubHobcDailyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hobc_nozzle_button_and_lub_table_on_record_page(): void
    {
        $slug = 'lubhobc'.uniqid();
        $tenant = Tenant::create(['name' => 'Lub HOBC Station', 'slug' => $slug, 'owner_name' => 'Owner',
            'email' => $slug.'@example.com', 'pump_mode' => 'single', 'station_limit' => 1, 'status' => 'active']);
        // HOBC selected nahi hai — button se on hona chahiye.
        $station = Station::create(['tenant_id' => $tenant->id, 'name' => 'Ghaffar Filling Station', 'code' => 'LH-01',
            'is_active' => true, 'has_petrol' => true, 'has_diesel' => true, 'has_hobc' => false,
            'has_cng' => false, 'has_lubricants' => true]);
        Subscription::create(['tenant_id' => $tenant->id, 'plan_name' => 'Lifetime', 'billing_type' => 'lifetime',
            'amount' => 0, 'starts_at' => now(), 'status' => 'active']);
        $owner = User::create(['tenant_id' => $tenant->id, 'current_station_id' => $station->id, 'name' => 'Owner',
            'email' => $slug.'@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        $this->actingAs($owner)->get(route('nozzle-entry.index'))
            ->assertOk()->assertSee('+ HOBC Nozzle');

        $this->actingAs($owner)->post(route('nozzle-entry.add-hobc'), ['station_id' => $station->id])
            ->assertRedirect();
        $this->assertTrue((bool) $station->fresh()->has_hobc);
        $this->assertDatabaseHas('products', ['tenant_id' => $tenant->id, 'category' => 'hobc', 'is_active' => true]);
        $this->assertDatabaseHas('nozzles', ['tenant_id' => $tenant->id, 'name' => 'HOBC (1)', 'is_active' => true]);

        // HOBC nozzle Daily Entry sheet par nazar aye.
        $this->actingAs($owner)->get(route('nozzle-entry.index'))
            ->assertOk()->assertSee('HOBC (1)')->assertSee('HOBC');

        // Lub sale record page par proper table mein.
        $lub = Product::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'Mobil Oil 1L', 'category' => 'lubricant', 'unit' => 'bottle',
            'purchase_price' => 800, 'selling_price' => 1000, 'current_stock' => 50, 'is_active' => true]);
        Sale::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'invoice_no' => 'LUB-TEST-1', 'sale_type' => 'manual', 'product_id' => $lub->id,
            'quantity' => 3, 'unit_price' => 1000, 'total_amount' => 3000,
            'payment_method' => 'cash', 'status' => 'completed',
            'sold_at' => today(), 'created_by' => $owner->id]);

        $this->actingAs($owner)->get(route('daily-entries-record.index', ['date' => today()->toDateString()]))
            ->assertOk()->assertSee('Lub Items')->assertSee('Mobil Oil 1L')
            ->assertSee('LUB-TEST-1')->assertSee('Lub Total')->assertSee('3,000.00');
        $this->actingAs($owner)->get(route('daily-entries-record.print', ['date' => today()->toDateString()]))
            ->assertOk()->assertSee('Lub Items')->assertSee('Mobil Oil 1L');
    }
}
