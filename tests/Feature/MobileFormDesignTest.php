<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileFormDesignTest extends TestCase
{
    public function test_mobile_create_edit_forms_match_design1_side_by_side_pairs(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));

        // Picture wala design: orange header, CREATE/EDIT pill, cream background,
        // uppercase labels, safed gol input orange dot, Cancel + Save neeche
        $this->assertStringContainsString('.pf-form-head', $layout);
        $this->assertStringContainsString('linear-gradient(120deg,#ff8a00,#ff5e00 55%,#f24e00)', $layout);
        $this->assertStringContainsString('.pf-form-pill', $layout);
        $this->assertStringContainsString('Create / Edit same design', $layout);
        $this->assertStringContainsString('radial-gradient(circle at 15px 50%, #ff6d00 4px', $layout);
        $this->assertStringContainsString('.pf-form-cancel', $layout);

        // Side by side: 2 fields ek row, naam/address/notes full width
        $this->assertStringContainsString('form.pf-mform', $layout);
        $this->assertStringContainsString('grid-template-columns:1fr 1fr !important', $layout);
        $this->assertStringContainsString('.pf-field.pf-full', $layout);
        $this->assertStringContainsString("form.pf-entry-form", $layout);

        // Sirf mobile par, laptop forms waisay hi
        $pos = strpos($layout, 'Mobile create/edit forms: Design 1 Side by Side Pairs');
        $mediaPos = strrpos(substr($layout, 0, $pos), '@media (max-width: 1023px)');
        $this->assertNotFalse($mediaPos);
        $this->assertStringContainsString("matchMedia('(max-width: 1023px)')", $layout);

        // Saare create/edit forms marked hain, Daily Entry / POS exclude hai
        $views = [
            'customers/index.blade.php', 'customers/edit.blade.php',
            'purchases/index.blade.php', 'finance/expenses.blade.php',
            'finance/index.blade.php', 'products/index.blade.php',
            'tanks/index.blade.php', 'employees/index.blade.php',
            'drivers/index.blade.php', 'drivers/edit.blade.php',
            'trips/index.blade.php', 'dispensers/index.blade.php',
            'stations/index.blade.php', 'meters/index.blade.php',
            'daily/entry-names.blade.php', 'closings/index.blade.php',
            'accounting/index.blade.php', 'settings/site.blade.php',
            'profile/edit.blade.php', 'backup/index.blade.php',
            'admin/tenants/index.blade.php', 'admin/settings/index.blade.php',
            'admin/themes/index.blade.php',
        ];
        $count = 0;
        foreach ($views as $view) {
            $content = file_get_contents(resource_path('views/' . $view));
            $this->assertStringContainsString('pf-entry-form', $content, $view);
            $count += substr_count($content, 'pf-entry-form');
        }
        $this->assertGreaterThanOrEqual(40, $count);

        foreach (['meters/nozzle-entry.blade.php', 'daily/cash-sale.blade.php', 'daily/cash-book.blade.php'] as $excluded) {
            $content = file_get_contents(resource_path('views/' . $excluded));
            $this->assertStringNotContainsString('pf-entry-form', $content, $excluded);
        }
    }
}
