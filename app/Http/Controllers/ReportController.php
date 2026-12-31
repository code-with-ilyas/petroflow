<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\MonthlyStockReport;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\ExcelExportService;
use App\Services\StockReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use ResolvesStationScope;

    /**
     * Build date-filtered report dataset shared by index and print views.
     *
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());

        $sales = Sale::with(['product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('status', 'completed')
            ->whereDate('sold_at', '>=', $fromDate)
            ->whereDate('sold_at', '<=', $toDate)
            ->latest('sold_at')
            ->get();

        $purchases = Purchase::with(['supplier', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->whereDate('purchased_at', '>=', $fromDate)
            ->whereDate('purchased_at', '<=', $toDate)
            ->latest('purchased_at')
            ->get();

        $expenses = Expense::with(['station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->whereDate('expense_date', '>=', $fromDate)
            ->whereDate('expense_date', '<=', $toDate)
            ->latest('expense_date')
            ->get();

        return [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'sales' => $sales,
            'purchases' => $purchases,
            'expenses' => $expenses,
            'salesTotal' => (float) $sales->sum('total_amount'),
            'purchasesTotal' => (float) $purchases->sum('total_amount'),
            'expensesTotal' => (float) $expenses->sum('amount'),
        ];
    }

    public function index(Request $request): View
    {
        $data = $this->buildReportData($request);
        $scope = $this->resolveStationScope($request);
        $data['salesPage'] = Sale::with(['product', 'station'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('status', 'completed')
            ->whereDate('sold_at', '>=', $data['fromDate'])
            ->whereDate('sold_at', '<=', $data['toDate'])
            ->latest('sold_at')
            ->paginate(100, ['*'], 'sales_page')->withQueryString();
        $data['auditLogs'] = AuditLog::with('user')
            ->where('tenant_id', $request->user()->tenant_id)
            ->latest()
            ->paginate(100, ['*'], 'audit_page')->withQueryString();

        // TODAY / Aaj Ka Hisaab (Home se Dashboard shift, asal aaj ka data)
        $todaySales = Sale::with('product')->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])->where('status', 'completed')
            ->whereDate('sold_at', today())->get();
        $data['todayLubricantSales'] = (float) $todaySales->filter(fn ($s) => $s->product && in_array($s->product->category, ['lubricant', 'engine_oil'], true))->sum('total_amount');
        $data['todayFuelSales'] = (float) $todaySales->sum('total_amount') - $data['todayLubricantSales'];
        $data['todayExpenses'] = (float) Expense::where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])->whereDate('expense_date', today())->sum('amount');

        // Dashboard Design 1 (View Dashboard / Reports page, mobile): net + chart asal totals se.
        $data['netProfit'] = $data['salesTotal'] - $data['purchasesTotal'] - $data['expensesTotal'];
        $chartLabels = []; $chartSales = []; $chartPurchases = [];
        $cursor = \Carbon\Carbon::parse($data['fromDate']); $end = \Carbon\Carbon::parse($data['toDate']);
        if ($cursor->gt($end)) { [$cursor, $end] = [$end, $cursor]; }
        $stepDays = max(1, (int) ceil(($cursor->diffInDays($end) + 1) / 14));
        while ($cursor->lte($end)) {
            $bucketEnd = $cursor->copy()->addDays($stepDays - 1); if ($bucketEnd->gt($end)) { $bucketEnd = $end->copy(); }
            $chartLabels[] = $cursor->format('d M');
            $chartSales[] = (float) $data['sales']->filter(fn ($sale) => $sale->sold_at && $sale->sold_at->betweenIncluded($cursor->copy()->startOfDay(), $bucketEnd->copy()->endOfDay()))->sum('total_amount');
            $chartPurchases[] = (float) $data['purchases']->filter(fn ($purchase) => $purchase->purchased_at && $purchase->purchased_at->betweenIncluded($cursor->copy()->startOfDay(), $bucketEnd->copy()->endOfDay()))->sum('total_amount');
            $cursor = $bucketEnd->addDay();
        }
        $data['chartLabels'] = $chartLabels; $data['chartSales'] = $chartSales; $data['chartPurchases'] = $chartPurchases;

        return view('reports.index', $data);
    }

    public function printReport(Request $request): View
    {
        return view('reports.print', $this->buildReportData($request));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());

        $sales = Sale::with(['product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('status', 'completed')
            ->whereDate('sold_at', '>=', $fromDate)
            ->whereDate('sold_at', '<=', $toDate)
            ->latest('sold_at')
            ->get();

        $filename = 'pso_sales_report_' . $fromDate . '_to_' . $toDate . '.csv';

        return response()->streamDownload(function () use ($sales) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Invoice', 'Date', 'Station', 'Type', 'Product', 'Quantity', 'Unit Price', 'Payment Method', 'Total Amount']);

            foreach ($sales as $sale) {
                fputcsv($handle, [
                    $sale->invoice_no,
                    $sale->sold_at->format('Y-m-d H:i'),
                    $sale->station->name,
                    $sale->sale_type,
                    $sale->product->name,
                    $sale->quantity,
                    $sale->unit_price,
                    $sale->payment_method,
                    $sale->total_amount,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());

        $sales = Sale::with(['product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('status', 'completed')
            ->whereDate('sold_at', '>=', $fromDate)
            ->whereDate('sold_at', '<=', $toDate)
            ->latest('sold_at')
            ->get();

        $pdf = Pdf::loadView('reports.pdf', [
            'tenant' => $request->user()->tenant,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'sales' => $sales,
            'salesTotal' => (float) $sales->sum('total_amount'),
        ]);

        return $pdf->download("pso_sales_report_{$fromDate}_to_{$toDate}.pdf");
    }

    public function stockReport(Request $request, StockReportService $stockService): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;
        $month = $request->input('month', now()->format('Y-m'));

        $data = $stockService->buildForScope($tenantId, $scope['stationIds'], $month);
        $data['snapshots'] = MonthlyStockReport::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('report_month')
            ->latest('generated_at')
            ->paginate(100, ['*'], 'stock_reports_page')->withQueryString();

        return view('reports.stock', $data);
    }

    public function generateStockSnapshot(Request $request, StockReportService $stockService): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');
        $count = $stockService->generateMonthlySnapshots($month, $request->user()->tenant_id);

        return back()->with('status', "Saved month-end stock snapshot for {$count} station(s) ({$month}).");
    }

    public function printStockReport(Request $request, StockReportService $stockService): View
    {
        $scope = $this->resolveStationScope($request);
        $month = $request->input('month', now()->format('Y-m'));

        return view('reports.stock-print', $stockService->buildForScope(
            $request->user()->tenant_id,
            $scope['stationIds'],
            $month
        ));
    }

    /** Phase 4 (4.2): Excel workbook — Sales, Purchases, Expenses sheets. */
    public function exportExcel(Request $request, ExcelExportService $excel): Response
    {
        $data = $this->buildReportData($request);

        $sales = [['Invoice', 'Date', 'Station', 'Type', 'Product', 'Quantity', 'Unit Price', 'Payment Method', 'Total Amount']];
        foreach ($data['sales'] as $sale) {
            $sales[] = [$sale->invoice_no, $sale->sold_at->format('Y-m-d H:i'), $sale->station->name,
                $sale->sale_type, $sale->product->name, (float) $sale->quantity, (float) $sale->unit_price,
                $sale->payment_method, (float) $sale->total_amount];
        }
        $sales[] = ['', '', '', '', '', '', '', 'Total Sales', $data['salesTotal']];

        $purchases = [['Invoice', 'Date', 'Station', 'Supplier', 'Product', 'Quantity', 'Rate', 'Tax', 'Paid', 'Total Amount']];
        foreach ($data['purchases'] as $pur) {
            $purchases[] = [$pur->invoice_no, $pur->purchased_at->format('Y-m-d H:i'), $pur->station->name,
                $pur->supplier->name, $pur->product->name, (float) $pur->quantity, (float) $pur->rate,
                (float) $pur->tax_amount, (float) $pur->paid_amount, (float) $pur->total_amount];
        }
        $purchases[] = ['', '', '', '', '', '', '', '', 'Total Purchases', $data['purchasesTotal']];

        $expenses = [['Date', 'Station', 'Category', 'Description', 'Amount']];
        foreach ($data['expenses'] as $exp) {
            $expenses[] = [$exp->expense_date->format('Y-m-d'), $exp->station->name,
                $exp->category ?? '', $exp->description ?? '', (float) $exp->amount];
        }
        $expenses[] = ['', '', '', 'Total Expenses', $data['expensesTotal']];

        return $excel->download(
            'pso_report_' . $data['fromDate'] . '_to_' . $data['toDate'] . '.xlsx',
            ['Sales' => $sales, 'Purchases' => $purchases, 'Expenses' => $expenses]
        );
    }
}
