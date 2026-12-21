<?php

namespace App\Services;

use App\Models\FuelTank;
use App\Models\MonthlyStockReport;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Tenant;
use Carbon\Carbon;

class StockReportService
{
    /**
     * Build live + month-filtered stock report data for a tenant and station list.
     *
     * @param  array<int>  $stationIds
     * @return array<string, mixed>
     */
    public function buildForScope(int $tenantId, array $stationIds, string $month): array
    {
        $startOfMonth = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $endOfMonth = (clone $startOfMonth)->endOfMonth();

        $products = Product::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $stationIds)
            ->orderBy('station_id')
            ->orderBy('name')
            ->get();

        $tanksByProduct = FuelTank::where('tenant_id', $tenantId)
            ->whereIn('station_id', $stationIds)
            ->get()
            ->groupBy('product_id');

        $purchasesByProduct = Purchase::where('tenant_id', $tenantId)
            ->whereIn('station_id', $stationIds)
            ->where('status', 'completed')
            ->whereBetween('purchased_at', [$startOfMonth, $endOfMonth])
            ->selectRaw('product_id, SUM(quantity) as qty_sum, SUM(total_amount) as amt_sum')
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $salesByProduct = Sale::where('tenant_id', $tenantId)
            ->whereIn('station_id', $stationIds)
            ->where('status', 'completed')
            ->whereBetween('sold_at', [$startOfMonth, $endOfMonth])
            ->selectRaw('product_id, SUM(quantity) as qty_sum, SUM(total_amount) as amt_sum')
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $rows = [];
        $totalStockQty = 0.0;
        $totalCostValue = 0.0;
        $totalRetailValue = 0.0;
        $totalPurchasedQty = 0.0;
        $totalSoldQty = 0.0;

        foreach ($products as $product) {
            $purchasedQty = (float) ($purchasesByProduct->get($product->id)->qty_sum ?? 0);
            $soldQty = (float) ($salesByProduct->get($product->id)->qty_sum ?? 0);
            $soldRevenue = (float) ($salesByProduct->get($product->id)->amt_sum ?? 0);
            $currentStock = (float) $product->current_stock;
            $costVal = round($currentStock * (float) $product->purchase_price, 2);
            $retailVal = round($currentStock * (float) $product->selling_price, 2);

            $productTanks = $tanksByProduct->get($product->id);
            $tankStock = $productTanks ? (float) $productTanks->sum('current_stock') : null;
            $tankCapacity = $productTanks ? (float) $productTanks->sum('capacity') : null;

            $totalStockQty += $currentStock;
            $totalCostValue += $costVal;
            $totalRetailValue += $retailVal;
            $totalPurchasedQty += $purchasedQty;
            $totalSoldQty += $soldQty;

            $rows[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'unit' => $product->unit,
                'station_name' => $product->station->name,
                'station_code' => $product->station->code,
                'purchased_qty' => $purchasedQty,
                'sold_qty' => $soldQty,
                'sold_revenue' => $soldRevenue,
                'current_stock' => $currentStock,
                'purchase_price' => (float) $product->purchase_price,
                'selling_price' => (float) $product->selling_price,
                'cost_value' => $costVal,
                'retail_value' => $retailVal,
                'tank_stock' => $tankStock,
                'tank_capacity' => $tankCapacity,
                'is_low_stock' => $product->isLowStock(),
            ];
        }

        return [
            'month' => $month,
            'monthLabel' => $startOfMonth->format('F Y'),
            'rows' => $rows,
            'totalStockQty' => $totalStockQty,
            'totalCostValue' => $totalCostValue,
            'totalRetailValue' => $totalRetailValue,
            'totalPurchasedQty' => $totalPurchasedQty,
            'totalSoldQty' => $totalSoldQty,
        ];
    }

    /**
     * Save or update a month-end stock snapshot for every station of a tenant (or all tenants).
     */
    public function generateMonthlySnapshots(?string $month = null, ?int $onlyTenantId = null): int
    {
        $reportMonth = $month ?: now()->format('Y-m');
        $count = 0;

        $tenants = Tenant::with('stations')
            ->when($onlyTenantId, fn ($q) => $q->where('id', $onlyTenantId))
            ->get();

        foreach ($tenants as $tenant) {
            foreach ($tenant->stations as $station) {
                $data = $this->buildForScope($tenant->id, [$station->id], $reportMonth);

                MonthlyStockReport::updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'station_id' => $station->id,
                        'report_month' => $reportMonth,
                    ],
                    [
                        'total_products' => count($data['rows']),
                        'total_stock_qty' => $data['totalStockQty'],
                        'total_cost_value' => $data['totalCostValue'],
                        'total_retail_value' => $data['totalRetailValue'],
                        'snapshot_data' => $data['rows'],
                        'generated_at' => now(),
                    ]
                );

                $count++;
            }
        }

        return $count;
    }
}
