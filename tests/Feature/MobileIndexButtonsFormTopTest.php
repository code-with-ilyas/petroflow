<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileIndexButtonsFormTopTest extends TestCase
{
    public function test_mobile_index_pages_get_missing_add_and_cancel_buttons(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));

        // Index top row: Cancel + Add, sirf mobile par
        $this->assertStringContainsString('.pf-index-actions', $layout);
        $this->assertStringContainsString('.pf-index-cancel', $layout);
        $this->assertStringContainsString('.pf-index-add', $layout);
        $this->assertStringContainsString("cancel.textContent = 'Cancel'", $layout);

        // Audit mein missing Add: Products (sirf desktop table mein tha)
        // aur Meters (Add tha hi nahi) — permission ke saath hi dikhega
        $this->assertStringContainsString("missingAdd['/products']", $layout);
        $this->assertStringContainsString("route('products.create')", $layout);
        $this->assertStringContainsString("missingAdd['/meters']", $layout);
        $this->assertStringContainsString("route('meters.create')", $layout);
        $this->assertStringContainsString("@can('stock.manage')", $layout);
        $this->assertStringContainsString("@can('sales.create')", $layout);

        // Maujooda Add button duplicate nahi banta, utha kar Cancel ke saath ata hai;
        // card ke andar wale action aur desktop-only Add nahi uthaye jate
        $this->assertStringContainsString("!a.closest('.pf-card, .pf-desktop-only, .pf-form-actions')", $layout);
        $this->assertStringContainsString('bar.appendChild(existing)', $layout);

        // Sirf index/list pages par, Daily Entry flow par nahi
        $this->assertStringContainsString("main.querySelector('[data-pf-list]')", $layout);
    }

    public function test_mobile_create_edit_save_button_is_on_top_not_bottom(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));

        // Save/Update + Cancel form ke top par, bottom par duplicate nahi
        $this->assertStringContainsString('form.insertBefore(actions, form.firstChild)', $layout);
        $this->assertStringNotContainsString('form.appendChild(actions)', $layout);
        $this->assertStringContainsString('position:sticky; top:.5rem', $layout);

        // Create aur Edit same Design 1 design waisa hi
        $this->assertStringContainsString('.pf-form-head', $layout);
        $this->assertStringContainsString('grid-template-columns:1fr 1fr !important', $layout);
    }
}
