<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileCardTablesTest extends TestCase
{
    public function test_mobile_tables_are_cards_without_arrow_and_laptop_table_stays(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));

        // Mobile: har table card list, side scroll khatam
        $this->assertStringContainsString('table.mobile-card-table', $layout);
        $this->assertStringContainsString('content:attr(data-label)', $layout);
        $this->assertStringContainsString("td.dataset.label = label", $layout);
        $this->assertStringNotContainsString('table { min-width: 560px; }', $layout);

        // Card par arrow/back nishan nahi
        $this->assertStringNotContainsString('content:"›"', $layout);
        $this->assertStringNotContainsString("content:'›'", $layout);
        $this->assertStringNotContainsString('content:"<"', $layout);

        // Laptop purani table/style waisa hi (card CSS sirf mobile media query mein hai)
        $mobilePos = strpos($layout, 'Mobile tables: Design 1 Customer Khata Cards style');
        $mediaPos = strrpos(substr($layout, 0, $mobilePos), '@media (max-width: 1023px)');
        $this->assertNotFalse($mediaPos);
        $this->assertStringContainsString('#0b2545', $layout);
    }

    public function test_mobile_lists_match_design1_picture_cards(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));
        $card = file_get_contents(resource_path('views/components/mobile-card.blade.php'));
        $head = file_get_contents(resource_path('views/partials/mobile-list-head.blade.php'));

        // Picture wala card: peach avatar circle, naam+amount ek line, pill, rangdar actions
        $this->assertStringContainsString('.pf-avatar', $layout);
        $this->assertStringContainsString('background:#fdeadd', $layout);
        $this->assertStringContainsString('.pf-pill-red', $layout);
        $this->assertStringContainsString('.pf-pill-green', $layout);
        $this->assertStringContainsString('.pf-act-green', $layout);
        $this->assertStringContainsString('pf-card-amount', $card);
        $this->assertStringContainsString('pf-avatar', $card);

        // Gol search + filter chips, aur un ka filter JS
        $this->assertStringContainsString('pf-search', $head);
        $this->assertStringContainsString('pf-chip', $head);
        $this->assertStringContainsString('data-pf-list', $layout);
        $this->assertStringContainsString('pf-chip-active', $layout);

        // Har main list mobile par picture card, laptop par purani table
        $lists = [
            'customers/index.blade.php',
            'daily/partials/entries-record-body.blade.php',
            'tanks/index.blade.php',
            'purchases/index.blade.php',
            'finance/expenses.blade.php',
            'daily/cash-book-records.blade.php',
            'products/index.blade.php',
            'reports/index.blade.php',
            'employees/index.blade.php',
            'admin/tenants/index.blade.php',
            'stock-ledger/index.blade.php',
            'finance/index.blade.php',
            'backup/index.blade.php',
        ];
        foreach ($lists as $list) {
            $view = file_get_contents(resource_path('views/' . $list));
            $this->assertStringContainsString('pf-mobile', $view, $list);
            $this->assertStringContainsString('x-mobile-card', $view, $list);
            $this->assertStringContainsString('pf-desktop-only', $view, $list);
            $this->assertStringContainsString('mobile-list-head', $view, $list);
        }
    }
}
