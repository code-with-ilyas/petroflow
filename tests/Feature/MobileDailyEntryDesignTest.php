<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileDailyEntryDesignTest extends TestCase
{
    public function test_mobile_daily_entry_first_design_buttons_on_top(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));
        $nozzle = file_get_contents(resource_path('views/meters/nozzle-entry.blade.php'));
        $cashSale = file_get_contents(resource_path('views/daily/cash-sale.blade.php'));
        $cashBook = file_get_contents(resource_path('views/daily/cash-book.blade.php'));

        // Pehla design: orange header, PAGE pill, step chips, buttons upar header mein
        $this->assertStringContainsString('pf-daily-head', $layout);
        $this->assertStringContainsString('linear-gradient(120deg,#ff8a00,#ff5e00 55%,#f24e00)', $layout);
        $this->assertStringContainsString('PAGE {{ $flowStep }} / 3', $layout);
        $this->assertStringContainsString('pf-daily-chip-active', $layout);
        $this->assertStringContainsString('class="pf-daily-cancel">Cancel</a>', $layout);
        $this->assertStringContainsString('form="{{ $flowFormId }}" class="pf-daily-save"', $layout);
        // Neeche wala duplicate Save mobile par chhupa hai
        $this->assertStringContainsString('.pf-daily-bottom button[type="submit"] { display:none !important; }', $layout);
        // Sirf mobile: media query ke andar
        $this->assertStringContainsString('@media (max-width: 1023px) {', $layout);

        // Teeno pages: step, subtitle aur form id
        $this->assertStringContainsString("@section('flow_step', '1')", $nozzle);
        $this->assertStringContainsString("@section('flow_form_id', 'nozzleEntryForm')", $nozzle);
        $this->assertStringContainsString("@section('flow_step', '2')", $cashSale);
        $this->assertStringContainsString('id="cashSaleForm"', $cashSale);
        $this->assertStringContainsString("@section('flow_step', '3')", $cashBook);
        $this->assertStringContainsString('id="cashBookForm"', $cashBook);

        // Flow waisa hi: Save agle page par, alag link nahi
        $this->assertStringContainsString('Save → Cash Sale', $nozzle);
        $this->assertStringContainsString('Save → Cash Book', $cashSale);
    }
}
