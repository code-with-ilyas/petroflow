<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DailyClosing;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\BackupService;
use App\Services\NotificationService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;
use ZipArchive;

/**
 * Phase 4 — Sahulaten: 4.1 purchase returns, 4.2 Excel export,
 * 4.3 forgot-password, 4.4 backup/restore, 4.5 local assets,
 * 4.6 notifications. Runs on the demo seed.
 */
class PhaseFourSahulatenTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'single@pso-erp.com')->firstOrFail();
    }

    private function superAdmin(): User
    {
        return User::role('Super Admin')->firstOrFail();
    }

    private function petrol(User $owner): Product
    {
        return Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'petrol')->firstOrFail();
    }

    private function makePurchase(User $owner, float $qty = 100, float $rate = 250): Purchase
    {
        $this->actingAs($owner);
        $supplier = Supplier::where('tenant_id', $owner->tenant_id)->firstOrFail();
        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'product_id' => $this->petrol($owner)->id,
            'quantity' => $qty,
            'rate' => $rate,
            'tax_amount' => 0,
            'paid_amount' => 0,
        ])->assertSessionHas('status');

        return Purchase::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
    }

    // 4.1 Purchase returns ------------------------------------------

    public function test_purchase_return_updates_stock_supplier_journal_ledger_and_audit(): void
    {
        $owner = $this->owner();
        $purchase = $this->makePurchase($owner, 100, 250);
        $petrol = $this->petrol($owner);
        $supplier = Supplier::findOrFail($purchase->supplier_id);
        $stockBefore = (float) $petrol->current_stock;
        $balanceBefore = (float) $supplier->balance;

        $this->post(route('purchases.returns.store'), [
            'purchase_id' => $purchase->id,
            'quantity' => 40,
            'reason' => 'Damaged delivery',
        ])->assertSessionHas('status');

        $return = PurchaseReturn::where('purchase_id', $purchase->id)->firstOrFail();
        $this->assertEqualsWithDelta(10000, (float) $return->total_amount, 0.01);
        $this->assertEqualsWithDelta($stockBefore - 40, (float) $petrol->fresh()->current_stock, 0.01);
        $this->assertEqualsWithDelta($balanceBefore - 10000, (float) $supplier->fresh()->balance, 0.01);

        $this->assertTrue(StockMovement::where('movement_type', 'purchase_return')
            ->where('reference_id', $return->id)->exists());
        $this->assertTrue(JournalEntry::where('reference_type', PurchaseReturn::class)
            ->where('reference_id', $return->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'purchase.returned')->exists());

        // Ledger still equals stock after the return.
        $ledger = (float) StockMovement::where('product_id', $petrol->id)
            ->selectRaw('SUM(qty_in) - SUM(qty_out) as bal')->value('bal');
        $this->assertEqualsWithDelta((float) $petrol->fresh()->current_stock, $ledger, 0.01);

        // Print note opens.
        $this->get(route('purchases.returns.print', $return))->assertOk()->assertSee($return->return_no);
    }

    public function test_return_cannot_exceed_purchased_minus_returned(): void
    {
        $owner = $this->owner();
        $purchase = $this->makePurchase($owner, 50, 250);

        $this->post(route('purchases.returns.store'), [
            'purchase_id' => $purchase->id, 'quantity' => 30,
        ])->assertSessionHas('status');

        $this->post(route('purchases.returns.store'), [
            'purchase_id' => $purchase->id, 'quantity' => 25,
        ])->assertSessionHas('limit_modal');

        $this->assertEqualsWithDelta(30, (float) PurchaseReturn::where('purchase_id', $purchase->id)->sum('quantity'), 0.01);
    }

    public function test_return_blocked_when_stock_insufficient_and_when_closing_locked(): void
    {
        $owner = $this->owner();
        $purchase = $this->makePurchase($owner, 100, 250);
        $petrol = $this->petrol($owner);

        // Stock sold down: only 5 left, return of 10 must block.
        $petrol->forceFill(['current_stock' => 5])->save();
        \App\Models\FuelTank::where('product_id', $petrol->id)->update(['current_stock' => 5]);
        $this->post(route('purchases.returns.store'), [
            'purchase_id' => $purchase->id, 'quantity' => 10,
        ])->assertSessionHas('limit_modal');

        // Approved closing today locks the return too.
        $petrol->forceFill(['current_stock' => 500])->save();
        \App\Models\FuelTank::where('product_id', $petrol->id)->update(['current_stock' => 500]);
        DailyClosing::create([
            'tenant_id' => $owner->tenant_id,
            'station_id' => $purchase->station_id,
            'closing_date' => now()->toDateString(),
            'status' => 'approved',
        ]);
        $this->post(route('purchases.returns.store'), [
            'purchase_id' => $purchase->id, 'quantity' => 10,
        ])->assertSessionHas('limit_modal');

        $this->assertSame(0, PurchaseReturn::where('purchase_id', $purchase->id)->count());
    }

    // 4.2 Excel export ------------------------------------------------

    public function test_excel_exports_are_valid_xlsx_workbooks(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        foreach ([
            route('reports.export-xlsx'),
            route('stock-ledger.xlsx'),
            route('accounting.profit-loss.xlsx'),
            route('accounting.balance-sheet.xlsx'),
            route('customers.export-xlsx'),
        ] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', $response->headers->get('Content-Type'));
            $this->assertStringStartsWith('PK', $response->getContent());

            $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
            file_put_contents($tmp, $response->getContent());
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($tmp));
            $this->assertNotFalse($zip->getFromName('xl/workbook.xml'));
            $zip->close();
            @unlink($tmp);
        }
    }

    // 4.3 Forgot password ---------------------------------------------

    public function test_forgot_password_sends_link_and_never_enumerates(): void
    {
        Notification::fake();
        $owner = $this->owner();

        $this->get(route('password.request'))->assertOk()->assertSee('Forgot Password');
        $this->get(route('login'))->assertOk()->assertSee('Forgot password?');

        $this->post(route('password.email'), ['email' => $owner->email])
            ->assertSessionHas('status');
        Notification::assertSentTo($owner, ResetPassword::class);

        // Unknown email: same generic message, nothing sent.
        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent. Please check your inbox.');
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_password_reset_flow_changes_password(): void
    {
        $owner = $this->owner();
        $token = Password::createToken($owner);

        $this->get(route('password.reset', ['token' => $token, 'email' => $owner->email]))
            ->assertOk()->assertSee('Reset Password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $owner->email,
            'password' => 'NewStrongPass123',
            'password_confirmation' => 'NewStrongPass123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewStrongPass123', $owner->fresh()->password));
    }

    // 4.4 Backup & restore --------------------------------------------

    public function test_owner_downloads_tenant_backup_cashier_blocked(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $this->get(route('backup.index'))->assertOk()->assertSee('Download Backup');

        $response = $this->get(route('backup.download'))->assertOk();
        $payload = json_decode($response->getContent(), true);
        $this->assertSame('tenant', $payload['scope']);
        $this->assertCount(1, $payload['tables']['tenants']);
        foreach ($payload['tables']['products'] as $row) {
            $this->assertSame($owner->tenant_id, $row['tenant_id']);
        }

        $cashier = User::create([
            'tenant_id' => $owner->tenant_id, 'name' => 'Cashier Test',
            'email' => 'cashier-phase4@test.local', 'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $cashier->assignRole('Cashier');
        $this->actingAs($cashier);
        $this->get(route('backup.index'))->assertForbidden();
        $this->get(route('backup.download'))->assertForbidden();
    }

    public function test_super_admin_full_backup_and_restore_round_trip(): void
    {
        $admin = $this->superAdmin();
        $admin->forceFill(['password' => Hash::make('AdminPass123')])->save();
        $this->actingAs($admin);

        $payload = app(BackupService::class)->fullPayload();
        $this->assertSame('full', $payload['scope']);
        $this->assertArrayHasKey('sales', $payload['tables']);
        $this->assertArrayHasKey('stock_movements', $payload['tables']);

        // Change data after backup, then restore and see it back.
        $tenant = \App\Models\Tenant::firstOrFail();
        $originalName = $tenant->name;
        $tenant->update(['name' => 'Changed After Backup']);

        $file = UploadedFile::fake()->createWithContent('backup.json', json_encode($payload));
        $this->post(route('backup.restore'), [
            'backup_file' => $file,
            'confirm_text' => 'RESTORE',
            'password' => 'AdminPass123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertSame($originalName, $tenant->fresh()->name);

        // Safety backup was written before restore.
        $safety = glob(storage_path('app/backups/pre_restore_safety_*.json')) ?: [];
        $this->assertNotEmpty($safety);
        foreach ($safety as $path) {
            @unlink($path);
        }
    }

    public function test_restore_requires_confirm_text_and_password(): void
    {
        $admin = $this->superAdmin();
        $admin->forceFill(['password' => Hash::make('AdminPass123')])->save();
        $this->actingAs($admin);
        $payload = app(BackupService::class)->fullPayload();

        $file = UploadedFile::fake()->createWithContent('backup.json', json_encode($payload));
        $this->post(route('backup.restore'), [
            'backup_file' => $file, 'confirm_text' => 'yes', 'password' => 'AdminPass123',
        ])->assertSessionHasErrors('confirm_text');

        $file = UploadedFile::fake()->createWithContent('backup.json', json_encode($payload));
        $this->post(route('backup.restore'), [
            'backup_file' => $file, 'confirm_text' => 'RESTORE', 'password' => 'wrong-password',
        ])->assertSessionHasErrors('password');

        // Owner cannot restore at all.
        $this->actingAs($this->owner());
        $file = UploadedFile::fake()->createWithContent('backup.json', json_encode($payload));
        $this->post(route('backup.restore'), [
            'backup_file' => $file, 'confirm_text' => 'RESTORE', 'password' => 'whatever123',
        ])->assertForbidden();
    }

    // 4.5 Local assets --------------------------------------------------

    public function test_assets_are_local_no_cdn(): void
    {
        foreach ([
            'vendor/tailwind/tailwind.js',
            'vendor/chartjs/chart.umd.min.js',
            'vendor/fonts/plus-jakarta-sans.css',
        ] as $asset) {
            $this->assertFileExists(public_path($asset), $asset);
        }

        foreach (['layouts/app', 'layouts/dashboard', 'layouts/print'] as $layout) {
            $blade = file_get_contents(resource_path('views/' . $layout . '.blade.php'));
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $blade);
            $this->assertStringNotContainsString('fonts.googleapis.com', $blade);
            $this->assertStringContainsString('vendor/tailwind/tailwind.js', $blade);
        }
    }

    // 4.6 Notifications -------------------------------------------------

    public function test_low_stock_notification_generated_once_and_marked_read(): void
    {
        $owner = $this->owner();
        $petrol = $this->petrol($owner);
        $petrol->forceFill([
            'current_stock' => 10,
            'minimum_stock_alert' => 500,
        ])->save();

        $service = app(NotificationService::class);
        $service->checkTenant($owner->tenant);
        $service->checkTenant($owner->tenant); // dedupe: still one

        $notifications = UserNotification::where('user_id', $owner->id)
            ->where('type', 'low_stock')->get();
        $this->assertCount(1, $notifications);
        $this->assertNull($notifications->first()->read_at);

        $this->actingAs($owner);
        $this->get(route('dashboard'))->assertOk()->assertSee('Low Stock Alert');

        $this->post(route('notifications.read', $notifications->first()));
        $this->assertNotNull($notifications->first()->fresh()->read_at);
    }

    public function test_notifications_check_command_runs(): void
    {
        $this->artisan('notifications:check')->assertExitCode(0);
        $this->artisan('backup:daily')->assertExitCode(0);

        $backups = glob(storage_path('app/backups/petroflow_backup_*.json')) ?: [];
        $this->assertNotEmpty($backups);
        foreach ($backups as $path) {
            @unlink($path);
        }
    }
}
