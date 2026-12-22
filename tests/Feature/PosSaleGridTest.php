<?php
namespace Tests\Feature;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PosSaleGridTest extends TestCase
{
    use DatabaseTransactions;
    private function owner(): User { return User::where('email','single@pso-erp.com')->firstOrFail(); }
    private function product(User $o,string $name,string $cat,float $price,float $stock): Product {
        return Product::create(['tenant_id'=>$o->tenant_id,'station_id'=>$o->current_station_id,'name'=>$name,'category'=>$cat,'unit'=>$cat==='lubricant'?'Bottle':'Litre','purchase_price'=>$price*0.8,'average_cost'=>$price*0.8,'selling_price'=>$price,'current_stock'=>$stock,'minimum_stock_alert'=>0,'is_active'=>true]);
    }
    public function test_multi_item_invoice_math_discount_stock_and_receipt(): void {
        $o=$this->owner(); $this->actingAs($o);
        $petrol=$this->product($o,'POS Petrol','petrol',300,1000);
        $oil=$this->product($o,'POS Oil','lubricant',2000,50);
        $this->post(route('sales.store'),['items'=>[
            ['product_id'=>$petrol->id,'quantity'=>10,'unit_price'=>300],
            ['product_id'=>$oil->id,'quantity'=>2,'unit_price'=>2000],
        ],'discount'=>700,'received_amount'=>7000,'payment_method'=>'cash'])
            ->assertRedirect()->assertSessionHas('receipt_id')->assertSessionMissing('limit_modal');
        $sales=Sale::where('tenant_id',$o->tenant_id)->whereIn('product_id',[$petrol->id,$oil->id])->get();
        $this->assertCount(2,$sales);
        $this->assertSame(1,$sales->pluck('invoice_no')->unique()->count());
        $this->assertEquals(6300.0,(float)$sales->sum('total_amount'));
        $this->assertEquals(700.0,(float)$sales->sum('discount_amount'));
        $this->assertEquals(990.0,(float)$petrol->fresh()->current_stock);
        $this->assertEquals(48.0,(float)$oil->fresh()->current_stock);
        $this->assertEquals(2,StockMovement::whereIn('reference_id',$sales->pluck('id'))->where('reference_type',Sale::class)->count());
        $this->get(route('sales.receipt',$sales->first()))->assertOk()->assertSee('POS Petrol')->assertSee('POS Oil')->assertSee('6,300.00')->assertSee('700.00');
    }
    public function test_oversell_in_one_item_blocks_whole_invoice(): void {
        $o=$this->owner(); $this->actingAs($o);
        $a=$this->product($o,'POS A','petrol',300,100); $b=$this->product($o,'POS B','lubricant',1000,1);
        $before=Sale::where('tenant_id',$o->tenant_id)->count();
        $this->post(route('sales.store'),['items'=>[
            ['product_id'=>$a->id,'quantity'=>5,'unit_price'=>300],
            ['product_id'=>$b->id,'quantity'=>2,'unit_price'=>1000],
        ],'payment_method'=>'cash','received_amount'=>3500])->assertSessionHas('limit_modal',fn($m)=>$m['title']==='Insufficient Stock');
        $this->assertSame($before,Sale::where('tenant_id',$o->tenant_id)->count());
        $this->assertEquals(100.0,(float)$a->fresh()->current_stock);
    }
    public function test_credit_multi_item_updates_balance_and_limit_blocks(): void {
        $o=$this->owner(); $this->actingAs($o);
        $p=$this->product($o,'POS Credit Petrol','petrol',300,1000);
        $c=Customer::create(['tenant_id'=>$o->tenant_id,'station_id'=>$o->current_station_id,'name'=>'POS Fleet','balance'=>1000,'credit_limit'=>5000,'is_active'=>true]);
        $this->post(route('sales.store'),['items'=>[['product_id'=>$p->id,'quantity'=>10,'unit_price'=>300]],'customer_id'=>$c->id,'payment_method'=>'credit','received_amount'=>0])
            ->assertSessionMissing('limit_modal');
        $this->assertEquals(4000.0,(float)$c->fresh()->balance);
        $this->post(route('sales.store'),['items'=>[['product_id'=>$p->id,'quantity'=>10,'unit_price'=>300]],'customer_id'=>$c->id,'payment_method'=>'credit','received_amount'=>0])
            ->assertSessionHas('limit_modal',fn($m)=>$m['title']==='Credit Limit Exceeded');
        $this->assertEquals(4000.0,(float)$c->fresh()->balance);
    }
    public function test_pos_page_sidebar_hidden_and_unselected_cng_absent(): void {
        $o=$this->owner(); $this->actingAs($o);
        $this->product($o,'POS Visible Petrol','petrol',300,100);
        $response=$this->get(route('sales.index'))->assertOk()->assertSee('POS Sale')->assertSee('Dashboard')->assertDontSee('id="mobileDrawer"',false);
        if (! $o->tenant->hasFuelType('cng')) $response->assertDontSee('data-cat="cng"',false);
        $this->get(route('dashboard'))->assertOk()->assertSee('id="mobileDrawer"',false);
    }
    public function test_pos_polish_four_per_line_no_history_fixed_header_dialog_autohide_and_thermal(): void {
        $o=$this->owner(); $this->actingAs($o);
        $p=$this->product($o,'POS Polish Petrol','petrol',300,1000);
        $this->get(route('sales.index'))->assertOk()
            ->assertSee('repeat(4, minmax(0,1fr))',false)->assertDontSee('Item card par tap karen, cart mein add ho jayega')->assertSee('id="posLayout"',false)
            ->assertSee('id="posCart"',false)->assertSee('pos-printrow',false)
            ->assertSee('id="posHeader"',false)
            ->assertSee('id="posPage"',false)->assertSee('id="posSearch"',false)
            ->assertSee('id="posChips"',false)->assertSee('All Items')
            ->assertSee('overflow-hidden',false)->assertDontSee('Sales History')
            ->assertSee('Print Receipt')->assertSee('A4 Invoice')
            ->assertDontSee('opacity-40',false)->assertDontSee('opacity-60',false)
            ->assertSee("posToast('Pehle sale save karen",false);
        $this->post(route('sales.store'),['items'=>[['product_id'=>$p->id,'quantity'=>10,'unit_price'=>300]],'discount'=>100,'received_amount'=>3000,'payment_method'=>'cash'])
            ->assertSessionHas('receipt_id');
        $sale=Sale::where('tenant_id',$o->tenant_id)->where('product_id',$p->id)->latest('id')->firstOrFail();
        $this->withSession(['receipt_id'=>$sale->id])->get(route('sales.index'))->assertOk()
            ->assertSee("document.getElementById('invoiceDialog').remove()",false);
        $this->get(route('sales.receipt',$sale).'?paper=thermal')->assertOk()
            ->assertSee('SALE RECEIPT')->assertSee('POS Polish Petrol')->assertSee('GRAND TOTAL')
            ->assertSee('2,900.00')->assertSee('Received')->assertSee('Change')->assertSee('100.00')
            ->assertDontSee('Thermal print ke liye')->assertDontSee('Authorized Signature');
    }
    public function test_pos_searchable_customer_and_product_dropdowns(): void {
        $o=$this->owner(); $this->actingAs($o);
        $this->product($o,'POS Search Petrol','petrol',300,100);
        Customer::create(['tenant_id'=>$o->tenant_id,'station_id'=>$o->current_station_id,'name'=>'Search Fleet','phone'=>'03001234567','balance'=>500,'credit_limit'=>5000,'is_active'=>true]);
        $this->get(route('sales.index'))->assertOk()
            ->assertSee('id="posCustomerSearch"',false)->assertSee('name / phone search')
            ->assertSee('id="posCustomerList"',false)->assertSee('id="posSearchList"',false)
            ->assertSee('Search Fleet')->assertSee('03001234567')
            ->assertSee('Product search karen')->assertSee('+ Add Customer')
            ->assertDontSee('<select name="customer_id"',false);
    }
    public function test_pos_mobile_bottom_bar_and_cart_sheet(): void {
        $o=$this->owner(); $this->actingAs($o);
        $this->get(route('sales.index'))->assertOk()
            ->assertSee('id="posMobileBar"',false)->assertSee('id="posBarCount"',false)
            ->assertSee('id="posBarTotal"',false)->assertSee('View Cart')
            ->assertSee('id="posSheetOverlay"',false)->assertSee('id="posCartClose"',false)
            ->assertSee('function openPosCart()',false)->assertSee('function closePosCart()',false)
            ->assertSee('env(safe-area-inset-bottom)',false)
            ->assertSee('grid-template-columns:repeat(2,minmax(0,1fr))',false)
            ->assertSee('id="posGridWrap"',false)
            ->assertSee('#posGridWrap { flex:1 1 auto !important; min-height:0 !important; overflow-y:auto !important;',false)
            ->assertSee('padding-bottom:calc(98px + env(safe-area-inset-bottom))',false);
    }
    public function test_product_photo_upload_and_pos_card_image(): void {
        $o=$this->owner(); $this->actingAs($o);
        $this->post(route('products.store'),[
            'station_id'=>$o->current_station_id,'name'=>'POS Photo Oil','category'=>'lubricant','unit'=>'Bottle',
            'purchase_price'=>800,'selling_price'=>1000,'current_stock'=>10,
            'image'=>UploadedFile::fake()->image('oil.jpg',100,100),
        ])->assertRedirect()->assertSessionHas('status');
        $p=Product::where('tenant_id',$o->tenant_id)->where('name','POS Photo Oil')->firstOrFail();
        $this->assertNotEmpty($p->image_path);
        $this->assertFileExists(public_path($p->image_path));
        $this->get(route('sales.index'))->assertOk()->assertSee($p->image_path,false);
        @unlink(public_path($p->image_path));
    }
}
