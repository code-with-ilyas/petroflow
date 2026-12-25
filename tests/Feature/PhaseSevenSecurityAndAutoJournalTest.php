<?php

namespace Tests\Feature;

use App\Models\Nozzle;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseSevenSecurityAndAutoJournalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pump_operator_is_blocked_from_restricted_routes(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $station = $owner->accessibleStations()->firstOrFail();

        $operator = User::create([
            'tenant_id' => $owner->tenant_id,
            'current_station_id' => $station->id,
            'name' => 'Operator 1',
            'email' => 'operator_sec@pso-erp.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $operator->assignRole('Pump Operator');
        $operator->stations()->attach($station->id, ['is_primary' => true]);

        $this->actingAs($operator);

        // Allowed
        $this->get(route('dashboard'))->assertStatus(200);
        $this->get(route('cash-sale.index'))->assertStatus(200);
        $this->get(route('meters.index'))->assertStatus(200);

        // Blocked by Spatie permission middleware
        $this->get(route('accounting.index'))->assertStatus(403);
        $this->get(route('employees.index'))->assertStatus(403);
        $this->get(route('purchases.index'))->assertStatus(403);
        $this->get(route('reports.index'))->assertStatus(403);
    }

    public function test_meter_reading_automatically_posts_journal_entry(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $nozzle = Nozzle::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $prev = (float) $nozzle->current_reading;

        $this->post(route('meters.reading'), [
            'nozzle_id' => $nozzle->id,
            'current_reading' => $prev + 50,
            'reading_date' => '2026-11-28',
            'shift_label' => 'Evening',
        ])->assertRedirect();

        $sale = Sale::where('tenant_id', $owner->tenant_id)
            ->where('sale_type', 'meter')
            ->latest('id')
            ->firstOrFail();

        $this->assertDatabaseHas('journal_entries', [
            'tenant_id' => $owner->tenant_id,
            'reference_type' => Sale::class,
            'reference_id' => $sale->id,
            'status' => 'posted',
        ]);
    }
}
