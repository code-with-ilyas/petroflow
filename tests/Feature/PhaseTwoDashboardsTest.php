<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseTwoDashboardsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_login_redirects_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'net3ilyas@gmail.com',
            'password' => 'Faizan123@!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertStatus(200)->assertSee('Super Admin Dashboard');
        $this->get(route('admin.tenants.index'))->assertStatus(200)->assertSee('Create New Client Tenant');
    }

    public function test_single_pump_owner_sees_single_dashboard_without_branch_management(): void
    {
        $response = $this->post('/login', [
            'email' => 'single@pso-erp.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Single Pump Mode')
            ->assertDontSee('Branches / Stations');

        $this->get('/stations')->assertStatus(404);
    }

    public function test_multi_pump_owner_can_switch_stations_while_only_super_admin_adds_stations(): void
    {
        $this->post('/login', [
            'email' => 'multi@pso-erp.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Multi-Pump Mode')
            ->assertDontSee('Manage Branches');

        $tenant = Tenant::where('slug', 'pso-highway-network')->firstOrFail();
        $firstStation = $tenant->stations()->firstOrFail();

        $this->post(route('stations.switch'), ['station_id' => $firstStation->id])
            ->assertRedirect();

        $this->post(route('stations.switch'), ['station_id' => 'all'])
            ->assertRedirect()
            ->assertSessionHas('selected_station_id', 'all');

        // Only Super Admin can add stations for a client within limit
        $admin = User::where('email', 'net3ilyas@gmail.com')->firstOrFail();
        $this->actingAs($admin);

        $this->post(route('admin.tenants.stations.store', $tenant), [
            'name' => 'City Center Pump',
            'code' => 'PHN-03',
        ])->assertRedirect();

        // 4th station must trigger Station Limit Reached modal
        $this->post(route('admin.tenants.stations.store', $tenant), [
            'name' => 'Fourth Pump',
            'code' => 'PHN-04',
        ])->assertRedirect()->assertSessionHas('limit_modal');
    }
}
