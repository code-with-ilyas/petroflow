<?php

namespace Tests\Feature;

use App\Models\CashBookEntry;
use App\Models\Customer;
use App\Models\DailyClosing;
use App\Models\DailySalePayment;
use App\Models\Dispenser;
use App\Models\FuelTank;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Daily flow 3 pages: Page 1 Daily Entry nozzle, Page 2 Cash Sale lub+payment, Page 3 Cash Book kharchay. */
class DailySaleFlowTest extends TestCase
{
    use DatabaseTransactions;

    private function setupStation(): array
    {
        $slug = 'flow'.uniqid();
        $tenant = Tenant::create(['name' => 'Flow Station', 'slug' => $slug, 'owner_name' => 'Owner',
            'email' => $slug.'@example.com', 'pump_mode' => 'single', 'station_limit' => 1, 'status' => 'active']);
        $station = Station::create(['tenant_id' => $tenant->id, 'name' => 'Flow Station', 'code' => 'FL-01',
            'is_active' => true, 'has_petrol' => true, 'has_diesel' => true, 'has_hobc' => true,
            'has_cng' => false, 'has_lubricants' => true]);
        Subscription::create(['tenant_id' => $tenant->id, 'plan_name' => 'Lifetime', 'billing_type' => 'lifetime',
            'amount' => 0, 'starts_at' => now(), 'status' => 'active']);
        $owner = User::create(['tenant_id' => $tenant->id, 'current_station_id' => $station->id, 'name' => 'Owner',
            'email' => $slug.'@example.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $owner->assignRole('Business Owner');
        $owner->stations()->attach($station->id, ['is_primary' => true]);

        $diesel = Product::create(['tenant_id' => $tenant->id, 'station_id' => $station->id, 'name' => 'Diesel',
            'category' => 'diesel', 'unit' => 'Litre', 'purchase_price' => 250, 'selling_price' => 300,
            'current_stock' => 5000, 'is_active' => true]);
        $lub = Product::create(['tenant_id' => $tenant->id, 'station_id' => $station->id, 'name' => 'Mobil Oil 1L',
            'category' => 'lubricant', 'unit' => 'Piece', 'purchase_price' => 800, 'selling_price' => 1000,
            'current_stock' => 50, 'is_active' => true]);
        $dispenser = Dispenser::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'Dispenser 1', 'code' => 'DISP-1', 'is_active' => true]);
        $tank = FuelTank::create(['tenant_id' => $tenant->id, 'station_id' => $station->id, 'product_id' => $diesel->id,
            'name' => 'Diesel Tank', 'capacity' => 20000, 'current_stock' => 5000, 'is_active' => true]);
        $nozzle = Nozzle::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'dispenser_id' => $dispenser->id, 'tank_id' => $tank->id, 'product_id' => $diesel->id,
            'name' => 'Diesel Nozzle 1', 'nozzle_number' => 1, 'current_reading' => 1000, 'is_active' => true]);

        return [$tenant, $station, $owner, $diesel, $lub, $nozzle];
    }

    public function test_nozzle_page_has_no_sidebar_and_enter_navigation(): void
    {
        [, , $owner] = $this->setupStation();
        $this->actingAs($owner)->get(route('nozzle-entry.index'))->assertOk()
            ->assertSee('Daily Entry')->assertDontSee('Step 1 — Daily Entry')->assertDontSee('Sirf Closing reading likhen')->assertSee('Approved Closing Lock')->assertSee('+ Add Nozzle')
            ->assertSee('data-enter-next', false)
            ->assertDontSee('Sales &amp; Billing', false)
            ->assertDontSee('>Cash Book<', false); // sidebar link nahi, page full width
    }

    public function test_full_flow_three_page_daily_entry(): void
    {
        [$tenant, $station, $owner, $diesel, $lub, $nozzle] = $this->setupStation();
        $date = today()->toDateString();

        // Page 1 (first page) par sirf nozzle — Lub/Payment/Kharchay NAHI
        $this->actingAs($owner)->get(route('nozzle-entry.index'))->assertOk()
            ->assertDontSee('Lubricant Sale')->assertDontSee('Mobil Oil 1L')
            ->assertDontSee('Payment — paisa kahan gaya')->assertDontSee('Roz ke Kharchay')
            ->assertSee('Save → Cash Sale');

        // Page 1 Save: nozzle 100L x 300 = 30000, phir Cash Sale page khule
        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => $date,
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1100, 'test_quantity' => 0]],
        ])->assertRedirect(route('cash-sale.index', ['date' => $date, 'shift' => 'Daily']));

        // Page 2 Cash Sale: Lub + Payment yahan add hota hai
        $this->actingAs($owner)->get(route('cash-sale.index', ['date' => $date, 'shift' => 'Daily']))->assertOk()
            ->assertSee('Mobil Oil 1L')->assertSee('Save → Cash Book');
        $this->actingAs($owner)->post(route('cash-sale.store'), [
            'station_id' => $station->id, 'sale_date' => $date, 'shift_label' => 'Daily',
            'lub' => [['product_id' => $lub->id, 'quantity' => 2]],
            'cash_amount' => 30000, 'pso_card_amount' => 2000, 'bank_amount' => 0, 'udhar_amount' => 0,
        ])->assertRedirect(route('cash-book.index', ['date' => $date]));

        // Page 3 Cash Book: roz ke kharchay yahan add hote hain
        $this->actingAs($owner)->get(route('cash-book.index', ['date' => $date]))->assertOk();
        $this->actingAs($owner)->post(route('cash-book.store'), [
            'station_id' => $station->id, 'entry_date' => $date,
            'entries' => [['party_name' => 'Chai', 'entry_type' => 'Expenses', 'debit' => 0, 'credit' => 200, 'description' => '']],
        ])->assertRedirect(route('nozzle-entry.index'));

        $this->assertSame(1, DailySalePayment::where('tenant_id', $tenant->id)->count());
        $this->assertEqualsWithDelta(48, (float) $lub->fresh()->current_stock, 0.01);
        $this->assertSame(2, Sale::where('tenant_id', $tenant->id)->count()); // meter + lub, double nahi
        $this->assertSame(1, CashBookEntry::where('tenant_id', $tenant->id)->where('party_name', 'Chai')->count());

        // Sidebar mein Cash Sale / Cash Book links nahi — flow se hi jana hai, S.No script mojood hai
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertDontSee('>Cash Sale<', false)->assertDontSee('>Cash Book<', false)
            ->assertSee('S.No', false);
    }

    public function test_daily_entry_udhar_adds_to_customer_balance_and_ledger(): void
    {
        [$tenant, $station, $owner, , , $nozzle] = $this->setupStation();
        $date = today()->toDateString();
        $customer = Customer::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'Udhar Customer', 'phone' => '03001234567', 'credit_limit' => 100000,
            'balance' => 1000, 'is_active' => true]);

        // Page 1 nozzle 100L x 300 = 30000, Page 2 cash 25000 + udhar 5000
        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => $date,
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1100, 'test_quantity' => 0]],
        ])->assertRedirect(route('cash-sale.index', ['date' => $date, 'shift' => 'Daily']));
        $this->actingAs($owner)->post(route('cash-sale.store'), [
            'station_id' => $station->id, 'sale_date' => $date, 'shift_label' => 'Daily',
            'cash_amount' => 25000, 'pso_card_amount' => 0, 'bank_amount' => 0,
            'udhar_amount' => 5000, 'customer_id' => $customer->id,
        ])->assertRedirect(route('cash-book.index', ['date' => $date]));

        // Baqaya customer balance mein add ho gaya (1000 + 5000)
        $this->assertEqualsWithDelta(6000, (float) $customer->fresh()->balance, 0.01);

        // Ledger page par Daily Entry udhar row nazar aye
        $this->actingAs($owner)->get(route('customers.index'))->assertOk()
            ->assertSee('Daily Entry Udhar')->assertSee('Udhar Customer')->assertSee('5,000.00');
        $this->actingAs($owner)->get(route('customers.print'))->assertOk()
            ->assertSee('Daily Sale Baqaya');
    }

    public function test_daily_entry_udhar_over_credit_limit_is_blocked(): void
    {
        [$tenant, $station, $owner, , , $nozzle] = $this->setupStation();
        $customer = Customer::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'name' => 'Limit Customer', 'phone' => '03007654321', 'credit_limit' => 4000,
            'balance' => 0, 'is_active' => true]);

        $date = today()->toDateString();
        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => $date,
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1100, 'test_quantity' => 0]],
        ]);
        $this->actingAs($owner)->post(route('cash-sale.store'), [
            'station_id' => $station->id, 'sale_date' => $date, 'shift_label' => 'Daily',
            'cash_amount' => 25000, 'pso_card_amount' => 0, 'bank_amount' => 0,
            'udhar_amount' => 5000, 'customer_id' => $customer->id,
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Credit Limit Exceeded');
        $this->assertSame(0, DailySalePayment::count());
        $this->assertEqualsWithDelta(0, (float) $customer->fresh()->balance, 0.01);
    }

    public function test_payment_split_mismatch_is_blocked(): void
    {
        [, $station, $owner, , $lub, $nozzle] = $this->setupStation();
        $date = today()->toDateString();
        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => $date,
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1100, 'test_quantity' => 0]],
        ]);
        // Cash Sale page par split total se match na ho to payment save nahi
        $this->actingAs($owner)->post(route('cash-sale.store'), [
            'station_id' => $station->id, 'sale_date' => $date, 'shift_label' => 'Daily',
            'lub' => [['product_id' => $lub->id, 'quantity' => 0]],
            'cash_amount' => 100, 'pso_card_amount' => 0, 'bank_amount' => 0, 'udhar_amount' => 0,
        ])->assertSessionHas('limit_modal');
        $this->assertSame(0, DailySalePayment::count());
        $this->assertSame(1, Sale::count()); // sirf meter sale, lub/payment save nahi hui
    }

    public function test_old_pos_route_redirects_to_daily_flow(): void
    {
        [, , $owner] = $this->setupStation();
        $this->actingAs($owner)->get('/sales')->assertRedirect(route('nozzle-entry.index'));
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertDontSee('Sales &amp; Billing', false)->assertSee('Daily Entry');
    }

    public function test_closing_lock_only_when_ticked_and_nozzles_unlimited(): void
    {
        [$tenant, $station, $owner, $diesel, , $nozzle] = $this->setupStation();
        $old = today()->subDays(5)->toDateString();
        DailyClosing::create(['tenant_id' => $tenant->id, 'station_id' => $station->id,
            'closing_date' => today()->toDateString(), 'status' => 'approved',
            'approved_by' => $owner->id, 'approved_at' => now(), 'created_by' => $owner->id]);

        // Tick nahi (default off): purani date entry save ho jati hai, lock nahi.
        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => $old,
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1010, 'test_quantity' => 0]],
        ])->assertRedirect(route('cash-sale.index', ['date' => $old, 'shift' => 'Daily']));

        // Tick karen to lock lagta hai.
        $this->actingAs($owner)->post(route('nozzle-entry.mode'), [
            'station_id' => $station->id, 'nozzle_entry_mode' => 'one_shift', 'closing_lock_enabled' => 1,
        ]);
        $this->assertTrue((bool) $station->fresh()->closing_lock_enabled);
        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => today()->subDays(4)->toDateString(),
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1020, 'test_quantity' => 0]],
        ])->assertSessionHas('limit_modal', fn ($m) => $m['title'] === 'Daily Closing Locked');

        // Unlimited: 12 se zyada nozzle add ho sakte hain.
        for ($i = 0; $i < 13; $i++) {
            $this->actingAs($owner)->post(route('nozzle-entry.add'), [
                'station_id' => $station->id, 'product_id' => $diesel->id,
            ])->assertRedirect();
        }
        $this->assertSame(14, Nozzle::where('station_id', $station->id)->count());
    }

    public function test_cash_book_table_line_wise_entries_save_at_end(): void
    {
        [$tenant, $station, $owner] = $this->setupStation();
        $date = today()->toDateString();

        // Page 3 Cash Book khulta hai — kharchay yahan add hote hain
        $this->actingAs($owner)->get(route('cash-book.index', ['date' => $date]))->assertOk();

        // 2 bhari lines + khali lines ek hi Save mein
        $this->actingAs($owner)->post(route('cash-book.store'), [
            'station_id' => $station->id, 'entry_date' => $date,
            'entries' => [
                ['party_name' => 'Cash', 'entry_type' => 'Cash', 'debit' => 1000, 'credit' => 0, 'description' => ''],
                ['party_name' => 'Expenses', 'entry_type' => 'Expenses', 'debit' => 0, 'credit' => 200, 'description' => 'Chai'],
                ['party_name' => '', 'entry_type' => 'Cash', 'debit' => '', 'credit' => '', 'description' => ''],
            ],
        ])->assertRedirect(route('nozzle-entry.index'));
        $this->assertSame(2, CashBookEntry::where('tenant_id', $tenant->id)->count());

        // Cleanup: Cash Book Records ab Daily Entries Record mein merge hai
        $this->actingAs($owner)->get(route('cash-book.records'))
            ->assertRedirect(route('daily-entries-record.index'));
        $this->actingAs($owner)->get(route('daily-entries-record.index', ['date' => $date]))
            ->assertOk()->assertSee('Expenses')->assertSee('Chai');
        // Sidebar mein duplicate links nahi (CNG selected nahi is tenant par)
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertDontSee('Cash Book Records')->assertDontSee('Dispensers &amp; Nozzles', false)
            ->assertDontSee('Meters &amp; CNG', false);

        // Nozzle controls header mein, extra text nahi
        $this->actingAs($owner)->get(route('nozzle-entry.index'))->assertOk()
            ->assertSee('← Back')->assertSee('Manage Nozzles')->assertSee('Save Setting')
            ->assertDontSee('Test litre sale se minus hoga')
            ->assertDontSee('Save karne se stock aur sale khud update honge');
    }

    public function test_daily_closing_page_shows_daily_entries_total_without_manual_generate(): void
    {
        [$tenant, $station, $owner, , $lub, $nozzle] = $this->setupStation();
        $date = today()->toDateString();

        // 3 pages: nozzle 100L x 300, Cash Sale lub 2 x 1000 + split, Cash Book kharcha 500
        $this->actingAs($owner)->post(route('nozzle-entry.store'), [
            'station_id' => $station->id, 'reading_date' => $date,
            'entries' => [['nozzle_id' => $nozzle->id, 'closing_reading' => 1100, 'test_quantity' => 0]],
        ]);
        $this->actingAs($owner)->post(route('cash-sale.store'), [
            'station_id' => $station->id, 'sale_date' => $date, 'shift_label' => 'Daily',
            'lub' => [['product_id' => $lub->id, 'quantity' => 2]],
            'cash_amount' => 30000, 'pso_card_amount' => 2000, 'bank_amount' => 0, 'udhar_amount' => 0,
        ]);
        $this->actingAs($owner)->post(route('cash-book.store'), [
            'station_id' => $station->id, 'entry_date' => $date,
            'entries' => [['party_name' => 'Telenor Receiving', 'entry_type' => 'Expenses', 'debit' => 0, 'credit' => 500, 'description' => '']],
        ]);

        // Manual Generate kiye baghair Daily Closing page par din ka total nazar aye
        $this->assertSame(0, DailyClosing::where('tenant_id', $tenant->id)->count());
        $this->actingAs($owner)->get(route('closings.index'))->assertOk()
            ->assertSee('Daily Entries — Din Ka Total')
            ->assertSee('Rs. 32,000.00')->assertSee('30,000.00')->assertSee('2,000.00')
            ->assertSee('500.00');

        // Generate karen to split DailySalePayment se aye (PSO cash mein na ginay)
        // aur kharcha expected cash se minus ho: 1000 + 30000 - 500 = 30500
        $this->actingAs($owner)->post(route('closings.store'), [
            'station_id' => $station->id, 'closing_date' => $date,
            'opening_cash' => 1000, 'actual_cash' => 30500,
        ])->assertRedirect();
        $closing = DailyClosing::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertEqualsWithDelta(30000, (float) $closing->cash_sales, 0.01);
        $this->assertEqualsWithDelta(2000, (float) $closing->card_sales, 0.01);
        $this->assertEqualsWithDelta(30500, (float) $closing->expected_cash, 0.01);
        $this->assertEqualsWithDelta(0, (float) $closing->cash_difference, 0.01);
    }
}
