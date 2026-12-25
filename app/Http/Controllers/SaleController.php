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
            ->paginate(100);

        $lastSale = Sale::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('id')->first();

        return view('sales.index', [
            'lastSale' => $lastSale,
            'products' => $products,
            'customers' => $customers,
            'sales' => $sales,
            'stations' => $scope['stations'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'numeric', 'gt:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'received_amount' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'integer'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer,credit'],
            'customer_name' => ['nullable', 'string', 'max:255'],
        ]);

        $rawItems = $validated['items'] ?? [[
            'product_id' => $validated['product_id'] ?? null,
            'quantity' => $validated['quantity'] ?? null,
            'unit_price' => $validated['unit_price'] ?? null,
        ]];
        if (empty($rawItems[0]['product_id']) || empty($rawItems[0]['quantity'])) {
            return back()->withInput()->withErrors(['items' => 'Cart mein kam az kam ek item add karen.']);
        }

        // Merge duplicate cart lines for the same product.
        $merged = [];
        foreach ($rawItems as $item) {
            $id = (int) $item['product_id'];
            if (! isset($merged[$id])) $merged[$id] = $item;
            else $merged[$id]['quantity'] = (float) $merged[$id]['quantity'] + (float) $item['quantity'];
        }
        $rawItems = array_values($merged);

        $products = Product::where('tenant_id', $request->user()->tenant_id)
            ->whereIn('id', collect($rawItems)->pluck('product_id'))->get()->keyBy('id');
        if ($products->count() !== count($rawItems)) abort(404);
        foreach ($products as $product) $this->authorizeStationId($request, $product->station_id);

        $stationIds = $products->pluck('station_id')->unique();
        if ($stationIds->count() > 1) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'One Station Per Invoice',
                'message' => 'Ek invoice par sirf ek station ke items aa sakte hain. Station select karke dobara try karen.',
                'details' => [],
            ]);
        }
        $stationId = (int) $stationIds->first();
        foreach ($products as $product) {
            if (! $product->is_active) {
                return back()->withInput()->with('limit_modal', [
                    'title' => 'Product Inactive',
                    'message' => "{$product->name} is deactivated, so it cannot be sold. Reactivate the product first.",
                    'details' => ['Product' => $product->name],
                ]);
            }
            if (! in_array($product->category, $request->user()->tenant->allowedProductCategories(), true)) {
                return back()->withInput()->with('limit_modal', [
                    'title' => 'Type Not Selected',
                    'message' => "{$product->name} selected types mein nahi hai, is liye POS par sale nahi ho sakti.",
                    'details' => ['Product' => $product->name],
                ]);
            }
        }

        $lines = [];
        $subtotal = 0.0;
        foreach ($rawItems as $item) {
            $product = $products[(int) $item['product_id']];
            $qty = (float) $item['quantity'];
            $price = isset($item['unit_price']) && $item['unit_price'] !== null ? (float) $item['unit_price'] : (float) $product->selling_price;
            $lineTotal = round($qty * $price, 2);
            $subtotal += $lineTotal;
            $lines[] = compact('product', 'qty', 'price', 'lineTotal');
        }
        $subtotal = round($subtotal, 2);
        $discount = round((float) ($validated['discount'] ?? 0), 2);
        if ($discount > $subtotal) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Discount Too High',
                'message' => 'Discount invoice total se zyada nahi ho sakta.',
                'details' => ['Subtotal' => 'Rs. ' . number_format($subtotal, 2), 'Discount' => 'Rs. ' . number_format($discount, 2)],
            ]);
        }
        $total = round($subtotal - $discount, 2);
        $received = isset($validated['received_amount']) && $validated['received_amount'] !== null
            ? round((float) $validated['received_amount'], 2)
            : ($validated['payment_method'] === 'credit' ? 0.0 : $total);

        if ($validated['payment_method'] === 'credit' && empty($validated['customer_id']) && isset($validated['items'])) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Customer Required for Udhar',
                'message' => 'Credit (udhar) sale ke liye customer select karen, ya Cash/Card/Bank payment choose karen.',
                'details' => ['Invoice Total' => 'Rs. ' . number_format($total, 2)],
            ]);
        }
        if ($validated['payment_method'] !== 'credit' && $received < $total) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Received Amount Kam Hai',
                'message' => 'Received amount invoice total se kam hai. Poori raqam likhen, ya udhar ke liye Credit select karen.',
                'details' => ['Invoice Total' => 'Rs. ' . number_format($total, 2), 'Received' => 'Rs. ' . number_format($received, 2), 'Due' => 'Rs. ' . number_format($total - $received, 2)],
            ]);
        }

        // Allocate discount proportionally; last line absorbs rounding.
        $allocated = 0.0;
        foreach ($lines as $i => &$line) {
            if ($i === count($lines) - 1) $lineDiscount = round($discount - $allocated, 2);
            else {
                $lineDiscount = $subtotal > 0 ? round($discount * $line['lineTotal'] / $subtotal, 2) : 0.0;
                $allocated += $lineDiscount;
            }
            $line['discount'] = $lineDiscount;
            $line['netTotal'] = round($line['lineTotal'] - $lineDiscount, 2);
        }
        unset($line);

        $saleId = null;
        $invoiceNo = 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

        $blockModal = DB::transaction(function () use ($validated, $request, $lines, $total, $received, $stationId, $invoiceNo, &$saleId) {
            if ($modal = $this->closingLockModal($request->user()->tenant_id, $stationId, now(), 'sale')) return $modal;

            $customer = null;
            if (! empty($validated['customer_id'])) {
                $customer = Customer::where('tenant_id', $request->user()->tenant_id)
                    ->where('station_id', $stationId)->lockForUpdate()->findOrFail($validated['customer_id']);
            }
            if ($validated['payment_method'] === 'credit' && $customer) {
                $newBalance = (float) $customer->balance + $total;
                if ((float) $customer->credit_limit > 0 && $newBalance > (float) $customer->credit_limit) {
                    return [
                        'title' => 'Credit Limit Exceeded',
                        'message' => "This credit sale cannot be completed because {$customer->name} has reached their assigned credit limit.",
                        'details' => [
                            'Customer' => $customer->name,
                            'Current Udhar' => 'Rs. ' . number_format((float) $customer->balance, 2),
                            'Credit Limit' => 'Rs. ' . number_format((float) $customer->credit_limit, 2),
                            'Requested Sale' => 'Rs. ' . number_format($total, 2),
                            'Exceeded By' => 'Rs. ' . number_format($newBalance - (float) $customer->credit_limit, 2),
                        ],
                        'action_label' => 'Update Limit / Receive Payment',
                        'action_url' => route('customers.index'),
                    ];
                }
            }

            // Check every line's stock BEFORE any mutation, so a blocked
            // item can never leave a half-saved invoice behind.
            $lockedLines = [];
            foreach ($lines as $line) {
                $product = Product::where('tenant_id', $request->user()->tenant_id)->lockForUpdate()->findOrFail($line['product']->id);
                $tank = FuelTank::where('product_id', $product->id)->lockForUpdate()->first();
                if ($modal = $this->insufficientStockModal($product, $line['qty'], $tank ? (float) $tank->current_stock : null, $tank?->name)) return $modal;
                $lockedLines[] = [$line, $product, $tank];
            }
            if ($validated['payment_method'] === 'credit' && $customer) $customer->increment('balance', $total);

            foreach ($lockedLines as [$line, $product, $tank]) {

                $sale = Sale::create([
                    'tenant_id' => $product->tenant_id,
                    'station_id' => $product->station_id,
                    'invoice_no' => $invoiceNo,
                    'sale_type' => 'manual',
                    'product_id' => $product->id,
                    'customer_id' => $customer?->id,
                    'quantity' => $line['qty'],
                    'unit_price' => $line['price'],
                    'total_amount' => $line['netTotal'],
                    'discount_amount' => $line['discount'],
                    'received_amount' => $received,
                    'payment_method' => $validated['payment_method'],
                    'customer_name' => $customer?->name ?? ($validated['customer_name'] ?? null),
                    'status' => 'completed',
                    'sold_at' => now(),
                    'created_by' => $request->user()->id,
                ]);
                $saleId ??= $sale->id;
                $product->decrement('current_stock', $line['qty']);
                if ($tank) $tank->decrement('current_stock', $line['qty']);

                $debitCode = match ($validated['payment_method']) {
                    'card', 'bank_transfer' => '1020',
                    'credit' => '1100',
                    default => '1010',
                };
                if ($line['netTotal'] > 0) {
                    $this->accounting->postByAccountCodes($product->tenant_id, $product->station_id, now()->toDateString(),
                        "Sale {$invoiceNo} ({$product->name})", $debitCode, '4010', $line['netTotal'], Sale::class, $sale->id, $request->user()->id);
                }
                $this->ledger->recordInOut($product, $tank, 'sale', $line['qty'], false, null, Sale::class, $sale->id, $request->user()->id, "Sale {$invoiceNo}");
                $this->ledger->postCogs($product, $line['qty'], now()->toDateString(), "COGS {$invoiceNo} ({$product->name})", Sale::class, $sale->id, $request->user()->id);
                $this->audit->log($request, 'sale.created', $sale, null, ['invoice_no' => $invoiceNo, 'product' => $product->name, 'quantity' => $line['qty'], 'total_amount' => $line['netTotal']]);
            }
            return null;
        });

        if ($blockModal) return back()->withInput()->with('limit_modal', $blockModal);

        return back()->with('status', 'Sale recorded, inventory & accounting updated.')->with('receipt_id', $saleId);
    }

    public function receipt(Request $request, Sale $sale): View
    {
        if ((int) $sale->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        $this->authorizeStationId($request, $sale->station_id);

        $sale->load(['product', 'station', 'customer', 'creator']);
        $invoiceItems = Sale::with('product')->where('tenant_id', $sale->tenant_id)
            ->where('station_id', $sale->station_id)->where('invoice_no', $sale->invoice_no)->orderBy('id')->get();
        if ($invoiceItems->isEmpty()) $invoiceItems = collect([$sale]);

        $amountInWords = null;
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
            $amountInWords = ucfirst($formatter->format((float) $invoiceItems->sum('total_amount'))) . ' Rupees Only';
        }

        return view($request->query('paper') === 'thermal' ? 'sales.receipt-thermal' : 'sales.receipt', [
            'sale' => $sale,
            'invoiceItems' => $invoiceItems,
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
