<?php

namespace App\Services;

use App\Models\FuelTank;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Phase 3 (3.1/3.2): stock movement ledger + weighted-average cost.
 *
 * Every stock-changing path records a movement inside its own DB
 * transaction, after mutating product/tank stock, so the ledger
 * running balance always equals current stock.
 */
class StockLedgerService
{
    public function __construct(private readonly AccountingService $accounting)
    {
    }

    /**
     * Record one movement. Product/tank models must already carry
     * their post-movement stock (increment/decrement/update keep the
     * in-memory attribute in sync).
     */
    public function record(
        Product $product,
        ?FuelTank $tank,
        string $movementType,
        float $qtyIn,
        float $qtyOut,
        float $tankQtyIn = 0,
        float $tankQtyOut = 0,
        ?float $unitCost = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): StockMovement {
        return StockMovement::create([
            'tenant_id' => $product->tenant_id,
            'station_id' => $product->station_id,
            'product_id' => $product->id,
            'tank_id' => $tank?->id,
            'movement_type' => $movementType,
            'qty_in' => round($qtyIn, 2),
            'qty_out' => round($qtyOut, 2),
            'balance_after' => round((float) $product->current_stock, 2),
            'tank_qty_in' => round($tankQtyIn, 2),
            'tank_qty_out' => round($tankQtyOut, 2),
            'tank_balance_after' => $tank ? round((float) $tank->current_stock, 2) : null,
            'unit_cost' => round($unitCost ?? $this->averageCost($product), 4),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'created_by' => $userId,
        ]);
    }

    /**
     * Convenience for the common case where product and tank move by
     * the same quantity (purchase / sale / meter / CNG / trip).
     */
    public function recordInOut(
        Product $product,
        ?FuelTank $tank,
        string $movementType,
        float $qty,
        bool $isIn,
        ?float $unitCost = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): StockMovement {
        return $this->record(
            $product,
            $tank,
            $movementType,
            $isIn ? $qty : 0,
            $isIn ? 0 : $qty,
            $tank && $isIn ? $qty : 0,
            $tank && ! $isIn ? $qty : 0,
            $unitCost,
            $referenceType,
            $referenceId,
            $userId,
            $notes
        );
    }

    public function averageCost(Product $product): float
    {
        $avg = (float) ($product->average_cost ?? 0);

        return $avg > 0 ? $avg : (float) $product->purchase_price;
    }

    /**
     * Weighted-average cost update on purchase. Call BEFORE the stock
     * increment, with the pre-purchase stock. $unitCost includes tax
     * share (purchase total / quantity).
     */
    public function applyPurchaseCost(Product $product, float $qty, float $unitCost): float
    {
        $stockBefore = (float) $product->current_stock;
        $avgBefore = $this->averageCost($product);

        $newAvg = $stockBefore > 0 && ($stockBefore + $qty) > 0
            ? (($stockBefore * $avgBefore) + ($qty * $unitCost)) / ($stockBefore + $qty)
            : $unitCost;

        $newAvg = round($newAvg, 4);
        $product->forceFill(['average_cost' => $newAvg])->save();

        return $newAvg;
    }

    public function cogsAmount(Product $product, float $qty): float
    {
        return round($qty * $this->averageCost($product), 2);
    }

    /**
     * Post the COGS journal (Dr 5010 COGS / Cr 1200 Inventory) for a
     * stock-out event. No-op when amount is zero.
     */
    public function postCogs(
        Product $product,
        float $qty,
        string $date,
        string $description,
        ?string $referenceType,
        ?int $referenceId,
        ?int $userId
    ): ?JournalEntry {
        return $this->accounting->postByAccountCodes(
            $product->tenant_id,
            $product->station_id,
            $date,
            $description,
            '5010',
            '1200',
            $this->cogsAmount($product, $qty),
            $referenceType,
            $referenceId,
            $userId
        );
    }

    /**
     * Opening-balance backfill (idempotent): one opening movement per
     * product and per tank from current stock, so ledger balance =
     * current stock on day one. Also trues-up the Inventory account
     * (1200) to stock value at average cost against Owner Equity,
     * once per tenant, so the Balance Sheet inventory line equals
     * stock value going forward (COGS keeps it tracking after that).
     */
    public function backfillOpeningBalances(): void
    {
        // Seeded/legacy products may carry average_cost = 0; start
        // their weighted average from the purchase price.
        Product::where('average_cost', 0)
            ->update(['average_cost' => DB::raw('purchase_price')]);

        foreach (Tenant::query()->pluck('id') as $tenantId) {
            DB::transaction(function () use ($tenantId) {
                foreach (Product::where('tenant_id', $tenantId)->get() as $product) {
                    $hasMovement = StockMovement::where('product_id', $product->id)->exists();
                    if (! $hasMovement && (float) $product->current_stock != 0.0) {
                        $this->record(
                            $product,
                            null,
                            'opening',
                            max(0, (float) $product->current_stock),
                            max(0, -(float) $product->current_stock),
                            0,
                            0,
                            $this->averageCost($product),
                            null,
                            null,
                            null,
                            'Opening balance (Phase 3 ledger start)'
                        );
                    }
                }

                foreach (FuelTank::with('product')->where('tenant_id', $tenantId)->get() as $tank) {
                    if (! $tank->product) {
                        continue;
                    }
                    $hasTankMovement = StockMovement::where('tank_id', $tank->id)->exists();
                    if (! $hasTankMovement && (float) $tank->current_stock != 0.0) {
                        $this->record(
                            $tank->product,
                            $tank,
                            'opening',
                            0,
                            0,
                            max(0, (float) $tank->current_stock),
                            max(0, -(float) $tank->current_stock),
                            $this->averageCost($tank->product),
                            null,
                            null,
                            null,
                            "Tank opening balance ({$tank->name})"
                        );
                    }
                }

                $this->trueUpInventoryAccount((int) $tenantId);
            });
        }
    }

    private function trueUpInventoryAccount(int $tenantId): void
    {
        $alreadyDone = JournalEntry::where('tenant_id', $tenantId)
            ->where('reference_type', 'phase3_opening_inventory')
            ->exists();

        if ($alreadyDone) {
            return;
        }

        $stockValue = 0.0;
        foreach (Product::where('tenant_id', $tenantId)->get() as $product) {
            $stockValue += (float) $product->current_stock * $this->averageCost($product);
        }
        $stockValue = round($stockValue, 2);

        $inventoryBalance = $this->accounting->accountBalance($tenantId, '1200');
        $diff = round($stockValue - $inventoryBalance, 2);

        if (abs($diff) < 0.01) {
            return;
        }

        $this->accounting->ensureDefaultAccounts($tenantId);

        if ($diff > 0) {
            // Stock worth more than books: Dr Inventory / Cr Owner Equity
            $this->accounting->postByAccountCodes(
                $tenantId, null, now()->toDateString(),
                'Opening inventory adjustment (Phase 3)',
                '1200', '3000', $diff, 'phase3_opening_inventory', null, null
            );
        } else {
            // Books carry already-sold stock (no COGS before Phase 3):
            // Dr Owner Equity / Cr Inventory
            $this->accounting->postByAccountCodes(
                $tenantId, null, now()->toDateString(),
                'Opening inventory adjustment (Phase 3)',
                '3000', '1200', abs($diff), 'phase3_opening_inventory', null, null
            );
        }
    }
}
