<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsOperations;
use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Customer;
use App\Models\FuelTank;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    use GuardsOperations;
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

        $products = Product::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('category', $request->user()->tenant->allowedProductCategories())
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->get();

        $customers = Customer::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('is_active', true)
            ->get();

        $sales = Sale::with(['product', 'station', 'creator', 'customer'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('sold_at')
            ->paginate(5);

        return view('sales.index', [
            'products' => $products,
            'customers' => $customers,
            'sales' => $sales,
            'stations' => $scope['stations'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer,credit'],
            'customer_name' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($validated['product_id']);

        $this->authorizeStationId($request, $product->station_id);

        // Phase 2: deactivated product cannot be sold (it is already
        // hidden from the sale dropdown; this guards direct posts).
        if (! $product->is_active) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Product Inactive',
                'message' => "{$product->name} is deactivated, so it cannot be sold. Reactivate the product first.",
                'details' => ['Product' => $product->name],
            ]);
        }

        $qty = (float) $validated['quantity'];
        $price = (float) $validated['unit_price'];
        $total = round($qty * $price, 2);

        if ($validated['payment_method'] === 'credit' && ! empty($validated['customer_id'])) {
            $customerCheck = Customer::where('tenant_id', $product->tenant_id)
                ->where('station_id', $product->station_id)
                ->findOrFail($validated['customer_id']);

            $newBalance = (float) $customerCheck->balance + $total;
            if ((float) $customerCheck->credit_limit > 0 && $newBalance > (float) $customerCheck->credit_limit) {
                $excess = $newBalance - (float) $customerCheck->credit_limit;

                return back()->withInput()->with('limit_modal', [
                    'title' => 'Credit Limit Exceeded',
                    'message' => "This credit sale cannot be completed because {$customerCheck->name} has reached their assigned credit limit.",
                    'details' => [
                        'Customer' => $customerCheck->name,
                        'Current Udhar' => 'Rs. ' . number_format((float) $customerCheck->balance, 2),
                        'Credit Limit' => 'Rs. ' . number_format((float) $customerCheck->credit_limit, 2),
                        'Requested Sale' => 'Rs. ' . number_format($total, 2),
                        'Exceeded By' => 'Rs. ' . number_format($excess, 2),
                    ],
                    'action_label' => 'Update Limit / Receive Payment',
                    'action_url' => route('customers.index'),
                ]);
            }
        }

        $saleId = null;

        $blockModal = DB::transaction(function () use ($validated, $request, $qty, $price, $total, &$saleId) {
            $product = Product::where('tenant_id', $request->user()->tenant_id)
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);

            // Phase 1: approved closing locks today and everything before it.
            if ($modal = $this->closingLockModal($product->tenant_id, $product->station_id, now(), 'sale')) {
                return $modal;
            }

            $tank = FuelTank::where('product_id', $product->id)->lockForUpdate()->first();

            // Phase 1: stock can never go negative (product or tank).
            if ($modal = $this->insufficientStockModal($product, $qty, $tank ? (float) $tank->current_stock : null, $tank?->name)) {
                return $modal;
            }

            $customer = null;
            if ($validated['payment_method'] === 'credit' && ! empty($validated['customer_id'])) {
                $customer = Customer::where('tenant_id', $product->tenant_id)
                    ->where('station_id', $product->station_id)
                    ->lockForUpdate()
                    ->findOrFail($validated['customer_id']);

                $customer->increment('balance', $total);
            }

            $sale = Sale::create([
                'tenant_id' => $product->tenant_id,
                'station_id' => $product->station_id,
                'invoice_no' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'sale_type' => 'manual',
                'product_id' => $product->id,
                'customer_id' => $customer?->id,
                'quantity' => $qty,
                'unit_price' => $price,
                'total_amount' => $total,
                'payment_method' => $validated['payment_method'],
                'customer_name' => $customer?->name ?? ($validated['customer_name'] ?? null),
                'status' => 'completed',
                'sold_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            $product->decrement('current_stock', $qty);

            if ($tank) {
                $tank->decrement('current_stock', $qty);
            }

            $debitCode = match ($validated['payment_method']) {
                'card', 'bank_transfer' => '1020',
                'credit' => '1100',
                default => '1010',
            };

            $this->accounting->postByAccountCodes(
                $product->tenant_id,
                $product->station_id,
                now()->toDateString(),
                "Sale {$sale->invoice_no} ({$product->name})",
                $debitCode,
                '4010',
                $total,
                Sale::class,
                $sale->id,
                $request->user()->id
            );

            // Phase 3: stock ledger + COGS journal (Dr COGS / Cr Inventory).
            $this->ledger->recordInOut($product, $tank, 'sale', $qty, false, null, Sale::class, $sale->id, $request->user()->id, "Sale {$sale->invoice_no}");
            $this->ledger->postCogs($product, $qty, now()->toDateString(), "COGS {$sale->invoice_no} ({$product->name})", Sale::class, $sale->id, $request->user()->id);
            $this->audit->log($request, 'sale.created', $sale, null, ['invoice_no' => $sale->invoice_no, 'product' => $product->name, 'quantity' => $qty, 'total_amount' => $total]);

            $saleId = $sale->id;

            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return back()
            ->with('status', 'Manual sale recorded, inventory & accounting updated.')
            ->with('receipt_id', $saleId);
    }

    public function receipt(Request $request, Sale $sale): View
    {
        if ((int) $sale->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        $this->authorizeStationId($request, $sale->station_id);

        $sale->load(['product', 'station', 'customer', 'creator']);

        $amountInWords = null;
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
            $amountInWords = ucfirst($formatter->format((float) $sale->total_amount)) . ' Rupees Only';
        }

        return view('sales.receipt', [
            'sale' => $sale,
            'amountInWords' => $amountInWords,
            'paper' => $request->query('paper') === 'thermal' ? 'thermal' : 'a4',
        ]);
    }

    public function reverse(Request $request, Sale $sale): RedirectResponse
    {
        if ((int) $sale->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $sale->station_id);

        $validated = $request->validate([
            'reversal_reason' => ['required', 'string', 'max:255'],
        ]);

        // Phase 1: a sale inside an approved closing cannot be reversed
        // (there is no unapprove path, so the closing stays final).
        if ($modal = $this->closingLockModal($sale->tenant_id, $sale->station_id, $sale->sold_at, 'sale reversal')) {
            return back()->with('limit_modal', $modal);
        }

        DB::transaction(function () use ($sale, $validated, $request) {
            $lockedSale = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($lockedSale->status === 'reversed') {
                abort(422, 'Sale is already reversed.');
            }

            $lockedSale->update([
                'status' => 'reversed',
                'reversed_by' => $request->user()->id,
                'reversal_reason' => $validated['reversal_reason'],
            ]);

            if ($lockedSale->customer_id) {
                $customer = Customer::lockForUpdate()->find($lockedSale->customer_id);
                if ($customer) {
                    $customer->decrement('balance', $lockedSale->total_amount);
                }
            }

            $product = Product::lockForUpdate()->find($lockedSale->product_id);
            if ($product) {
                $product->increment('current_stock', $lockedSale->quantity);
                $tank = FuelTank::where('product_id', $product->id)->lockForUpdate()->first();
                if ($tank) {
                    $tank->increment('current_stock', $lockedSale->quantity);
                }

                // Phase 3: reversal stock-in movement.
                $this->ledger->recordInOut($product, $tank, 'sale_reversal', (float) $lockedSale->quantity, true, null, Sale::class, $lockedSale->id, $request->user()->id, "Reversal {$lockedSale->invoice_no}");
            }

            // Phase 3: reverse revenue AND COGS entries for this sale.
            $this->accounting->reverseReferenceEntries(Sale::class, $lockedSale->id, $request->user()->id);

            $this->audit->log($request, 'sale.reversed', $lockedSale,
                ['status' => 'completed'],
                ['status' => 'reversed', 'reason' => $validated['reversal_reason'], 'total_amount' => (float) $lockedSale->total_amount]);
        });

        return back()->with('status', "Sale {$sale->invoice_no} reversed and stock/accounting restored.");
    }
}
