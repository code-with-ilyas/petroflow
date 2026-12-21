<?php

namespace Tests\Feature;

use App\Mail\CustomerUdharStatementMail;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PhaseEightEmailAndSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_udhar_statement_can_be_sent_via_email(): void
    {
        Mail::fake();

        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $customer = Customer::where('tenant_id', $owner->tenant_id)->firstOrFail();

        $this->post(route('customers.email', $customer), [
            'email' => 'fleet@alkaram.com',
        ])->assertRedirect();

        Mail::assertSent(CustomerUdharStatementMail::class, function ($mail) {
            return $mail->hasTo('fleet@alkaram.com');
        });
    }

    public function test_only_super_admin_can_update_per_tenant_home_page_settings_without_affecting_others(): void
    {
        $singleOwner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($singleOwner);
        $this->get(route('admin.settings.index'))->assertStatus(403);

        $admin = User::where('email', 'net3ilyas@gmail.com')->firstOrFail();
        $this->actingAs($admin);

        $singleTenant = Tenant::where('slug', 'al-noor-petrol-pump')->firstOrFail();

        $this->post(route('admin.settings.update'), [
            'tenant_id' => $singleTenant->id,
            'brand_name' => 'Al-Noor',
            'brand_accent' => 'Fuels',
            'brand_tagline' => 'Gujranwala Station',
            'hero_badge' => 'Client Specific Portal',
            'hero_title' => 'Al-Noor Petrol & CNG Portal',
            'hero_subtitle' => 'Exclusive branding for Al-Noor.',
            'support_email' => 'help@alnoor.pk',
            'footer_title' => 'Al-Noor Fuel System',
        ])->assertRedirect(route('admin.settings.index', ['tenant_id' => $singleTenant->id]));

        // Client-specific URL shows Al-Noor branding
        $this->get(route('home', ['client' => $singleTenant->slug]))
            ->assertStatus(200)
            ->assertSee('Al-Noor')
            ->assertSee('Al-Noor Petrol &amp; CNG Portal', false);

        // Global default URL is untouched and does NOT show Al-Noor branding
        $this->actingAs($admin);
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('Al-Noor Petrol &amp; CNG Portal', false);

        // Multi-pump owner does NOT see Al-Noor branding
        $multiOwner = User::where('email', 'multi@pso-erp.com')->firstOrFail();
        $this->actingAs($multiOwner);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Al-Noor');

        // Super Admin updating Global Default (tenant_id = null) becomes the
        // platform default: tenants WITHOUT their own branding fall back to
        // it, while a tenant WITH its own branding stays unaffected.
        $this->actingAs($admin);
        $this->post(route('admin.settings.update'), [
            'brand_name' => 'Ilyas Admin',
            'brand_accent' => 'HQ',
            'brand_tagline' => 'Super Admin Only',
            'support_email' => 'net3ilyas@gmail.com',
            'footer_title' => 'Ilyas Admin Portal',
        ])->assertRedirect(route('admin.settings.index'));

        $this->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Ilyas Admin');

        // Multi-pump tenant has no own branding yet, so the platform default applies.
        $this->actingAs($multiOwner);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Ilyas Admin');

        // Once the tenant sets its own branding, it wins over the default.
        \App\Models\SiteSetting::setMany([
            'brand_name' => 'MultiOwn',
            'brand_accent' => 'Fuels',
        ], $multiOwner->tenant_id);

        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('MultiOwn')
            ->assertDontSee('Ilyas Admin');

        // The Al-Noor tenant branding set earlier is still intact.
        $this->get(route('home', ['client' => $singleTenant->slug]))
            ->assertStatus(200)
            ->assertSee('Al-Noor');
    }
}
