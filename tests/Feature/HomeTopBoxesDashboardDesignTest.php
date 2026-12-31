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

        foreach (['Welcome Back', 'Cash in Hand', 'Aaj Ki Sale', 'Baqaya (Udhar)', 'Daily Record'] as $text) {
            $this->assertStringContainsString($text, $owner);
        }
        // Asal data variables, sample amounts nahi
        foreach (['$cashInHand', '$todaySales', '$customerReceivables'] as $var) {
            $this->assertStringContainsString($var, $owner);
        }
        $this->assertStringContainsString('baqayaCustomersCount', $controller);
        // Notification panel mobile screen ke andar, close X
        $this->assertStringContainsString('max-lg:left-3', $bell);
        $this->assertStringContainsString('max-lg:right-3', $bell);
        $this->assertStringContainsString('Close notifications', $bell);
        // Baki cheezein waisi hi
        $this->assertStringContainsString('KHATA', $owner);
        // Aaj Ka Hisaab sirf Home par hai (Dashboard se shift), asal data variables ke saath
        foreach (['AAJ KA HISAAB', '>TODAY</h3>', 'Fuel Sale', 'Lubricant Sale', 'Kharchay',
            '$todayFuelSales', '$todayLubricantSales', '$todayExpenses'] as $text) {
            $this->assertStringContainsString($text, $owner);
        }
        $this->assertStringContainsString('hidden lg:contents', $owner);
    }

    public function test_boxes_below_khata_dashboard_heading_and_site_settings_design1(): void
    {
        $owner = file_get_contents(resource_path('views/dashboard/owner.blade.php'));
        // 4 boxes KHATA 6 boxes ke neeche
        $this->assertLessThan(strpos($owner, 'Welcome Back'), strpos($owner, 'KHATA'));
        // Dashboard Design 1 Home par mix nahi, View Dashboard (Reports) page ke andar hai
        $this->assertStringNotContainsString('>DASHBOARD</h3>', $owner);
        $this->assertStringNotContainsString('salePurchaseChart', $owner);
        $this->assertStringContainsString("route('reports.index')", $owner);
        $reports = file_get_contents(resource_path('views/reports/index.blade.php'));
        foreach (['>DASHBOARD</h3>', 'From Date', 'To Date', 'Apply / Dekhen', 'Cancel',
            'Total Sale', 'Total Purchase', 'Total Expenses', 'Net Profit',
            'Sale vs Purchase', 'salePurchaseChart',
            '$salesTotal', '$purchasesTotal',
            '$expensesTotal', '$netProfit', 'Export PDF', 'Month-End Stock Report'] as $text) {
            $this->assertStringContainsString($text, $reports);
        }
        // Aaj Ka Hisaab Dashboard (Reports) par duplicate nahi
        $this->assertStringNotContainsString('AAJ KA HISAAB', $reports);
        $reportController = file_get_contents(app_path('Http/Controllers/ReportController.php'));
        $this->assertStringContainsString('chartLabels', $reportController);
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
