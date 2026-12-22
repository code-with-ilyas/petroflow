<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Manual customer add (walk-in ke ilawa): prominent Add Customer,
 * CNIC/address, opening udhar journal, duplicate phone rok.
 */
class ManualCustomerAddTest extends TestCase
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

    public function test_add_customer_with_opening_balance_posts_journal_and_audit(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->post(route('customers.store'), [
            'station_id' => $this->station($owner)->id,
            'name' => 'Manual Fleet Customer',
            'phone' => '0300-7776655',
            'cnic' => '35202-1234567-1',
            'address' => 'Main GT Road',
            'vehicle_no' => 'LEA-7777',
            'credit_limit' => 200000,
            'opening_balance' => 45000,
        ])->assertRedirect()->assertSessionHas('status');

        $customer = Customer::where('tenant_id', $owner->tenant_id)
            ->where('phone', '0300-7776655')->firstOrFail();
        $this->assertSame('35202-1234567-1', $customer->cnic);
        $this->assertSame('Main GT Road', $customer->address);
        $this->assertEquals(45000.0, (float) $customer->balance);

        $journal = JournalEntry::where('tenant_id', $owner->tenant_id)
            ->where('reference_type', Customer::class)
            ->where('reference_id', $customer->id)->firstOrFail();
        $this->assertEquals(45000.0, (float) $journal->lines()->sum('debit'));
        $this->assertEquals(45000.0, (float) $journal->lines()->sum('credit'));

        $this->assertTrue(AuditLog::where('tenant_id', $owner->tenant_id)
            ->where('action', 'customer.create')
            ->where('model_id', $customer->id)->exists());

        // Immediately visible on customers page + sale dropdown.
        $this->get(route('customers.index'))->assertOk()
            ->assertSee('+ Add Customer')
            ->assertSee('Manual Fleet Customer');
        $this->get(route('sales.index'))->assertOk()
            ->assertSee('Manual Fleet Customer')
            ->assertSee('+ Add Customer');
    }

    public function test_add_customer_without_opening_balance_has_no_journal(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->post(route('customers.store'), [
            'station_id' => $this->station($owner)->id,
            'name' => 'Fresh Customer No Udhar',
            'phone' => '0300-7776600',
            'credit_limit' => 50000,
        ])->assertRedirect()->assertSessionHas('status');

        $customer = Customer::where('phone', '0300-7776600')->firstOrFail();
        $this->assertEquals(0.0, (float) $customer->balance);
        $this->assertFalse(JournalEntry::where('reference_type', Customer::class)
            ->where('reference_id', $customer->id)->exists());
    }

    public function test_duplicate_phone_in_same_tenant_is_rejected(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $payload = [
            'station_id' => $this->station($owner)->id,
            'name' => 'Duplicate Phone One',
            'phone' => '0300-7776611',
            'credit_limit' => 10000,
        ];
        $this->post(route('customers.store'), $payload)->assertSessionHas('status');

        $payload['name'] = 'Duplicate Phone Two';
        $this->post(route('customers.store'), $payload)
            ->assertSessionHasErrors('phone');
        $this->assertSame(1, Customer::where('tenant_id', $owner->tenant_id)
            ->where('phone', '0300-7776611')->count());
    }

    public function test_action_buttons_render_one_line_classes(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->get(route('products.index'))->assertOk()
            ->assertSee('action-row', false)
            ->assertSee('btn-action btn-edit', false)
            ->assertSee('btn-deactivate', false)
            ->assertDontSee('flex flex-wrap items-center gap-1.5 text-xs', false);
    }

    public function test_customer_delete_allowed_without_history_and_blocked_with_balance(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $station = $this->station($owner);

        $clean = Customer::create(['tenant_id'=>$owner->tenant_id,'station_id'=>$station->id,'name'=>'Delete Clean Customer','balance'=>0,'credit_limit'=>0,'is_active'=>true]);
        $this->get(route('customers.index'))->assertOk()->assertSee('btn-delete', false);
        $this->delete(route('customers.destroy', $clean))->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseMissing('customers', ['id'=>$clean->id]);

        $udhar = Customer::create(['tenant_id'=>$owner->tenant_id,'station_id'=>$station->id,'name'=>'Delete Blocked Customer','balance'=>5000,'credit_limit'=>10000,'is_active'=>true]);
        $this->delete(route('customers.destroy', $udhar))->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseHas('customers', ['id'=>$udhar->id,'is_active'=>0]);
    }
}
