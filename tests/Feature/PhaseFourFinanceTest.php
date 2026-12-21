<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyClosing;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseFourFinanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_purchase_increases_stock_and_supplier_balance_and_payment_reduces_it(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $supplier = Supplier::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $product = Product::where('tenant_id', $owner->tenant_id)->where('category', 'petrol')->firstOrFail();
        $tank = FuelTank::where('product_id', $product->id)->firstOrFail();
        $cashAccount = FinancialAccount::where('tenant_id', $owner->tenant_id)->where('type', 'cash')->firstOrFail();

        $initialTankStock = (float) $tank->current_stock;
        $initialCash = (float) $cashAccount->balance;

        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $product->id,
            'quantity' => 1000,
            'rate' => 250,
            'tax_amount' => 0,
            'paid_amount' => 50000,
        ])->assertRedirect();

        $this->assertEquals($initialTankStock + 1000, (float) $tank->fresh()->current_stock);
        $this->assertEquals(200000.00, (float) $supplier->fresh()->balance);

        $this->post(route('purchases.pay'), [
            'supplier_id' => $supplier->id,
            'account_id' => $cashAccount->id,
            'amount' => 50000,
        ])->assertRedirect();

        $this->assertEquals(150000.00, (float) $supplier->fresh()->balance);
        $this->assertEquals($initialCash - 50000, (float) $cashAccount->fresh()->balance);
    }

    public function test_customer_payment_and_expense_update_balances(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $customer = Customer::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $cashAccount = FinancialAccount::where('tenant_id', $owner->tenant_id)->where('type', 'cash')->firstOrFail();

        $initialCustomerBal = (float) $customer->balance;
        $initialCash = (float) $cashAccount->balance;

        $this->post(route('customers.pay'), [
            'customer_id' => $customer->id,
            'account_id' => $cashAccount->id,
            'amount' => 10000,
        ])->assertRedirect();

        $this->assertEquals($initialCustomerBal - 10000, (float) $customer->fresh()->balance);
        $this->assertEquals($initialCash + 10000, (float) $cashAccount->fresh()->balance);

        $this->post(route('finance.expenses.store'), [
            'account_id' => $cashAccount->id,
            'category' => 'utility',
            'title' => 'Electricity Bill',
            'amount' => 5000,
            'expense_date' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertEquals($initialCash + 5000, (float) $cashAccount->fresh()->balance);
    }

    public function test_daily_closing_calculates_expected_cash_and_supports_approval(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $station = $owner->accessibleStations()->firstOrFail();
        $product = Product::where('station_id', $station->id)->where('category', 'engine_oil')->firstOrFail();

        Sale::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $station->id,
            'invoice_no' => 'TST-001',
            'sale_type' => 'manual',
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'total_amount' => 10000,
            'payment_method' => 'cash',
            'status' => 'completed',
            'sold_at' => now(),
            'created_by' => $owner->id,
        ]);

        $this->post(route('closings.store'), [
            'station_id' => $station->id,
            'closing_date' => now()->toDateString(),
            'opening_cash' => 20000,
            'actual_cash' => 29500,
        ])->assertRedirect();

        $closing = DailyClosing::where('station_id', $station->id)->latest('id')->firstOrFail();
        $this->assertEquals(30000.00, (float) $closing->expected_cash);
        $this->assertEquals(-500.00, (float) $closing->cash_difference);
        $this->assertEquals('pending', $closing->status);

        $this->post(route('closings.approve', $closing))->assertRedirect();
        $this->assertEquals('approved', $closing->fresh()->status);
    }
}
