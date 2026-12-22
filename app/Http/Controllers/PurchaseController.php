<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\Product;
use App\Models\Purchase;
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
    use ResolvesStationScope;

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly StockLedgerService $ledger,
        private readonly AuditService $audit,
    )
    {
    }

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $suppliers = Supplier::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        $products = Product::with('station')
            ->where('tenant_id', $tenantId)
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
            ->take(20)
            ->get();

        return view('purchases.index', [
            'suppliers' => $suppliers,
            'products' => $products,
            'accounts' => $accounts,
            'purchases' => $purchases,
            'stations' => $scope['stations'],
        ]);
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

        return back()->with('status', 'Supplier registered successfully.');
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

        return back()->with('status', 'Fuel purchase recorded, stock & accounting updated.');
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

        return back()->with('status', 'Supplier payment recorded.');
    }
}
