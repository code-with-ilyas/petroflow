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
}
