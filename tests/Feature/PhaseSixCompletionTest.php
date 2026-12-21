<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseSixCompletionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_can_create_employee_with_role_and_station_assignment(): void
    {
        $owner = User::where('email', 'multi@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $stations = $owner->accessibleStations();

        $this->post(route('employees.store'), [
            'name' => 'Pump Cashier 1',
            'email' => 'cashier_new@pso-erp.com',
            'role' => 'Cashier',
            'station_ids' => [$stations->first()->id],
            'password' => 'password123',
        ])->assertRedirect();

        $employee = User::where('email', 'cashier_new@pso-erp.com')->firstOrFail();
        $this->assertTrue($employee->hasRole('Cashier'));
        $this->assertTrue($employee->hasStationAccess($stations->first()));
    }

    public function test_owner_can_create_custom_role_assign_limited_permissions_and_restrict_employee(): void
    {
        $owner = User::where('email', 'multi@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        // Create a custom role with ONLY sales.view and sales.create
        $this->post(route('employees.roles.store'), [
            'name' => 'Fuel Attendant',
            'permissions' => ['sales.view', 'sales.create'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $stations = $owner->accessibleStations();

        // Assign a new employee to that custom role
        $this->post(route('employees.store'), [
            'name' => 'Attendant Ali',
            'email' => 'attendant_ali@pso-erp.com',
            'role' => 'Fuel Attendant',
            'station_ids' => [$stations->first()->id],
            'password' => 'password123',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendant = User::where('email', 'attendant_ali@pso-erp.com')->firstOrFail();

        // Attendant can access Sales, but is blocked (403) from Employees, Accounting, and Purchases
        $this->actingAs($attendant);
        $this->get(route('sales.index'))->assertStatus(200);
        $this->get(route('employees.index'))->assertStatus(403);
        $this->get(route('accounting.index'))->assertStatus(403);
        $this->get(route('purchases.index'))->assertStatus(403);
    }

    public function test_credit_sale_checks_limit_and_auto_posts_journal_entry(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $customer = Customer::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $product = Product::where('tenant_id', $owner->tenant_id)->where('category', 'engine_oil')->firstOrFail();

        $initialBalance = (float) $customer->balance;

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'payment_method' => 'credit',
        ])->assertRedirect();

        $this->assertEquals($initialBalance + 10000, (float) $customer->fresh()->balance);

        $sale = Sale::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
        $this->assertDatabaseHas('journal_entries', [
            'tenant_id' => $owner->tenant_id,
            'reference_type' => Sale::class,
            'reference_id' => $sale->id,
            'status' => 'posted',
        ]);

        // Exceeding credit limit must show Credit Limit Exceeded modal
        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantity' => 100,
            'unit_price' => 5000,
            'payment_method' => 'credit',
        ])->assertRedirect()->assertSessionHas('limit_modal');

        $this->get(route('sales.index'))
            ->assertStatus(200)
            ->assertSee('Credit Limit Exceeded')
            ->assertSee('Update Limit / Receive Payment');
    }

    public function test_funds_transfer_pdf_report_and_super_admin_backup_work(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $cash = FinancialAccount::where('tenant_id', $owner->tenant_id)->where('type', 'cash')->firstOrFail();
        $bank = FinancialAccount::where('tenant_id', $owner->tenant_id)->where('type', 'bank')->firstOrFail();

        $initialCash = (float) $cash->balance;
        $initialBank = (float) $bank->balance;

        $this->post(route('finance.transfer'), [
            'from_account_id' => $cash->id,
            'to_account_id' => $bank->id,
            'amount' => 10000,
        ])->assertRedirect();

        $this->assertEquals($initialCash - 10000, (float) $cash->fresh()->balance);
        $this->assertEquals($initialBank + 10000, (float) $bank->fresh()->balance);

        $pdfResponse = $this->get(route('reports.pdf'));
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdfResponse->headers->get('content-type'));

        $admin = User::where('email', 'net3ilyas@gmail.com')->firstOrFail();
        $this->actingAs($admin);

        $backupResponse = $this->get(route('admin.backup'));
        $backupResponse->assertStatus(200);
        $this->assertStringContainsString('application/json', $backupResponse->headers->get('content-type'));
    }
}
