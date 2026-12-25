<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FooterTaglinePaginationTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'single@pso-erp.com')->firstOrFail();
    }

    private function otherOwner(): User
    {
        return User::where('email', 'multi@pso-erp.com')->firstOrFail();
    }

    public function test_defaults_when_nothing_saved(): void
    {
        $owner = $this->owner();
        SiteSetting::where('tenant_id', $owner->tenant_id)
            ->whereIn('key', ['footer_tagline', 'dashboard_title'])->delete();

        $this->assertSame('Fueling a Better Tomorrow', SiteSetting::footerTagline($owner->tenant_id));
        $this->assertSame('Petrol Pump & CNG Management System', SiteSetting::dashboardTitle($owner->tenant_id));

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Fueling a Better Tomorrow')
            ->assertSee('Petrol Pump &amp; CNG Management System', false);
    }

    public function test_owner_saves_footer_tagline_and_dashboard_title_per_tenant(): void
    {
        $owner = $this->owner();
        $other = $this->otherOwner();

        $this->actingAs($owner)->get(route('site-settings.index'))
            ->assertOk()
            ->assertSee('Dashboard Title')
            ->assertSee('Footer Tagline');

        $this->actingAs($owner)->post(route('site-settings.update'), [
            'brand_name' => 'Ghaffar',
            'dashboard_title' => 'Ghaffar Pump Control Room',
            'footer_tagline' => 'Har Safar, Bharosa Hamara',
        ])->assertRedirect(route('site-settings.index'));

        $this->assertSame('Har Safar, Bharosa Hamara', SiteSetting::footerTagline($owner->tenant_id));
        $this->assertSame('Ghaffar Pump Control Room', SiteSetting::dashboardTitle($owner->tenant_id));

        // Shows on the dashboard header, sidebar card and footer.
        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ghaffar Pump Control Room')
            ->assertSee('Har Safar, Bharosa Hamara');

        // Per-tenant isolation: other tenant keeps its own/default values.
        $this->assertNotSame('Har Safar, Bharosa Hamara', SiteSetting::footerTagline($other->tenant_id));
        $this->actingAs($other)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Har Safar, Bharosa Hamara')
            ->assertDontSee('Ghaffar Pump Control Room');
    }

    public function test_lists_paginate_100_per_page(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $checks = [
            ['products.index', 'products'],
            ['products.index', 'priceHistories'],
            ['tanks.index', 'tanks'],
            ['tanks.index', 'dipReadings'],
            ['dispensers.index', 'dispensers'],
            ['dispensers.index', 'nozzles'],
            ['purchases.index', 'purchases'],
            ['purchases.index', 'returns'],
            ['meters.index', 'readings'],
            ['meters.index', 'cngReadings'],
            ['customers.index', 'customers'],
            ['closings.index', 'closings'],
            ['employees.index', 'employees'],
            ['drivers.index', 'drivers'],
            ['trips.index', 'trips'],
            ['stock-ledger.index', 'movements'],
            ['audit.index', 'logs'],
            ['accounting.index', 'entries'],
            ['reports.index', 'salesPage'],
        ];

        foreach ($checks as [$route, $key]) {
            $response = $this->get(route($route));
            $response->assertOk();
            $paginator = $response->viewData($key);
            $this->assertNotNull($paginator, "{$route} missing {$key}");
            $this->assertSame(100, $paginator->perPage(), "{$route} {$key} not 100 per page");
            $this->assertLessThanOrEqual(100, $paginator->count(), "{$route} {$key} shows more than 100");
        }
    }

    public function test_second_page_serial_starts_at_101(): void
    {
        $owner = $this->owner();
        $stationId = $owner->tenant->stations()->value('id');
        for ($i = 1; $i <= 105; $i++) {
            Customer::create(['tenant_id' => $owner->tenant_id, 'station_id' => $stationId, 'name' => "Pagination Customer {$i}", 'phone' => "0300{$i}", 'is_active' => true]);
        }
        $page2 = $this->actingAs($owner)->get(route('customers.index', ['customers_page' => 2]));
        $page2->assertOk();
        $this->assertSame(101, $page2->viewData('customers')->firstItem());
        $page2->assertSee('>101</td>', false);
    }
}
