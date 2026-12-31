<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTopBoxesDashboardDesignTest extends TestCase
{
    public function test_home_top_boxes_aaj_hisaab_dashboard_design_and_notification(): void
    {
        $owner = file_get_contents(resource_path('views/dashboard/owner.blade.php'));
        $bell = file_get_contents(resource_path('views/partials/notification-bell.blade.php'));
        $controller = file_get_contents(app_path('Http/Controllers/DashboardController.php'));

        foreach (['Welcome Back', 'Cash in Hand', 'Aaj Ki Sale', 'Baqaya (Udhar)', 'AAJ KA HISAAB',
            'Fuel Sale', 'Lubricant Sale', 'Kharchay', 'From Date', 'To Date', 'Apply / Dekhen',
            'Cancel', 'Total Sale', 'Total Purchase', 'Total Expenses', 'Net Profit',
            'Sale vs Purchase', 'salePurchaseChart'] as $text) {
            $this->assertStringContainsString($text, $owner);
        }
        // Asal data variables, sample amounts nahi
        foreach (['$cashInHand', '$todaySales', '$customerReceivables', '$todayFuelSales',
            '$rangeSales', '$rangePurchases', '$rangeExpenses', '$rangeNetProfit'] as $var) {
            $this->assertStringContainsString($var, $owner);
        }
        $this->assertStringContainsString('baqayaCustomersCount', $controller);
        $this->assertStringContainsString('rangeNetProfit', $controller);
        // Notification panel mobile screen ke andar, close X
        $this->assertStringContainsString('max-lg:left-3', $bell);
        $this->assertStringContainsString('max-lg:right-3', $bell);
        $this->assertStringContainsString('Close notifications', $bell);
        // Baki cheezein waisi hi
        $this->assertStringContainsString('KHATA', $owner);
        $this->assertStringContainsString('CASH IN HAND', $owner);
    }

    public function test_boxes_below_khata_dashboard_heading_and_site_settings_design1(): void
    {
        $owner = file_get_contents(resource_path('views/dashboard/owner.blade.php'));
        // 4 boxes KHATA 6 boxes ke neeche
        $this->assertLessThan(strpos($owner, 'Welcome Back'), strpos($owner, 'KHATA'));
        $this->assertStringContainsString('>DASHBOARD</h3>', $owner);
        // Mobile Dashboard upar visible: KHATA ke foran baad, 4 boxes/TODAY se pehle
        $this->assertLessThan(strpos($owner, 'Welcome Back'), strpos($owner, '>DASHBOARD</h3>'));
        $this->assertLessThan(strpos($owner, '>TODAY</h3>'), strpos($owner, '>DASHBOARD</h3>'));
        $site = file_get_contents(resource_path('views/settings/site.blade.php'));
        foreach (['pf-site-settings', 'data-pf-title="Site Settings"', 'brand_name', 'brand_accent',
            'brand_tagline', 'dashboard_title', 'footer_tagline', 'logo_file', 'favicon_file',
            'support_phone', 'support_email', 'business_address'] as $text) {
            $this->assertStringContainsString($text, $site);
        }
        // Logo card sections se pehle (Design 1 picture)
        $this->assertLessThan(strpos($site, 'Software / Station Name'), strpos($site, 'Logo &amp; Favicon'));
    }
}
