<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Services\AuditService;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ResolvesStationScope;

    public function __construct(
        private readonly StockLedgerService $ledger,
        private readonly AuditService $audit,
    ) {
    }

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);

        $products = Product::with(['station', 'priceHistories' => fn ($q) => $q->take(3)])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->whereIn('category', $request->user()->tenant->allowedProductCategories())
            ->latest()
            ->paginate(5, ['*'], 'products_page')->withQueryString();

        $priceHistories = ProductPriceHistory::with(['product', 'changedBy'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest()
            ->paginate(5, ['*'], 'price_page')->withQueryString();

        return view('products.index', [
            'products' => $products,
            'stations' => $scope['stations'],
            'priceHistories' => $priceHistories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:' . implode(',', $request->user()->tenant->allowedProductCategories())],
            'unit' => ['required', 'string', 'max:20'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'current_stock' => ['nullable', 'numeric', 'min:0'],
            'minimum_stock_alert' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        $product = Product::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'name' => $validated['name'],
            'category' => $validated['category'],
            'unit' => $validated['unit'],
            'purchase_price' => $validated['purchase_price'],
            'average_cost' => $validated['purchase_price'],
            'selling_price' => $validated['selling_price'],
            'current_stock' => $validated['current_stock'] ?? 0,
            'minimum_stock_alert' => $validated['minimum_stock_alert'] ?? 0,
        ]);

        // Phase 3: opening stock enters the ledger.
        if ((float) $product->current_stock > 0) {
            $this->ledger->recordInOut($product, null, 'opening', (float) $product->current_stock, true, (float) $product->purchase_price, Product::class, $product->id, $request->user()->id, 'Product opening stock');
        }

        return back()->with('status', 'Product added successfully.');
    }

    public function updatePrice(Request $request, Product $product): RedirectResponse
    {
        if ((int) $product->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $product->station_id);

        $validated = $request->validate([
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($product, $validated, $request) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);

            ProductPriceHistory::create([
                'tenant_id' => $locked->tenant_id,
                'station_id' => $locked->station_id,
                'product_id' => $locked->id,
                'old_purchase_price' => $locked->purchase_price,
                'new_purchase_price' => $validated['purchase_price'],
                'old_selling_price' => $locked->selling_price,
                'new_selling_price' => $validated['selling_price'],
                'changed_by' => $request->user()->id,
            ]);

            $old = ['purchase_price' => (float) $locked->purchase_price, 'selling_price' => (float) $locked->selling_price];

            $locked->update([
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
            ]);

            $this->audit->log($request, 'product.price_changed', $locked, $old,
                ['purchase_price' => (float) $validated['purchase_price'], 'selling_price' => (float) $validated['selling_price'], 'product' => $locked->name]);
        });

        return back()->with('status', "Updated price for {$product->name} and logged price history.");
    }

    /**
     * Phase 2 (2.2): edit product details. Stock is deliberately not
     * editable here — it moves through purchases, sales and dip
     * reconciliation so the books stay traceable. Price changes keep
     * logging price history, same as updatePrice().
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        if ((int) $product->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $product->station_id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:' . implode(',', $request->user()->tenant->allowedProductCategories())],
            'unit' => ['required', 'string', 'max:20'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'minimum_stock_alert' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($product, $validated, $request) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);

            $priceChanged = (float) $locked->purchase_price !== (float) $validated['purchase_price']
                || (float) $locked->selling_price !== (float) $validated['selling_price'];

            if ($priceChanged) {
                ProductPriceHistory::create([
                    'tenant_id' => $locked->tenant_id,
                    'station_id' => $locked->station_id,
                    'product_id' => $locked->id,
                    'old_purchase_price' => $locked->purchase_price,
                    'new_purchase_price' => $validated['purchase_price'],
                    'old_selling_price' => $locked->selling_price,
                    'new_selling_price' => $validated['selling_price'],
                    'changed_by' => $request->user()->id,
                ]);
            }

            $oldPrices = ['purchase_price' => (float) $locked->purchase_price, 'selling_price' => (float) $locked->selling_price];

            $locked->update([
                'name' => $validated['name'],
                'category' => $validated['category'],
                'unit' => $validated['unit'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'minimum_stock_alert' => $validated['minimum_stock_alert'] ?? $locked->minimum_stock_alert,
            ]);

            if ($priceChanged) {
                $this->audit->log($request, 'product.price_changed', $locked, $oldPrices,
                    ['purchase_price' => (float) $validated['purchase_price'], 'selling_price' => (float) $validated['selling_price'], 'product' => $locked->name]);
            }
        });

        return back()->with('status', "Product {$validated['name']} updated.");
    }

    /**
     * Phase 2 (2.2): deactivate / reactivate. A deactivated product is
     * hidden from sale, meter, CNG and purchase dropdowns; its history
     * and reports stay intact.
     */
    public function toggleStatus(Request $request, Product $product): RedirectResponse
    {
        if ((int) $product->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $product->station_id);

        $wasActive = (bool) $product->is_active;
        $product->update(['is_active' => ! $wasActive]);
        $this->audit->log($request, $product->is_active ? 'product.reactivated' : 'product.deactivated', $product,
            ['is_active' => $wasActive], ['is_active' => (bool) $product->is_active, 'product' => $product->name]);

        return back()->with('status', $product->is_active
            ? "Product {$product->name} reactivated — it is back in the sale dropdowns."
            : "Product {$product->name} deactivated — hidden from sale/meter dropdowns. History is safe.");
    }
}
