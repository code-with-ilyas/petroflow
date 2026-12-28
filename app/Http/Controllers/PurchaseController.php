<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsOperations;
use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    use GuardsOperations, ResolvesStationScope;

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly StockLedgerService $ledger,
        private readonly AuditService $audit,
    )
    {
    }

    public function index(Request $request, string $simpleMode = 'index'): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $suppliers = Supplier::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        $products = Product::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('category', $request->user()->tenant->allowedProductCategories())
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->get();

        $accounts = FinancialAccount::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        $purchases = Purchase::with(['supplier', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('purchased_at')
            ->paginate(100, ['*'], 'purchases_page')->withQueryString();

        $returns = PurchaseReturn::with(['supplier', 'product', 'purchase', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('returned_at')
            ->paginate(100, ['*'], 'returns_page')->withQueryString();

        $returnedQty = PurchaseReturn::where('tenant_id', $tenantId)
            ->selectRaw('purchase_id, SUM(quantity) as qty')
            ->groupBy('purchase_id')
            ->pluck('qty', 'purchase_id');

        return view('purchases.index', [
            'returns' => $returns,
            'returnedQty' => $returnedQty,
            'suppliers' => $suppliers,
            'products' => $products,
            'accounts' => $accounts,
            'purchases' => $purchases,
            'allPurchases' => Purchase::with(['supplier', 'product'])
                ->where('tenant_id', $tenantId)
                ->whereIn('station_id', $scope['stationIds'])
                ->latest('purchased_at')->get(),
            'stations' => $scope['stations'],
            'simpleMode' => $simpleMode,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->index($request, 'create');
    }

    public function createSupplier(Request $request): View
    {
        return $this->index($request, 'supplier');
    }

    public function createSupplierPayment(Request $request): View
    {
        return $this->index($request, 'pay');
    }

    public function createPurchaseReturn(Request $request): View
    {
        return $this->index($request, 'return');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        Supplier::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'name' => $validated['name'],
            'company' => $validated['company'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        return redirect()->route('purchases.index')->with('status', 'Supplier registered successfully.');
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'rate' => ['required', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $tenantId = $request->user()->tenant_id;

            $supplier = Supplier::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['supplier_id']);
            $product = Product::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['product_id']);

            $this->authorizeStationId($request, $product->station_id);

            $qty = (float) $validated['quantity'];
            $rate = (float) $validated['rate'];
            $tax = (float) ($validated['tax_amount'] ?? 0);
            $total = round(($qty * $rate) + $tax, 2);
            $paid = (float) ($validated['paid_amount'] ?? 0);

            $purchase = Purchase::create([
                'tenant_id' => $tenantId,
                'station_id' => $product->station_id,
                'supplier_id' => $supplier->id,
                'product_id' => $product->id,
                'invoice_no' => 'PUR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'quantity' => $qty,
                'rate' => $rate,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'status' => 'completed',
                'purchased_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            // Phase 3: weighted-average cost (unit cost incl. tax share)
            // updates before the stock increment.
            $unitCost = $qty > 0 ? round($total / $qty, 4) : $rate;
            $this->ledger->applyPurchaseCost($product, $qty, $unitCost);

            $product->increment('current_stock', $qty);

            $tank = FuelTank::where('product_id', $product->id)->lockForUpdate()->first();
            if ($tank) {
                $tank->increment('current_stock', $qty);
            }

            $this->ledger->recordInOut($product, $tank, 'purchase', $qty, true, $unitCost, Purchase::class, $purchase->id, $request->user()->id, "Purchase {$purchase->invoice_no}");

            $balanceDue = $total - $paid;
            if ($balanceDue > 0) {
                $supplier->increment('balance', $balanceDue);
            }

            // Double-entry: Dr Inventory (1200); Cr Accounts Payable
            // (2010) for the due part and Cr Cash (1010) for the part
            // paid at purchase time (Phase 3 split — previously the
            // full total sat in AP even when partly paid).
            $this->accounting->ensureDefaultAccounts($tenantId);
            $inventoryAcc = \App\Models\ChartOfAccount::where('tenant_id', $tenantId)->where('code', '1200')->first();
            $payableAcc = \App\Models\ChartOfAccount::where('tenant_id', $tenantId)->where('code', '2010')->first();
            $cashAcc = \App\Models\ChartOfAccount::where('tenant_id', $tenantId)->where('code', '1010')->first();

            if ($inventoryAcc && $payableAcc && $cashAcc && $total > 0) {
                $lines = [
                    ['account_id' => $inventoryAcc->id, 'debit' => $total, 'credit' => 0],
                ];
                if ($balanceDue > 0) {
                    $lines[] = ['account_id' => $payableAcc->id, 'debit' => 0, 'credit' => round($balanceDue, 2)];
                } elseif ($balanceDue < 0) {
                    // Paid more than the bill: excess is a supplier advance.
                    $lines[] = ['account_id' => $payableAcc->id, 'debit' => round(abs($balanceDue), 2), 'credit' => 0];
                }
                if ($paid > 0) {
                    $lines[] = ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => round($paid, 2)];
                }

                $this->accounting->postEntry(
                    $tenantId,
                    $product->station_id,
                    now()->toDateString(),
                    "Purchase {$purchase->invoice_no} ({$product->name})",
                    $lines,
                    Purchase::class,
                    $purchase->id,
                    $request->user()->id
                );
            }

            $this->audit->log($request, 'purchase.created', $purchase, null, ['invoice_no' => $purchase->invoice_no, 'product' => $product->name, 'quantity' => $qty, 'total_amount' => $total]);
        });

        return redirect()->route('purchases.index')->with('status', 'Fuel purchase recorded, stock & accounting updated.');
    }

    public function paySupplier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'account_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference_no' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $tenantId = $request->user()->tenant_id;

            $supplier = Supplier::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['supplier_id']);
            $account = FinancialAccount::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['account_id']);

            $this->authorizeStationId($request, $supplier->station_id);

            $amount = (float) $validated['amount'];

            $payment = SupplierPayment::create([
                'tenant_id' => $tenantId,
                'station_id' => $supplier->station_id,
                'supplier_id' => $supplier->id,
                'amount' => $amount,
                'payment_method' => $account->type,
                'reference_no' => $validated['reference_no'] ?? null,
                'paid_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            $supplier->decrement('balance', $amount);
            $account->decrement('balance', $amount);

            $creditCode = $account->type === 'bank' ? '1020' : '1010';
            $this->accounting->postByAccountCodes(
                $tenantId,
                $supplier->station_id,
                now()->toDateString(),
                "Supplier payment to {$supplier->name}",
                '2010',
                $creditCode,
                $amount,
                SupplierPayment::class,
                $payment->id,
                $request->user()->id
            );

            $this->audit->log($request, 'supplier.payment', $payment, null, ['supplier' => $supplier->name, 'amount' => $amount]);
        });

        return redirect()->route('purchases.index')->with('status', 'Supplier payment recorded.');
    }

    /**
     * Phase 4 (4.1): purchase return (full/partial) against a purchase.
     * Stock out through the ledger, supplier balance + AP journal
     * reversed at purchase cost, weighted-average cost recalculated.
     */
    public function storeReturn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'purchase_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $blockModal = DB::transaction(function () use ($validated, $request) {
            $tenantId = $request->user()->tenant_id;
            $qty = (float) $validated['quantity'];

            $purchase = Purchase::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['purchase_id']);
            $this->authorizeStationId($request, $purchase->station_id);

            if ($modal = $this->closingLockModal($tenantId, $purchase->station_id, now(), 'purchase return')) {
                return $modal;
            }

            $alreadyReturned = (float) PurchaseReturn::where('purchase_id', $purchase->id)->sum('quantity');
            $returnable = round((float) $purchase->quantity - $alreadyReturned, 2);
            if ($qty > $returnable + 0.0005) {
                return [
                    'title' => 'Return Exceeds Purchase',
                    'message' => "This return cannot be recorded because it is more than the quantity left from purchase {$purchase->invoice_no}.",
                    'details' => [
                        'Purchase' => $purchase->invoice_no,
                        'Purchased Quantity' => number_format((float) $purchase->quantity, 2),
                        'Already Returned' => number_format($alreadyReturned, 2),
                        'Returnable Quantity' => number_format(max($returnable, 0), 2),
                        'Requested Return' => number_format($qty, 2),
                    ],
                ];
            }

            $product = Product::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($purchase->product_id);
            $supplier = Supplier::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($purchase->supplier_id);
            $tank = FuelTank::where('product_id', $product->id)->lockForUpdate()->first();

            if ($modal = $this->insufficientStockModal($product, $qty, $tank ? (float) $tank->current_stock : null, $tank?->name)) {
                return $modal;
            }

            // Unit cost incl. tax share, same basis as the purchase.
            $unitCost = (float) $purchase->quantity > 0
                ? round((float) $purchase->total_amount / (float) $purchase->quantity, 4)
                : (float) $purchase->rate;
            $amount = round($qty * $unitCost, 2);

            // Weighted-average cost: remove the returned qty at its
            // purchase cost from the average pool.
            $stockBefore = (float) $product->current_stock;
            $avgBefore = $this->ledger->averageCost($product);
            if ($stockBefore > $qty) {
                $newAvg = round((($stockBefore * $avgBefore) - ($qty * $unitCost)) / ($stockBefore - $qty), 4);
                $product->forceFill(['average_cost' => max($newAvg, 0)])->save();
            }

            $product->decrement('current_stock', $qty);
            if ($tank) {
                $tank->decrement('current_stock', $qty);
            }

            $return = PurchaseReturn::create([
                'tenant_id' => $tenantId,
                'station_id' => $purchase->station_id,
                'purchase_id' => $purchase->id,
                'supplier_id' => $supplier->id,
                'product_id' => $product->id,
                'return_no' => 'PRET-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'quantity' => $qty,
                'rate' => $unitCost,
                'total_amount' => $amount,
                'reason' => $validated['reason'] ?? null,
                'returned_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            $this->ledger->recordInOut($product, $tank, 'purchase_return', $qty, false, $unitCost,
                PurchaseReturn::class, $return->id, $request->user()->id,
                "Purchase return {$return->return_no} against {$purchase->invoice_no}");

            // Supplier owes less (may go negative = advance receivable
            // when the purchase was already paid — matches AP journal).
            $supplier->decrement('balance', $amount);

            // Dr Accounts Payable (2010) / Cr Inventory (1200)
            $this->accounting->postByAccountCodes(
                $tenantId,
                $purchase->station_id,
                now()->toDateString(),
                "Purchase return {$return->return_no} ({$product->name})",
                '2010',
                '1200',
                $amount,
                PurchaseReturn::class,
                $return->id,
                $request->user()->id
            );

            $this->audit->log($request, 'purchase.returned', $return, null,
                ['return_no' => $return->return_no, 'purchase' => $purchase->invoice_no, 'quantity' => $qty, 'total_amount' => $amount]);

            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return redirect()->route('purchases.index')->with('status', 'Purchase return recorded, stock & supplier balance updated.');
    }

    public function printReturn(Request $request, PurchaseReturn $return): View
    {
        abort_unless($return->tenant_id === $request->user()->tenant_id, 403);
        $this->authorizeStationId($request, $return->station_id);

        return view('purchases.return-print', [
            'return' => $return->load(['supplier', 'product', 'purchase', 'station', 'creator']),
        ]);
    }
}
