<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SaleReceiptPrintTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'single@pso-erp.com')->firstOrFail();
    }

    private function createSale(User $owner): Sale
    {
        $product = Product::where('tenant_id', $owner->tenant_id)->where('is_active', true)->firstOrFail();

        $this->actingAs($owner)->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => (float) $product->selling_price,
            'payment_method' => 'cash',
        ])->assertRedirect();

        return Sale::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
    }

    public function test_sale_receipt_renders_real_sale_data_with_branding(): void
    {
        $owner = $this->owner();
        $sale = $this->createSale($owner);

        SiteSetting::setMany([
            'brand_name' => 'Ghaffar',
            'brand_accent' => 'Fuels',
            'support_phone' => '0300-1234567',
        ], $owner->tenant_id);

        $this->get(route('sales.receipt', $sale))
            ->assertStatus(200)
            ->assertSee('Sale Receipt')
            ->assertSee($sale->invoice_no)
            ->assertSee($sale->product->name)
            ->assertSee('Rs. ' . number_format((float) $sale->total_amount, 2))
            ->assertSee('Ghaffar Fuels')
            ->assertSee('0300-1234567')
            ->assertSee('Grand Total')
            ->assertSee('Station:');
    }

    public function test_sale_receipt_thermal_mode_renders(): void
    {
        $owner = $this->owner();
        $sale = $this->createSale($owner);

        $this->get(route('sales.receipt', $sale) . '?paper=thermal')
            ->assertStatus(200)
            ->assertSee('80mm', false);
    }

    public function test_sale_receipt_blocks_other_tenant_sale(): void
    {
        $owner = $this->owner();
        $otherOwner = User::where('email', 'multi@pso-erp.com')->firstOrFail();
        $otherSale = $this->createSale($otherOwner);

        $this->actingAs($owner);

        $this->get(route('sales.receipt', $otherSale))->assertStatus(403);
    }

    public function test_sale_store_flashes_receipt_id_for_print_button(): void
    {
        $owner = $this->owner();
        $product = Product::where('tenant_id', $owner->tenant_id)->where('is_active', true)->firstOrFail();

        $response = $this->actingAs($owner)->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => (float) $product->selling_price,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('receipt_id');
    }
}
