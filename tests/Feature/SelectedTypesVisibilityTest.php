<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Selected-types-only visibility: a client who did not select CNG
 * must not see any mention of CNG in dashboard, sidebar, settings,
 * meters or products — the section is absent, not disabled.
 */
class SelectedTypesVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    private function tenantWithOwner(array $types, string $slug): array
    {
        $tenant = Tenant::create([
            'name' => ucfirst($slug).' Filling Station',
            'slug' => $slug.'-types-test',
            'owner_name' => 'Types Owner',
            'email' => $slug.'-types@example.com',
            'pump_mode' => 'single',
            'station_limit' => 1,
            'status' => 'active',
        ]);

        $station = Station::create([
            'tenant_id' => $tenant->id,
            'name' => $tenant->name,
            'code' => strtoupper(substr($slug, 0, 3)).'-01',
            'is_active' => true,
            'has_petrol' => in_array('petrol', $types, true),
            'has_diesel' => in_array('diesel', $types, true),
            'has_cng' => in_array('cng', $types, true),
            'has_lubricants' => in_array('lubricants', $types, true),
        ]);

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_name' => 'Lifetime Plan',
            'billing_type' => 'lifetime',
            'amount' => 0,
            'starts_at' => now(),
            'status' => 'active',
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'current_station_id' => $station->id,
            'name' => 'Types Owner',
            'email' => $slug.'-types@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        return [$tenant, $owner];
    }

    public function test_client_without_cng_sees_no_cng_anywhere(): void
    {
        [, $owner] = $this->tenantWithOwner(['petrol', 'diesel', 'lubricants'], 'nocng');

        $this->actingAs($owner);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('CNG');
        $this->get(route('meters.index'))->assertOk()->assertDontSee('CNG');
        $this->get(route('site-settings.index'))->assertOk()->assertDontSee('CNG');
        $this->get(route('products.index'))->assertOk()->assertDontSee('CNG');
        $this->get(route('customers.index'))->assertOk()->assertDontSee('CNG');
        $this->get(route('stock-ledger.index'))->assertOk()->assertDontSee('CNG');

        // Route itself is blocked, not just the link hidden.
        $this->post(route('meters.cng'), [
            'product_id' => 1,
            'compressor_name' => 'Comp-1',
            'previous_meter' => 0,
            'current_meter' => 10,
            'reading_date' => today()->toDateString(),
        ])->assertForbidden();

        // Creating a CNG product is rejected by validation.
        $stationId = $owner->current_station_id;
        $this->post(route('products.store'), [
            'station_id' => $stationId,
            'name' => 'Sneaky CNG',
            'category' => 'cng',
            'unit' => 'Kg',
            'purchase_price' => 180,
            'selling_price' => 210,
        ])->assertSessionHasErrors('category');
    }

    public function test_client_with_cng_sees_cng_sections(): void
    {
        [, $owner] = $this->tenantWithOwner(['petrol', 'diesel', 'cng', 'lubricants'], 'withcng');

        $this->actingAs($owner);
        $this->get(route('dashboard'))->assertOk()->assertSee('CNG');
        $this->get(route('meters.index'))->assertOk()->assertSee('CNG');
    }

    public function test_client_without_lubricants_sees_no_lubricant_sections(): void
    {
        [, $owner] = $this->tenantWithOwner(['petrol', 'diesel'], 'nolube');

        $this->actingAs($owner);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Lubricants');
        $this->get(route('products.index'))->assertOk()->assertDontSee('Lubricant');
    }

    public function test_super_admin_can_edit_selected_types(): void
    {
        [$tenant] = $this->tenantWithOwner(['petrol', 'diesel', 'lubricants'], 'editable');
        $this->assertFalse($tenant->hasFuelType('cng'));

        $superAdmin = User::whereNull('tenant_id')->first()
            ?? User::role('Super Admin')->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('admin.tenants.types', $tenant), [
                'has_petrol' => 1,
                'has_diesel' => 1,
                'has_cng' => 1,
                'has_lubricants' => 1,
            ])->assertRedirect();

        $this->assertTrue($tenant->fresh()->hasFuelType('cng'));

        $this->actingAs($superAdmin)
            ->post(route('admin.tenants.types', $tenant), [
                'has_petrol' => 1,
            ])->assertRedirect();

        $this->assertSame(['petrol'], $tenant->fresh()->fuelTypes());
    }
}
