<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Super Admin can delete an extra client account from the Clients page
 * so it no longer shows there. The tenant is soft-deleted (data kept,
 * restorable) and its users are deactivated so they cannot log in.
 * The Super Admin's own account can never be deleted this way.
 */
class SuperAdminAccountDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private function superAdmin(): User
    {
        $admin = User::create([
            'name' => 'Delete Test Super Admin',
            'email' => 'delete-test-admin@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    private function tenantWithOwner(string $slug): array
    {
        $tenant = Tenant::create([
            'name' => ucfirst($slug).' Extra Pump',
            'slug' => $slug.'-delete-test',
            'owner_name' => 'Extra Owner',
            'email' => $slug.'-extra@example.com',
            'pump_mode' => 'single',
            'station_limit' => 1,
            'status' => 'active',
        ]);

        $station = Station::create([
            'tenant_id' => $tenant->id,
            'name' => $tenant->name,
            'code' => strtoupper(substr($slug, 0, 3)).'-DEL',
            'is_active' => true,
            'has_petrol' => true,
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
            'name' => 'Extra Owner',
            'email' => $slug.'-extra@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        return [$tenant, $owner];
    }

    public function test_super_admin_deletes_extra_account_and_it_disappears_from_page(): void
    {
        [$tenant, $owner] = $this->tenantWithOwner('extraone');

        $this->actingAs($this->superAdmin());

        // Delete button is on the Clients page.
        $this->get(route('admin.tenants.index'))
            ->assertOk()
            ->assertSee('Delete Account')
            ->assertSee('extraone-extra@example.com');

        $this->delete(route('admin.tenants.destroy', $tenant))
            ->assertRedirect()
            ->assertSessionHas('status');

        // Gone from the page/list, but soft-deleted so data is kept.
        $this->assertNull(Tenant::find($tenant->id));
        $this->assertNotNull(Tenant::withTrashed()->find($tenant->id)?->deleted_at);
        $this->get(route('admin.tenants.index'))
            ->assertOk()
            ->assertDontSee('extraone-extra@example.com');

        // Its users are deactivated and cannot use the software.
        $this->assertFalse((bool) $owner->fresh()->is_active);
        $this->actingAs($owner->fresh());
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertTrue(AuditLog::where('tenant_id', $tenant->id)
            ->where('action', 'tenant.deleted')->exists());
    }

    public function test_super_admin_own_account_cannot_be_deleted(): void
    {
        [$tenant] = $this->tenantWithOwner('ownacct');

        $adminInTenant = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Tenant Super Admin',
            'email' => 'ownacct-admin@example.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $adminInTenant->assignRole('Super Admin');

        $this->actingAs($adminInTenant);
        $this->delete(route('admin.tenants.destroy', $tenant))
            ->assertRedirect()
            ->assertSessionHasErrors('tenant');

        $this->assertNotNull(Tenant::find($tenant->id));
    }

    public function test_client_owner_cannot_delete_accounts(): void
    {
        [$tenant, $owner] = $this->tenantWithOwner('clienttry');
        [$otherTenant] = $this->tenantWithOwner('otherextra');

        $this->actingAs($owner);
        $this->delete(route('admin.tenants.destroy', $otherTenant))->assertForbidden();

        $this->assertNotNull(Tenant::find($tenant->id));
        $this->assertNotNull(Tenant::find($otherTenant->id));
    }
}
