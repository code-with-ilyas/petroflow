<?php

namespace Tests\Feature;

use App\Models\CashBookEntryName;
use App\Models\Customer;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UdharCashBookEntryNamesTest extends TestCase
{
    use DatabaseTransactions;

    private function setupStation(): array
    {
        $slug = 'udhar'.uniqid();
        $tenant = Tenant::create(['name' => 'Udhar Station', 'slug' => $slug, 'owner_name' => 'Owner',
            'email' => $slug.'@example.com', 'pump_mode' => 'single', 'station_limit' => 1, 'status' => 'active']);
        $station = Station::create(['tenant_id' => $tenant->id, 'name' => 'Udhar Station', 'code' => 'UD-01',
            'is_active' => true, 'has_petrol' => true, 'has_diesel' => true, 'has_hobc' => false,
            'has_cng' => false, 'has_lubricants' => true]);
        Subscription::create(['tenant_id' => $tenant->id, 'plan_name' => 'Lifetime', 'billing_type' => 'lifetime',
            'amount' => 0, 'starts_at' => now(), 'status' => 'active']);
        $owner = User::create(['tenant_id' => $tenant->id, 'current_station_id' => $station->id, 'name' => 'Owner',
            'email' => $slug.'@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        return [$tenant, $station, $owner];
    }

    public function test_udhar_dropdown_scrolls_and_daily_entry_after_dashboard(): void
    {
        [$tenant, $station, $owner] = $this->setupStation();
        Customer::create(['tenant_id' => $tenant->id, 'station_id' => $station->id, 'name' => 'Al-Karam Logistics', 'is_active' => true]);

        $this->actingAs($owner)->get(route('cash-sale.index'))->assertOk()
            ->assertSee('udharCustomerList', false)->assertSee('max-h-52 overflow-y-auto', false)
            ->assertSee('Al-Karam Logistics');

        $html = $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertSee('Daily Entry')->assertSee('Cash Book Entry Names')->assertDontSee('Daily Nozzle Entry')
            ->getContent();
        $this->assertLessThan(strpos($html, 'Daily Entry'), strpos($html, '>Dashboard<'));
        $this->assertLessThan(strpos($html, 'Products &amp; Prices'), strpos($html, 'Cash Book Entry Names'));
    }

    public function test_entry_names_crud_and_cash_book_manual_name_saved_once(): void
    {
        [, $station, $owner] = $this->setupStation();
        $date = today()->toDateString();

        $this->actingAs($owner)->post(route('cash-book-entry-names.store'), [
            'station_id' => $station->id, 'name' => 'Telenor Receiving', 'entry_type' => 'Telenor Receiving',
        ])->assertRedirect(route('cash-book-entry-names.index'));
        $name = CashBookEntryName::where('name', 'Telenor Receiving')->firstOrFail();

        // Cash Book dropdown suggestions mein naam ayega
        $this->actingAs($owner)->get(route('cash-book.index', ['date' => $date]))->assertOk()->assertSee('Telenor Receiving');

        // Manually likha naya naam khud table mein save (one-time pass)
        $this->actingAs($owner)->post(route('cash-book.store'), [
            'station_id' => $station->id, 'entry_date' => $date,
            'entries' => [['party_name' => 'New Manual Party', 'entry_type' => 'Cash', 'debit' => 500, 'credit' => 0]],
        ])->assertRedirect();
        $this->assertDatabaseHas('cash_book_entry_names', ['name' => 'New Manual Party', 'station_id' => $station->id]);
        $this->actingAs($owner)->get(route('cash-book.index', ['date' => $date]))->assertOk()->assertSee('New Manual Party');

        // Edit / deactivate / delete
        $this->actingAs($owner)->post(route('cash-book-entry-names.update', $name->id), [
            'name' => 'Telenor Cash', 'entry_type' => 'Cash', 'description' => 'Daily',
        ])->assertRedirect();
        $this->assertDatabaseHas('cash_book_entry_names', ['id' => $name->id, 'name' => 'Telenor Cash']);
        $this->actingAs($owner)->post(route('cash-book-entry-names.toggle', $name->id))->assertRedirect();
        $this->assertDatabaseHas('cash_book_entry_names', ['id' => $name->id, 'is_active' => 0]);
        $this->actingAs($owner)->delete(route('cash-book-entry-names.destroy', $name->id))->assertRedirect();
        $this->assertDatabaseMissing('cash_book_entry_names', ['id' => $name->id]);
    }
}
