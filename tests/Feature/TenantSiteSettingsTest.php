<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantSiteSettingsTest extends TestCase
{
    use DatabaseTransactions;

    /** @var string[] */
    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (File::exists(public_path($path))) {
                File::delete(public_path($path));
            }
        }
        parent::tearDown();
    }

    private function owner(): User
    {
        return User::where('email', 'single@pso-erp.com')->firstOrFail();
    }

    private function otherOwner(): User
    {
        return User::where('email', 'multi@pso-erp.com')->firstOrFail();
    }

    private function trackFiles(int $tenantId): void
    {
        $settings = SiteSetting::allAsMap($tenantId);
        foreach (['logo_path', 'favicon_path'] as $key) {
            if (! empty($settings[$key])) {
                $this->createdFiles[] = $settings[$key];
            }
        }
    }

    public function test_owner_can_open_site_settings_inside_client_account(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->get(route('site-settings.index'))
            ->assertStatus(200)
            ->assertSee('Site Settings')
            ->assertSee('Upload Logo')
            ->assertSee('Upload Favicon')
            ->assertSee($owner->tenant->name);
    }

    public function test_owner_can_save_name_contact_address_logo_and_favicon(): void
    {
        $owner = $this->owner();
        $tenantId = $owner->tenant_id;

        $this->actingAs($owner)->post(route('site-settings.update'), [
            'brand_name' => 'Ghaffar',
            'brand_accent' => 'Fuels',
            'brand_tagline' => 'Fueling a Better Tomorrow',
            'support_phone' => '0300-9876543',
            'support_email' => 'care@ghaffar.pk',
            'business_address' => 'Main GT Road, Gujranwala',
            'logo_file' => UploadedFile::fake()->image('logo.png', 120, 120),
            'favicon_file' => UploadedFile::fake()->image('favicon.png', 32, 32),
        ])->assertRedirect(route('site-settings.index'));

        $settings = SiteSetting::allAsMap($tenantId);
        $this->assertSame('Ghaffar', $settings['brand_name']);
        $this->assertSame('0300-9876543', $settings['support_phone']);
        $this->assertSame('Main GT Road, Gujranwala', $settings['business_address']);
        $this->assertStringStartsWith("uploads/tenants/{$tenantId}/", $settings['logo_path']);
        $this->assertStringStartsWith("uploads/tenants/{$tenantId}/", $settings['favicon_path']);
        $this->assertFileExists(public_path($settings['logo_path']));
        $this->assertFileExists(public_path($settings['favicon_path']));

        $this->trackFiles($tenantId);

        // Sidebar + browser tab branding resolve from the tenant settings.
        $this->assertSame('Ghaffar Fuels', SiteSetting::softwareName($tenantId));
        $this->assertStringContainsString($settings['favicon_path'], SiteSetting::faviconUrl($tenantId));

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Ghaffar')
            ->assertSee($settings['logo_path'], false)
            ->assertSee($settings['favicon_path'], false);
    }

    public function test_replacing_logo_removes_old_file_and_reset_restores_fallback(): void
    {
        $owner = $this->owner();
        $tenantId = $owner->tenant_id;

        $this->actingAs($owner)->post(route('site-settings.update'), [
            'brand_name' => 'First',
            'logo_file' => UploadedFile::fake()->image('logo-one.png', 100, 100),
        ])->assertRedirect();

        $first = SiteSetting::allAsMap($tenantId);
        $this->assertFileExists(public_path($first['logo_path']));

        $this->post(route('site-settings.update'), [
            'brand_name' => 'Second',
            'logo_file' => UploadedFile::fake()->image('logo-two.png', 100, 100),
        ])->assertRedirect();

        $second = SiteSetting::allAsMap($tenantId);
        $this->assertNotSame($first['logo_path'], $second['logo_path']);
        $this->assertFileDoesNotExist(public_path($first['logo_path']));
        $this->assertFileExists(public_path($second['logo_path']));

        $this->post(route('site-settings.update'), [
            'brand_name' => 'Second',
            'reset_logo' => '1',
        ])->assertRedirect();

        $third = SiteSetting::allAsMap($tenantId);
        $this->assertEmpty($third['logo_path'] ?? null);
        $this->assertFileDoesNotExist(public_path($second['logo_path']));

        $this->trackFiles($tenantId);
    }

    public function test_cashier_cannot_access_site_settings(): void
    {
        $owner = $this->owner();
        $station = Station::where('tenant_id', $owner->tenant_id)->where('is_active', true)->firstOrFail();

        $cashier = User::create([
            'name' => 'Test Cashier',
            'email' => 'cashier-settings-test@example.com',
            'password' => Hash::make('password'),
            'tenant_id' => $owner->tenant_id,
            'current_station_id' => $station->id,
            'is_active' => true,
        ]);
        $cashier->assignRole('Cashier');
        $cashier->stations()->attach($station->id, ['is_primary' => true]);

        $this->actingAs($cashier)
            ->get(route('site-settings.index'))
            ->assertStatus(403);

        $this->post(route('site-settings.update'), [
            'brand_name' => 'Hacked',
        ])->assertStatus(403);

        $this->assertNotSame('Hacked', SiteSetting::allAsMap($owner->tenant_id)['brand_name'] ?? null);
    }

    public function test_tenant_settings_do_not_leak_to_other_tenant(): void
    {
        $owner = $this->owner();
        $other = $this->otherOwner();

        $this->actingAs($owner)->post(route('site-settings.update'), [
            'brand_name' => 'GhaffarOnly',
            'brand_accent' => 'Fuels',
            'support_phone' => '0300-1111111',
        ])->assertRedirect();

        $this->actingAs($other)
            ->get(route('site-settings.index'))
            ->assertStatus(200)
            ->assertDontSee('GhaffarOnly')
            ->assertDontSee('0300-1111111');

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('GhaffarOnly');
    }

    public function test_branding_falls_back_to_platform_default_when_tenant_has_none(): void
    {
        $owner = $this->owner();

        // Start from a tenant with no branding of its own.
        SiteSetting::where('tenant_id', $owner->tenant_id)
            ->whereIn('key', ['brand_name', 'brand_accent', 'logo_path', 'favicon_path'])
            ->delete();

        SiteSetting::setMany([
            'brand_name' => 'Platform',
            'brand_accent' => 'Default',
            'logo_path' => 'uploads/platform-logo.png',
            'favicon_path' => 'uploads/platform-favicon.png',
        ], null);

        // Tenant has no own branding: platform default applies.
        $this->assertSame('Platform Default', SiteSetting::softwareName($owner->tenant_id));
        $this->assertStringContainsString('uploads/platform-favicon.png', SiteSetting::faviconUrl($owner->tenant_id));

        // Tenant sets its own name: it wins over the platform default.
        SiteSetting::setMany(['brand_name' => 'TenantOwn', 'brand_accent' => ''], $owner->tenant_id);
        $this->assertSame('TenantOwn', SiteSetting::softwareName($owner->tenant_id));
    }

    public function test_sale_receipt_print_uses_tenant_branding_and_address(): void
    {
        $owner = $this->owner();

        $product = Product::where('tenant_id', $owner->tenant_id)->where('is_active', true)->firstOrFail();

        $this->actingAs($owner)->post(route('sales.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => (float) $product->selling_price,
            'payment_method' => 'cash',
        ])->assertRedirect();

        $sale = Sale::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();

        $this->post(route('site-settings.update'), [
            'brand_name' => 'Ghaffar',
            'brand_accent' => 'Fuels',
            'support_phone' => '0300-9876543',
            'business_address' => 'Main GT Road, Gujranwala',
            'logo_file' => UploadedFile::fake()->image('receipt-logo.png', 120, 120),
        ])->assertRedirect();

        $this->trackFiles($owner->tenant_id);
        $logoPath = SiteSetting::allAsMap($owner->tenant_id)['logo_path'];

        $this->get(route('sales.receipt', $sale))
            ->assertStatus(200)
            ->assertSee('Ghaffar Fuels')
            ->assertSee('0300-9876543')
            ->assertSee('Main GT Road, Gujranwala')
            ->assertSee($logoPath, false);
    }
}
