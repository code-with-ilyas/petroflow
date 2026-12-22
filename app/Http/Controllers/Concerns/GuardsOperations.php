<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Customer;
use App\Models\DailyClosing;
use App\Models\Product;
use App\Models\Station;
use Carbon\CarbonInterface;

/**
 * Phase 1 safety blocks. Each method returns a `limit_modal` payload
 * (same style as the existing Credit Limit / Duplicate Meter blocks)
 * or null when the entry is allowed.
 */
trait GuardsOperations
{
    /**
     * Block when the requested quantity exceeds available stock.
     * Available stock is the lower of product stock and tank stock
     * (when a tank is linked), so neither can go negative.
     */
    protected function insufficientStockModal(Product $product, float $requested, ?float $tankStock = null, ?string $tankName = null): ?array
    {
        $productStock = (float) $product->current_stock;
        $available = $tankStock !== null ? min($productStock, $tankStock) : $productStock;

        if ($requested <= $available + 0.0005) {
            return null;
        }

        $unit = $product->unit ?: 'Litre';
        $details = [
            'Product' => $product->name,
            'Available Stock' => number_format(max($available, 0), 2) . ' ' . $unit,
            'Requested Quantity' => number_format($requested, 2) . ' ' . $unit,
            'Short By' => number_format($requested - $available, 2) . ' ' . $unit,
        ];

        if ($tankStock !== null) {
            $details['Product Stock'] = number_format($productStock, 2) . ' ' . $unit;
            $details[($tankName ? $tankName : 'Tank') . ' Stock'] = number_format($tankStock, 2) . ' ' . $unit;
        }

        return [
            'title' => 'Insufficient Stock',
            'message' => "This entry cannot be completed because {$product->name} does not have enough stock available. Stock can never go negative.",
            'details' => $details,
        ];
    }

    /**
     * Block entries dated on or before the latest approved daily
     * closing for the station. There is no unapprove path, so an
     * approved closing locks that date and everything before it.
     */
    protected function closingLockModal(int $tenantId, int $stationId, CarbonInterface|string $entryDate, string $entryLabel): ?array
    {
        $date = $entryDate instanceof CarbonInterface
            ? $entryDate->toDateString()
            : date('Y-m-d', strtotime((string) $entryDate));

        $closing = DailyClosing::where('tenant_id', $tenantId)
            ->where('station_id', $stationId)
            ->where('status', 'approved')
            ->whereDate('closing_date', '>=', $date)
            ->orderBy('closing_date')
            ->first();

        if (! $closing) {
            return null;
        }

        $stationName = Station::whereKey($stationId)->value('name');

        return [
            'title' => 'Daily Closing Locked',
            'message' => "This {$entryLabel} cannot be recorded because the daily closing for this date has already been approved. Approved closings lock that date and everything before it.",
            'details' => array_filter([
                'Station' => $stationName,
                'Entry Date' => date('d-m-Y', strtotime($date)),
                'Approved Closing Date' => $closing->closing_date->format('d-m-Y'),
            ]),
        ];
    }

    /**
     * Block a customer payment larger than the outstanding balance.
     */
    protected function overpaymentModal(Customer $customer, float $amount): ?array
    {
        $balance = (float) $customer->balance;

        if ($amount <= $balance + 0.0005) {
            return null;
        }

        return [
            'title' => 'Payment Exceeds Balance',
            'message' => "This payment cannot be received because it is more than {$customer->name}'s outstanding balance. Customer balance can never go negative.",
            'details' => [
                'Customer' => $customer->name,
                'Current Balance' => 'Rs. ' . number_format(max($balance, 0), 2),
                'Payment Amount' => 'Rs. ' . number_format($amount, 2),
                'Excess Amount' => 'Rs. ' . number_format($amount - $balance, 2),
            ],
            'action_label' => 'View Customer Ledger',
            'action_url' => route('customers.index'),
        ];
    }
}
