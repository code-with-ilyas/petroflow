<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PhaseOneMultiTenancyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_six_roles_are_seeded(): void
    {
        $expectedRoles = [
            'Super Admin',
            'Business Owner',
            'Station Manager',
            'Accountant',
            'Cashier',
            'Pump Operator',
        ];

        foreach ($expectedRoles as $role) {
            $this->assertTrue(Role::where('name', $role)->exists(), "Missing role: {$role}");
        }
    }

    public function test_single_pump_and_multi_pump_station_limits_are_enforced(): void
    {
        $singleTenant = Tenant::where('slug', 'al-noor-petrol-pump')->firstOrFail();
        $this->assertTrue($singleTenant->isSinglePump());
        $this->assertFalse($singleTenant->canAddStation());

        $multiTenant = Tenant::where('slug', 'pso-highway-network')->firstOrFail();
        $this->assertTrue($multiTenant->isMultiPump());
        $this->assertTrue($multiTenant->canAddStation()); // 2 of 3 used

        Station::create([
            'tenant_id' => $multiTenant->id,
            'name' => 'City Branch',
            'code' => 'PHN-03',
            'is_active' => true,
        ]);

        $this->assertFalse($multiTenant->fresh()->canAddStation()); // 3 of 3 used
    }

    public function test_cross_tenant_and_unassigned_station_access_is_blocked(): void
    {
        $singleTenant = Tenant::where('slug', 'al-noor-petrol-pump')->firstOrFail();
        $multiTenant = Tenant::where('slug', 'pso-highway-network')->firstOrFail();

        $singleStation = $singleTenant->stations()->firstOrFail();
        $multiStations = $multiTenant->stations()->get();

        $singleOwner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->assertTrue($singleOwner->hasStationAccess($singleStation));
        $this->assertFalse($singleOwner->hasStationAccess($multiStations->first()));

        $cashier = User::create([
            'tenant_id' => $multiTenant->id,
            'current_station_id' => $multiStations[0]->id,
            'name' => 'Branch Cashier',
            'email' => 'cashier_test@pso-erp.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $cashier->assignRole('Cashier');
        $cashier->stations()->attach($multiStations[0]->id, ['is_primary' => true]);

        $this->assertTrue($cashier->hasStationAccess($multiStations[0]));
        $this->assertFalse($cashier->hasStationAccess($multiStations[1]));
    }

    public function test_lifetime_and_expiring_subscription_grace_period_logic(): void
    {
        $tenant = Tenant::where('slug', 'al-noor-petrol-pump')->firstOrFail();
        $lifetime = $tenant->latestSubscription;
        $this->assertTrue($lifetime->isLifetime());
        $this->assertTrue($lifetime->isAccessible());

        $inGrace = new Subscription([
            'billing_type' => 'expiring',
            'starts_at' => now()->subDays(33),
            'expires_at' => now()->subDays(3),
            'grace_ends_at' => now()->addDays(4),
            'status' => 'grace_period',
        ]);
        $this->assertTrue($inGrace->inGracePeriod());
        $this->assertTrue($inGrace->isAccessible());

        $pastGrace = new Subscription([
            'billing_type' => 'expiring',
            'starts_at' => now()->subDays(40),
            'expires_at' => now()->subDays(10),
            'grace_ends_at' => now()->subDays(3),
            'status' => 'active',
        ]);
        $this->assertFalse($pastGrace->inGracePeriod());
        $this->assertFalse($pastGrace->isAccessible());
    }
}
