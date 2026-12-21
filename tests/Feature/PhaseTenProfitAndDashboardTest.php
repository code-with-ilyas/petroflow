<?php

namespace Tests\Feature;

use App\Models\FinancialAccount;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseTenProfitAndDashboardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_shows_today_sales_lubricant_profit_net_profit_and_expenses_link(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $oil = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'engine_oil')
            ->firstOrFail();
        // purchase_price = 4200, selling_price = 4850 -> margin = 650/bottle

        $this->post(route('sales.store'), [
            'product_id' => $oil->id,
            'quantity' => 10,
            'unit_price' => 4850,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $cash = FinancialAccount::where('tenant_id', $owner->tenant_id)->where('type', 'cash')->firstOrFail();
        $this->post(route('finance.expenses.store'), [
            'account_id' => $cash->id,
            'category' => 'utility',
            'title' => 'Generator Diesel',
            'amount' => 1500,
            'expense_date' => now()->toDateString(),
        ])->assertRedirect();

        // Gross profit = 10 * 650 = 6500; Net profit = 6500 - 1500 = 5000
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee("Today's Sales", false)
            ->assertSee('48,500.00')
            ->assertSee('6,500.00')
            ->assertSee('5,000.00')
            ->assertSee('Lubricants &amp; Engine Oil', false)
            ->assertSee(route('expenses.index'));

        $this->get(route('expenses.index'))->assertStatus(200)->assertSee('Record Station Expense');
    }
}
