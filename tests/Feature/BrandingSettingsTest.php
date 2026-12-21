<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BrandingSettingsTest extends TestCase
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

    private function superAdmin(): User
    {
        return User::where('email', 'net3ilyas@gmail.com')->firstOrFail();
    }

    public function test_super_admin_can_save_software_name_support_phone_logo_and_favicon(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post(route('admin.settings.update'), [
            'brand_name' => 'Ghaffar',
            'brand_accent' => 'Fuels',
            'brand_tagline' => 'Fueling a Better Tomorrow',
            'support_email' => 'support@ghaffar.pk',
            'support_phone' => '0300-1234567',
            'logo_file' => UploadedFile::fake()->image('logo.png', 120, 120),
            'favicon_file' => UploadedFile::fake()->image('favicon.png', 32, 32),
        ])->assertRedirect(route('admin.settings.index'));

        $settings = SiteSetting::allAsMap(null);
        $this->assertSame('Ghaffar', $settings['brand_name']);
        $this->assertSame('0300-1234567', $settings['support_phone']);
        $this->assertNotEmpty($settings['logo_path'] ?? null);
        $this->assertNotEmpty($settings['favicon_path'] ?? null);
        $this->assertFileExists(public_path($settings['logo_path']));
        $this->assertFileExists(public_path($settings['favicon_path']));

        $this->createdFiles = [$settings['logo_path'], $settings['favicon_path']];

        // Software name + favicon helpers resolve from global settings.
        $this->assertSame('Ghaffar Fuels', SiteSetting::softwareName());
        $this->assertStringContainsString($settings['favicon_path'], SiteSetting::faviconUrl());
    }

    public function test_replacing_logo_and_favicon_removes_old_files(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post(route('admin.settings.update'), [
            'brand_name' => 'First',
            'support_email' => 'support@ghaffar.pk',
            'logo_file' => UploadedFile::fake()->image('logo-one.png', 100, 100),
            'favicon_file' => UploadedFile::fake()->image('favicon-one.png', 32, 32),
        ])->assertRedirect();

        $first = SiteSetting::allAsMap(null);
        $this->assertFileExists(public_path($first['logo_path']));
        $this->assertFileExists(public_path($first['favicon_path']));

        $this->post(route('admin.settings.update'), [
            'brand_name' => 'Second',
            'support_email' => 'support@ghaffar.pk',
            'logo_file' => UploadedFile::fake()->image('logo-two.png', 100, 100),
            'favicon_file' => UploadedFile::fake()->image('favicon-two.png', 32, 32),
        ])->assertRedirect();

        $second = SiteSetting::allAsMap(null);
        $this->assertNotSame($first['logo_path'], $second['logo_path']);
        $this->assertNotSame($first['favicon_path'], $second['favicon_path']);
        $this->assertFileDoesNotExist(public_path($first['logo_path']));
        $this->assertFileDoesNotExist(public_path($first['favicon_path']));
        $this->assertFileExists(public_path($second['logo_path']));
        $this->assertFileExists(public_path($second['favicon_path']));

        $this->createdFiles = [$second['logo_path'], $second['favicon_path']];
    }

    public function test_non_super_admin_cannot_update_settings(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $this->post(route('admin.settings.update'), [
            'brand_name' => 'Hacked',
            'support_email' => 'hacked@example.com',
        ])->assertStatus(403);
    }

    public function test_login_page_shows_software_name_and_favicon(): void
    {
        SiteSetting::setMany([
            'brand_name' => 'Ghaffar',
            'brand_accent' => 'Fuels',
            'favicon_path' => 'uploads/test-favicon.png',
        ], null);

        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('Ghaffar Fuels')
            ->assertSee('uploads/test-favicon.png', false);
    }
}
