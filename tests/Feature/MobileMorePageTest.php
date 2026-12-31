<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileMorePageTest extends TestCase
{
    public function test_mobile_more_page_matches_design1_and_daily_circle_label(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));

        // Sirf More page: picture wala header, subtitle, groups, do-do pills
        $this->assertStringContainsString('pf-more-page', $layout);
        $this->assertStringContainsString('Saare links, groups mein', $layout);
        $this->assertStringContainsString('Roz ka Kaam', $layout);
        $this->assertStringContainsString('Khata &amp; Paisay', $layout);
        $this->assertStringContainsString('Reports &amp; Settings', $layout);
        $this->assertStringContainsString('grid-template-columns:1fr 1fr', $layout);
        $this->assertStringContainsString('pf-more-letter', $layout);
        $this->assertStringContainsString("route('daily-entries-record.index')", $layout);
        $this->assertStringContainsString("route('customers.index')", $layout);
        $this->assertStringContainsString("route('backup.index')", $layout);

        // Bottom nav Daily circle ke andar Daily Entry likha hai
        $this->assertStringContainsString('>Daily Entry</span></a>', $layout);

        // Alag Cash Sale / Cash Book link More mein nahi
        $more = substr($layout, strpos($layout, 'pf-more-page'), strpos($layout, 'function toggleUserDropdown') - strpos($layout, 'pf-more-page'));
        $this->assertStringNotContainsString('cash-sale', $more);
        $this->assertStringNotContainsString('Cash Sale</span>', $more);
    }
}
