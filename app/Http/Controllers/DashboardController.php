<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FuelTank;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesStationScope;

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $tenant = $user->tenant;

        // Phase 4 (4.6): refresh bell notifications at most hourly
        // per tenant (daily command is the primary generator).
        if ($tenant && \Illuminate\Support\Facades\Cache::add('notif_check_' . $tenant->id, 1, now()->addHour())) {
            app(\App\Services\NotificationService::class)->checkTenant($tenant);
        }
        $scope = $this->resolveStationScope($request);
        $stations = $scope['stations'];
        $stationIds = $scope['stationIds'];
        $activeStation = $scope['activeStation'];
        $subscription = $tenant->latestSubscription;

        $isConsolidated = $tenant->isMultiPump() && (session('selected_station_id', 'all') === 'all' || ! $activeStation);

        $allCompletedSales = Sale::with('product')
            ->where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->where('status', 'completed')
            ->get();

        $totalSales = (float) $allCompletedSales->sum('total_amount');
        $todaySalesCollection = $allCompletedSales->filter(fn ($s) => $s->sold_at && $s->sold_at->isToday());
        $todaySales = (float) $todaySalesCollection->sum('total_amount');

        $cngSales = (float) $allCompletedSales
            ->filter(fn ($s) => $s->product && $s->product->category === 'cng')
            ->sum('total_amount');

        $lubricantSalesCollection = $allCompletedSales
            ->filter(fn ($s) => $s->product && in_array($s->product->category, ['lubricant', 'engine_oil'], true));
        $lubricantSales = (float) $lubricantSalesCollection->sum('total_amount');

        // Real COGS & Gross Profit calculation across all completed sales
        $totalCogs = (float) $allCompletedSales->sum(function ($sale) {
            $purchasePrice = $sale->product ? (float) $sale->product->purchase_price : 0.0;

            return (float) $sale->quantity * $purchasePrice;
        });

        $grossProfit = $totalSales - $totalCogs;

        $totalPurchases = (float) Purchase::where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->where('status', 'completed')
            ->sum('total_amount');

        $accounts = FinancialAccount::where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->get();

        $cashInHand = (float) $accounts->where('type', 'cash')->sum('balance');
        $bankBalance = (float) $accounts->where('type', 'bank')->sum('balance');
        $cashBankBalance = (float) $accounts->sum('balance');

        $totalExpenses = (float) Expense::where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->sum('amount');

        $todayExpenses = (float) Expense::where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->whereDate('expense_date', today())
            ->sum('amount');

        $customerReceivables = (float) Customer::where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->sum('balance');

        $supplierPayables = (float) Supplier::where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->sum('balance');

        $todayTransactionsCount = $todaySalesCollection->count();
        $todayLubricantSales = (float) $todaySalesCollection
            ->filter(fn ($s) => $s->product && in_array($s->product->category, ['lubricant', 'engine_oil'], true))
            ->sum('total_amount');
        $todayFuelSales = $todaySales - $todayLubricantSales;
        $baqayaCustomersCount = Customer::where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)->where('balance', '>', 0)->count();

        // Dashboard Design 1 date-range boxes + Sale vs Purchase chart (mobile).
        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        if (! strtotime($fromDate)) { $fromDate = now()->startOfMonth()->toDateString(); }
        if (! strtotime($toDate)) { $toDate = now()->toDateString(); }
        if ($fromDate > $toDate) { [$fromDate, $toDate] = [$toDate, $fromDate]; }
        $rangeSales = (float) Sale::where('tenant_id', $tenant->id)->whereIn('station_id', $stationIds)
            ->where('status', 'completed')->whereDate('sold_at', '>=', $fromDate)->whereDate('sold_at', '<=', $toDate)->sum('total_amount');
        $rangePurchases = (float) Purchase::where('tenant_id', $tenant->id)->whereIn('station_id', $stationIds)
            ->where('status', 'completed')->whereDate('purchased_at', '>=', $fromDate)->whereDate('purchased_at', '<=', $toDate)->sum('total_amount');
        $rangeExpenses = (float) Expense::where('tenant_id', $tenant->id)->whereIn('station_id', $stationIds)
            ->whereDate('expense_date', '>=', $fromDate)->whereDate('expense_date', '<=', $toDate)->sum('amount');
        $rangeNetProfit = $rangeSales - $rangePurchases - $rangeExpenses;
        $chartLabels = []; $chartSales = []; $chartPurchases = [];
        $cursor = \Carbon\Carbon::parse($fromDate); $end = \Carbon\Carbon::parse($toDate);
        $stepDays = max(1, (int) ceil(($cursor->diffInDays($end) + 1) / 14));
        while ($cursor->lte($end)) {
            $bucketEnd = $cursor->copy()->addDays($stepDays - 1); if ($bucketEnd->gt($end)) { $bucketEnd = $end->copy(); }
            $chartLabels[] = $cursor->format('d M');
            $chartSales[] = (float) Sale::where('tenant_id', $tenant->id)->whereIn('station_id', $stationIds)
                ->where('status', 'completed')->whereDate('sold_at', '>=', $cursor->toDateString())->whereDate('sold_at', '<=', $bucketEnd->toDateString())->sum('total_amount');
            $chartPurchases[] = (float) Purchase::where('tenant_id', $tenant->id)->whereIn('station_id', $stationIds)
                ->where('status', 'completed')->whereDate('purchased_at', '>=', $cursor->toDateString())->whereDate('purchased_at', '<=', $bucketEnd->toDateString())->sum('total_amount');
            $cursor = $bucketEnd->addDay();
        }

        $netProfit = $grossProfit - $totalExpenses;

        // Category-wise breakdown (Petrol, Diesel, CNG, Lubricants & Engine Oil)
        // Only selected types appear — unselected (e.g. CNG) is absent.
        $categories = [];
        if ($tenant->hasFuelType('petrol')) {
            $categories['Petrol'] = ['petrol'];
        }
        if ($tenant->hasFuelType('diesel')) {
            $categories['Diesel'] = ['diesel'];
        }
        if ($tenant->hasFuelType('hobc')) {
            $categories['HOBC'] = ['hobc'];
        }
        if ($tenant->hasFuelType('cng')) {
            $categories['CNG'] = ['cng'];
        }
        if ($tenant->hasFuelType('lubricants')) {
            $categories['Lubricants & Engine Oil'] = ['lubricant', 'engine_oil'];
        }

        $categoryBreakdown = [];
        foreach ($categories as $label => $cats) {
            $catSales = $allCompletedSales->filter(fn ($s) => $s->product && in_array($s->product->category, $cats, true));
            $catToday = $todaySalesCollection->filter(fn ($s) => $s->product && in_array($s->product->category, $cats, true));
            $revenue = (float) $catSales->sum('total_amount');
            $cost = (float) $catSales->sum(fn ($s) => (float) $s->quantity * (float) ($s->product->purchase_price ?? 0));

            $categoryBreakdown[] = [
                'label' => $label,
                'qty' => (float) $catSales->sum('quantity'),
                'today_sales' => (float) $catToday->sum('total_amount'),
                'total_sales' => $revenue,
                'profit' => $revenue - $cost,
            ];
        }

        $tanks = FuelTank::with(['product', 'station'])
            ->where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->whereHas('product', fn ($q) => $q->whereIn('category', $tenant->allowedProductCategories()))
            ->get();

        $recentSales = Sale::with(['product', 'station'])
            ->where('tenant_id', $tenant->id)
            ->whereIn('station_id', $stationIds)
            ->where('status', 'completed')
            ->latest('sold_at')
            ->take(5)
            ->get();

        return view('dashboard.owner', [
            'user' => $user,
            'tenant' => $tenant,
            'stations' => $stations,
            'activeStation' => $activeStation,
            'isConsolidated' => $isConsolidated,
            'subscription' => $subscription,
            'todaySales' => $todaySales,
            'totalSales' => $totalSales,
            'cngSales' => $cngSales,
            'lubricantSales' => $lubricantSales,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            'totalPurchases' => $totalPurchases,
            'cashInHand' => $cashInHand,
            'bankBalance' => $bankBalance,
            'cashBankBalance' => $cashBankBalance,
            'totalExpenses' => $totalExpenses,
            'todayExpenses' => $todayExpenses,
            'customerReceivables' => $customerReceivables,
            'supplierPayables' => $supplierPayables,
            'todayTransactionsCount' => $todayTransactionsCount,
            'todayFuelSales' => $todayFuelSales,
            'todayLubricantSales' => $todayLubricantSales,
            'baqayaCustomersCount' => $baqayaCustomersCount,
            'fromDate' => $fromDate, 'toDate' => $toDate,
            'rangeSales' => $rangeSales, 'rangePurchases' => $rangePurchases,
            'rangeExpenses' => $rangeExpenses, 'rangeNetProfit' => $rangeNetProfit,
            'chartLabels' => $chartLabels, 'chartSales' => $chartSales, 'chartPurchases' => $chartPurchases,
            'categoryBreakdown' => $categoryBreakdown,
            'tanks' => $tanks,
            'recentSales' => $recentSales,
        ]);
    }
}
