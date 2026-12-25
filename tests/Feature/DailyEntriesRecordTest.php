<?php

namespace Tests\Feature;

use App\Models\CashBookEntry;
use App\Models\Customer;
use App\Models\Dispenser;
use App\Models\DailySalePayment;
use App\Models\MeterReading;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DailyEntriesRecordTest extends TestCase
{
    use DatabaseTransactions;

    public function test_daily_entries_record_page_and_print_show_complete_data(): void
    {
        $slug = 'record'.uniqid();
        $tenant = Tenant::create(['name' => 'Record Station', 'slug' => $slug, 'owner_name' => 'Owner',
            'email' => $slug.'@example.com', 'pump_mode' => 'single', 'station_limit' => 1, 'status' => 'active']);
        $station = Station::create(['tenant_id' => $tenant->id, 'name' => 'Ghaffar Filling Station', 'code' => 'RC-01',
            'is_active' => true, 'has_petrol' => true, 'has_diesel' => true, 'has_hobc' => true,
            'has_cng' => false, 'has_lubricants' => true]);
        Subscription::create(['tenant_id' => $tenant->id, 'plan_name' => 'Lifetime', 'billing_type' => 'lifetime',
            'amount' => 0, 'starts_at' => now(), 'status' => 'active']);
        $owner = User::create(['tenant_id' => $tenant->id, 'current_station_id' => $station->id, 'name' => 'Owner',
            'email' => $slug.'@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        $date = today()->toDateString();
        $product = Product::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'High Speed Diesel', 'category' => 'diesel', 'unit' => 'litre',
            'purchase_price' => 250, 'selling_price' => 280, 'current_stock' => 5000, 'is_active' => true]);
        $dispenser = Dispenser::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'Dispenser 1', 'code' => 'D-01', 'is_active' => true]);
        $nozzle = Nozzle::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'dispenser_id' => $dispenser->id,
            'product_id' => $product->id, 'name' => 'Diesel (1)', 'nozzle_number' => 1,
            'current_reading' => 1100, 'is_active' => true]);
        MeterReading::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'nozzle_id' => $nozzle->id, 'product_id' => $product->id,
            'previous_reading' => 1000, 'current_reading' => 1100, 'gross_quantity' => 100,
            'test_quantity' => 2, 'quantity_sold' => 98, 'rate' => 280, 'total_amount' => 27440,
            'reading_date' => $date, 'shift_label' => 'Daily', 'recorded_by' => $owner->id]);
        $customer = Customer::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'Al-Karam Logistics', 'is_active' => true]);
        DailySalePayment::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'sale_date' => $date, 'shift_label' => 'Daily', 'fuel_total' => 27440, 'lub_total' => 1560,
            'total_amount' => 29000, 'cash_amount' => 20000, 'pso_card_amount' => 5000,
            'bank_amount' => 1000, 'udhar_amount' => 3000, 'customer_id' => $customer->id,
            'created_by' => $owner->id]);
        CashBookEntry::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'entry_date' => $date, 'party_name' => 'Telenor Receiving', 'entry_type' => 'Telenor Receiving',
            'debit' => 500, 'credit' => 0, 'created_by' => $owner->id]);

        $this->actingAs($owner)->get(route('daily-entries-record.index', ['date' => $date]))
            ->assertOk()->assertSee('Daily Entries Record')->assertSee('Diesel (1)')
            ->assertSee('98.00')->assertSee('29,000.00')->assertSee('Al-Karam Logistics')
            ->assertSee('Telenor Receiving')->assertSee('Din Ka Total')->assertSee('Print A4');

        $this->actingAs($owner)->get(route('daily-entries-record.print', ['date' => $date]))
            ->assertOk()->assertSee('Daily Entries Record')->assertSee('Diesel (1)')
            ->assertSee('29,000.00')->assertSee('Din Ka Total');

        // Sidebar link Daily Entry ke sath
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertSee('Daily Entries Record');
    }
}
