<?php

namespace App\Console\Commands;

use App\Services\StockReportService;
use Illuminate\Console\Command;

class GenerateMonthlyStockReport extends Command
{
    protected $signature = 'stock:month-end-report {--month= : Target month in YYYY-MM format}';

    protected $description = 'Automatically generate month-end current stock reports for all stations';

    public function handle(StockReportService $service): int
    {
        $month = $this->option('month') ?: now()->format('Y-m');
        $count = $service->generateMonthlySnapshots($month);

        $this->info("Generated {$count} month-end stock report snapshot(s) for {$month}.");

        return self::SUCCESS;
    }
}
