<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseElevenThemeColorsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_super_admin_can_access_and_update_per_tenant_theme_colors(): void
    {
        $singleOwner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($singleOwner);
        $this->get(route('admin.themes.index'))->assertStatus(403);

        $admin = User::where('email', 'net3ilyas@gmail.com')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('admin.themes.index'))->assertStatus(200)->assertSee('Theme &amp; Color Studio', false);

        $singleTenant = Tenant::where('slug', 'al-noor-petrol-pump')->firstOrFail();

        $this->post(route('admin.themes.update'), [
            'tenant_id' => $singleTenant->id,
            'theme_primary' => '#18181b',
            'theme_primary_dark' => '#09090b',
            'theme_primary_light' => '#27272a',
            'theme_accent' => '#dc2626',
            'theme_accent_hover' => '#b91c1c',
            'theme_surface' => '#f4f4f5',
            'theme_card' => '#ffffff',
            'theme_table_header' => '#fef2f2',
            'theme_text' => '#18181b',
        ])->assertRedirect(route('admin.themes.index', ['tenant_id' => $singleTenant->id]));

        // Single Pump Owner sees custom theme colors on Dashboard & Home
        $this->actingAs($singleOwner);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('#18181b')
            ->assertSee('#dc2626');

        // Multi-Pump Owner keeps default colors and does NOT see #dc2626
        $multiOwner = User::where('email', 'multi@pso-erp.com')->firstOrFail();
        $this->actingAs($multiOwner);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('#dc2626');
    }
}
