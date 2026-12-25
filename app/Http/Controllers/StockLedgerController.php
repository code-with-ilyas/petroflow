<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\FuelTank;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ExcelExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Phase 3 (3.1): Stock Movement Ledger page.
 * Live controls (search / product / tank / dates) — no Filter/Apply
 * buttons, controls submit on change/input.
 */
class StockLedgerController extends Controller
{
    use ResolvesStationScope;

    private function filteredQuery(Request $request): Builder
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        return StockMovement::with(['product', 'tank', 'station', 'creator'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', (int) $request->input('product_id')))
            ->when($request->filled('tank_id'), fn ($q) => $q->where('tank_id', (int) $request->input('tank_id')))
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from_date')))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to_date')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->input('search') . '%';
                $q->where(function ($sq) use ($term) {
                    $sq->where('movement_type', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', $term))
                        ->orWhereHas('tank', fn ($tq) => $tq->where('name', 'like', $term));
                });
            })
            ->latest('id');
    }

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $products = Product::where('tenant_id', $tenantId)
            ->whereIn('category', $request->user()->tenant->allowedProductCategories())
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('name')->get();

        $tanks = FuelTank::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('name')->get();

        // Ledger balance check per product: sum(in) - sum(out) vs stock.
        $balances = StockMovement::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->selectRaw('product_id, SUM(qty_in) - SUM(qty_out) as ledger_balance')
            ->groupBy('product_id')
            ->pluck('ledger_balance', 'product_id');

        return view('stock-ledger.index', [
            'movements' => $this->filteredQuery($request)->paginate(100)->withQueryString(),
            'products' => $products,
            'tanks' => $tanks,
            'balances' => $balances,
            'stations' => $scope['stations'],
        ]);
    }

    public function printLedger(Request $request): View
    {
        return view('stock-ledger.print', [
            'movements' => $this->filteredQuery($request)->take(500)->get(),
            'fromDate' => $request->input('from_date'),
            'toDate' => $request->input('to_date'),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $movements = $this->filteredQuery($request)->take(5000)->get();

        return response()->streamDownload(function () use ($movements) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Product', 'Tank', 'Type', 'Qty In', 'Qty Out', 'Balance After', 'Tank Balance', 'Unit Cost', 'Notes', 'By']);
            foreach ($movements as $m) {
                fputcsv($handle, [
                    $m->created_at->format('Y-m-d H:i'),
                    $m->product->name,
                    $m->tank?->name,
                    $m->typeLabel(),
                    $m->qty_in,
                    $m->qty_out,
                    $m->balance_after,
                    $m->tank_balance_after,
                    $m->unit_cost,
                    $m->notes,
                    $m->creator?->name,
                ]);
            }
            fclose($handle);
        }, 'stock_ledger_' . now()->format('Ymd_His') . '.csv');
    }

    public function exportPdf(Request $request): Response
    {
        $pdf = Pdf::loadView('stock-ledger.print', [
            'movements' => $this->filteredQuery($request)->take(500)->get(),
            'fromDate' => $request->input('from_date'),
            'toDate' => $request->input('to_date'),
        ]);

        return $pdf->download('stock_ledger_' . now()->format('Ymd') . '.pdf');
    }

    /** Phase 4 (4.2): Excel export of the filtered ledger. */
    public function exportExcel(Request $request, ExcelExportService $excel): Response
    {
        $rows = [['Date', 'Product', 'Tank', 'Type', 'Qty In', 'Qty Out', 'Balance After', 'Tank Balance', 'Unit Cost', 'Notes', 'By']];
        foreach ($this->filteredQuery($request)->take(5000)->get() as $m) {
            $rows[] = [$m->created_at->format('Y-m-d H:i'), $m->product->name, $m->tank?->name,
                $m->typeLabel(), (float) $m->qty_in, (float) $m->qty_out, (float) $m->balance_after,
                $m->tank_balance_after !== null ? (float) $m->tank_balance_after : null,
                (float) $m->unit_cost, $m->notes, $m->creator?->name];
        }

        return $excel->download('stock_ledger_' . now()->format('Ymd_His') . '.xlsx', ['Stock Ledger' => $rows]);
    }
}
