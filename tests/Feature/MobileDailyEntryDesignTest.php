<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileDailyEntryDesignTest extends TestCase
{
    public function test_daily_entry_compact_header_pill_links_mobile_and_laptop(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));
        $nozzle = file_get_contents(resource_path('views/meters/nozzle-entry.blade.php'));
        $cashSale = file_get_contents(resource_path('views/daily/cash-sale.blade.php'));
        $cashBook = file_get_contents(resource_path('views/daily/cash-book.blade.php'));
        $meter = file_get_contents(app_path('Http/Controllers/MeterReadingController.php'));
        $daily = file_get_contents(app_path('Http/Controllers/DailySaleController.php'));

        // Compact orange header dono views par: chhota title, chhote buttons
        $this->assertStringContainsString('pf-daily-head', $layout);
        $this->assertStringContainsString('linear-gradient(120deg,#ff8a00,#ff5e00 55%,#f24e00)', $layout);
        // Revised6: Closing Reading/title text nahi, Cancel/Save header ke sab se neeche
        $this->assertStringNotContainsString('<div class="pf-daily-title">', $layout);
        $this->assertLessThan(strpos($layout, 'pf-daily-cancel'), strpos($layout, "@yield('flow_header')"));
        $this->assertStringContainsString('.pf-black { background:#212121', $layout);
        $this->assertStringContainsString('pf-black px-2.5', $nozzle);
        $this->assertStringContainsString('class="pf-daily-date"', $layout);
        $this->assertStringNotContainsString('type="date" name="date" value="{{ $date }}"', $cashBook);
        $this->assertStringContainsString('class="pf-daily-cancel">Cancel</a>', $layout);
        $this->assertStringContainsString('form="{{ $flowFormId }}" class="pf-daily-save"', $layout);
        // Neeche wala duplicate Save chhupa hai, form ko zyada area
        $this->assertStringContainsString('.pf-daily-bottom button[type="submit"] { display:none !important; }', $layout);

        // Extra cheezein gayab: brand, PAGE pill, subtitle
        $this->assertStringNotContainsString('pf-daily-brand', $layout);
        $this->assertStringNotContainsString('PAGE {{ $flowStep }} / 3', $layout);
        $this->assertStringNotContainsString('flow_subtitle', $layout.$nozzle.$cashSale.$cashBook);

        // Nozzle / Cash Sale / Cash Book gol pill clickable links, date+shift saath
        $this->assertStringContainsString("route('nozzle-entry.index', array_filter(['date' => \$flowDate, 'shift' => \$flowShift]))", $layout);
        $this->assertStringContainsString("route('cash-sale.index', array_filter(['date' => \$flowDate, 'shift' => \$flowShift]))", $layout);
        $this->assertStringContainsString("route('cash-book.index', array_filter(['date' => \$flowDate, 'shift' => \$flowShift]))", $layout);
        $this->assertStringContainsString('>1. Nozzle</a>', $layout);
        $this->assertStringContainsString('>2. Cash Sale</a>', $layout);
        $this->assertStringContainsString('>3. Cash Book</a>', $layout);
        $this->assertStringContainsString('.pf-daily-chip-active { background:#fff; color:#f24e00 !important; }', $layout);

        // Teeno pages: title, step, date/shift, form id
        $this->assertStringContainsString("@section('flow_title', 'Closing Reading')", $nozzle);
        $this->assertStringContainsString("@section('flow_step', '1')", $nozzle);
        $this->assertStringContainsString("@section('flow_form_id', 'nozzleEntryForm')", $nozzle);
        $this->assertStringContainsString("@section('flow_step', '2')", $cashSale);
        $this->assertStringContainsString('id="cashSaleForm"', $cashSale);
        $this->assertStringContainsString("@section('flow_step', '3')", $cashBook);
        $this->assertStringContainsString('id="cashBookForm"', $cashBook);
        foreach ([$nozzle, $cashSale, $cashBook] as $page) {
            $this->assertStringContainsString("@section('flow_date', \$date)", $page);
            $this->assertStringContainsString("@section('flow_shift', \$shift)", $page);
        }

        // Pill link wapas usi date/shift par khule
        $this->assertStringContainsString("\$date = \$request->query('date', today()->toDateString());", $meter);
        $this->assertStringContainsString("old('reading_date', \$date)", $nozzle);
        $this->assertStringContainsString("'shift' => \$validated['shift_label']", $daily);
        $this->assertStringContainsString("compact('station', 'date', 'shift', 'rows', 'suggestions')", $daily);

        // Flow waisa hi: Save agle page par
        $this->assertStringContainsString('Save → Cash Sale', $nozzle);
        $this->assertStringContainsString('Save → Cash Book', $cashSale);
    }
}
