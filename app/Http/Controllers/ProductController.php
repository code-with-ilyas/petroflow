<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ResolvesStationScope;

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);

        $products = Product::with(['station', 'priceHistories' => fn ($q) => $q->take(3)])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest()
            ->get();

        $priceHistories = ProductPriceHistory::with(['product', 'changedBy'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest()
            ->take(15)
            ->get();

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
            'category' => ['required', 'in:petrol,diesel,cng,lubricant,engine_oil,other'],
            'unit' => ['required', 'string', 'max:20'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'current_stock' => ['nullable', 'numeric', 'min:0'],
            'minimum_stock_alert' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        Product::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'name' => $validated['name'],
            'category' => $validated['category'],
            'unit' => $validated['unit'],
            'purchase_price' => $validated['purchase_price'],
            'selling_price' => $validated['selling_price'],
            'current_stock' => $validated['current_stock'] ?? 0,
            'minimum_stock_alert' => $validated['minimum_stock_alert'] ?? 0,
        ]);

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

            $locked->update([
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
            ]);
        });

        return back()->with('status', "Updated price for {$product->name} and logged price history.");
    }
}
