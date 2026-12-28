<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\CashBookEntry;
use App\Models\DailyClosing;
use App\Models\DailySalePayment;
use App\Models\MeterReading;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\SupplierPayment;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShiftClosingController extends Controller
{
    use ResolvesStationScope;

    public function __construct(private readonly AuditService $audit)
    {
    }

    public function index(Request $request, string $simpleMode = 'index', $editRecord = null): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $shifts = Shift::with(['station', 'user'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('opened_at')
            ->paginate(100, ['*'], 'shifts_page')->withQueryString();

        $closings = DailyClosing::with(['station', 'approver'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('closing_date')
            ->paginate(100, ['*'], 'closings_page')->withQueryString();

        return view('closings.index', [
            'shifts' => $shifts,
            'closings' => $closings,
            'stations' => $scope['stations'],
            'dailyEntries' => $this->dailyEntries($tenantId, $scope['stationIds'], $scope['stations']),
            'simpleMode' => $simpleMode,
            'editRecord' => $editRecord,
        ]);
    }


    /**
     * Daily Entry (nozzle + cash sale + cash book) ka din ka total khud show karo.
     * Pehle ye entries tabhi nazar ati thin jab manual Generate Daily Closing
     * chalaya jaye — is liye page khali lagta tha. Ab entry save hotay hi
     * yahan row ban jati hai, closing submit karna alag step hai.
     */
    private function dailyEntries($tenantId, $stationIds, $stations)
    {
        $stationNames = $stations->pluck('name', 'id');
        $rows = collect();
        $key = fn ($stationId, $date) => $stationId.'|'.substr((string) $date, 0, 10);
        $blank = fn ($stationId, $date) => [
            'station_id' => (int) $stationId, 'station_name' => $stationNames[$stationId] ?? '',
            'date' => substr((string) $date, 0, 10), 'fuel_total' => 0.0, 'lub_total' => 0.0,
            'total' => 0.0, 'cash' => 0.0, 'pso_card' => 0.0, 'bank' => 0.0, 'udhar' => 0.0,
            'cashbook_debit' => 0.0, 'cashbook_credit' => 0.0, 'expenses' => 0.0, 'payment_saved' => false,
        ];

        foreach (MeterReading::where('tenant_id', $tenantId)->whereIn('station_id', $stationIds)
            ->selectRaw('station_id, reading_date, SUM(total_amount) as total')
            ->groupBy('station_id', 'reading_date')->get() as $r) {
            $k = $key($r->station_id, $r->reading_date);
            $row = $rows->get($k, $blank($r->station_id, $r->reading_date));
            $row['fuel_total'] = (float) $r->total;
            $rows->put($k, $row);
        }
        foreach (DailySalePayment::where('tenant_id', $tenantId)->whereIn('station_id', $stationIds)
            ->selectRaw('station_id, sale_date, SUM(fuel_total) as fuel, SUM(lub_total) as lub, SUM(total_amount) as total, SUM(cash_amount) as cash, SUM(pso_card_amount) as pso, SUM(bank_amount) as bank, SUM(udhar_amount) as udhar')
            ->groupBy('station_id', 'sale_date')->get() as $r) {
            $k = $key($r->station_id, $r->sale_date);
            $row = $rows->get($k, $blank($r->station_id, $r->sale_date));
            // Payment total hi asal total hai (fuel+lub) — meter total dobara add nahi.
            $row['fuel_total'] = (float) $r->fuel; $row['lub_total'] = (float) $r->lub;
            $row['total'] = (float) $r->total; $row['cash'] = (float) $r->cash;
            $row['pso_card'] = (float) $r->pso; $row['bank'] = (float) $r->bank;
            $row['udhar'] = (float) $r->udhar; $row['payment_saved'] = true;
            $rows->put($k, $row);
        }
        foreach (CashBookEntry::where('tenant_id', $tenantId)->whereIn('station_id', $stationIds)
            ->selectRaw('station_id, entry_date, SUM(debit) as debit, SUM(credit) as credit')
            ->groupBy('station_id', 'entry_date')->get() as $r) {
            $k = $key($r->station_id, $r->entry_date);
            $row = $rows->get($k, $blank($r->station_id, $r->entry_date));
            $row['cashbook_debit'] = (float) $r->debit; $row['cashbook_credit'] = (float) $r->credit;
            $rows->put($k, $row);
        }
        foreach (Expense::where('tenant_id', $tenantId)->whereIn('station_id', $stationIds)
            ->selectRaw('station_id, expense_date, SUM(amount) as total')
            ->groupBy('station_id', 'expense_date')->get() as $r) {
            $k = $key($r->station_id, $r->expense_date);
            $row = $rows->get($k, $blank($r->station_id, $r->expense_date));
            $row['expenses'] = (float) $r->total;
            $rows->put($k, $row);
        }

        return $rows->map(function ($row) {
            if (! $row['payment_saved']) {
                $row['total'] = $row['fuel_total'];
            }
            return $row;
        })->sortByDesc('date')->values()->take(31);
    }

    public function createShift(Request $request): View
    {
        return $this->index($request, 'shift-open');
    }

    public function createClosing(Request $request): View
    {
        return $this->index($request, 'closing-create');
    }

    public function openShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'shift_label' => ['required', 'string', 'max:50'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        Shift::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'user_id' => $request->user()->id,
            'shift_label' => $validated['shift_label'],
            'opening_cash' => $validated['opening_cash'],
            'status' => 'open',
            'opened_at' => now(),
        ]);

        return redirect()->route('closings.index')->with('status', 'Shift opened.');
    }

    public function closeShift(Request $request, Shift $shift): RedirectResponse
    {
        if ((int) $shift->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $shift->station_id);

        $validated = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $shift->update([
            'closing_cash' => $validated['closing_cash'],
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        return back()->with('status', 'Shift closed.');
    }

    public function storeClosing(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'closing_date' => ['required', 'date'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'actual_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $stationId = (int) $validated['station_id'];
        $this->authorizeStationId($request, $stationId);

        $exists = DailyClosing::where('station_id', $stationId)
            ->whereDate('closing_date', $validated['closing_date'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Daily Closing Already Exists',
                'message' => 'A daily closing report has already been submitted for this station and date.',
                'details' => [
                    'Closing Date' => $validated['closing_date'],
                ],
            ]);
        }

        DB::transaction(function () use ($validated, $stationId, $request) {
            $tenantId = $request->user()->tenant_id;
            $date = $validated['closing_date'];

            $salesQuery = Sale::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)
                ->where('status', 'completed')
                ->whereDate('sold_at', $date);

            $cashSales = (float) (clone $salesQuery)->where('payment_method', 'cash')->sum('total_amount');
            $cardSales = (float) (clone $salesQuery)->where('payment_method', 'card')->sum('total_amount');
            $bankSales = (float) (clone $salesQuery)->where('payment_method', 'bank_transfer')->sum('total_amount');
            $creditSales = (float) (clone $salesQuery)->where('payment_method', 'credit')->sum('total_amount');

            // Daily Entry flow: asal payment split DailySalePayment mein hai
            // (Cash / PSO Card / Bank / Udhar). Sale rows sab 'cash' hain, is
            // liye split wahan se lo warna card/bank/udhar cash mein ginay jayenge.
            $dailyPayments = DailySalePayment::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)->whereDate('sale_date', $date);
            if ((clone $dailyPayments)->exists()) {
                $cashSales = (float) (clone $dailyPayments)->sum('cash_amount');
                $cardSales = (float) (clone $dailyPayments)->sum('pso_card_amount');
                $bankSales = (float) (clone $dailyPayments)->sum('bank_amount');
                $creditSales = (float) (clone $dailyPayments)->sum('udhar_amount');
            }
            $cashBookNet = (float) CashBookEntry::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)->whereDate('entry_date', $date)
                ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as net')->value('net');

            $expensesTotal = (float) Expense::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)
                ->whereDate('expense_date', $date)
                ->sum('amount');

            $supplierPayments = (float) SupplierPayment::where('tenant_id', $tenantId)
                ->where('station_id', $stationId)
                ->whereDate('paid_at', $date)
                ->where('payment_method', 'cash')
                ->sum('amount');

            $openingCash = (float) $validated['opening_cash'];
            $expectedCash = $openingCash + $cashSales + $cashBookNet - $expensesTotal - $supplierPayments;
            $actualCash = (float) $validated['actual_cash'];
            $cashDifference = $actualCash - $expectedCash;

            DailyClosing::create([
                'tenant_id' => $tenantId,
                'station_id' => $stationId,
                'closing_date' => $date,
                'opening_cash' => $openingCash,
                'cash_sales' => $cashSales,
                'card_sales' => $cardSales,
                'bank_sales' => $bankSales,
                'credit_sales' => $creditSales,
                'expenses_total' => $expensesTotal,
                'supplier_payments_total' => $supplierPayments,
                'expected_cash' => $expectedCash,
                'actual_cash' => $actualCash,
                'cash_difference' => $cashDifference,
                'status' => 'pending',
                'created_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()->route('closings.index')->with('status', 'Daily closing generated and pending approval.');
    }

    public function approveClosing(Request $request, DailyClosing $closing): RedirectResponse
    {
        if ((int) $closing->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $closing->station_id);

        $oldStatus = $closing->status;
        $closing->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->audit->log($request, 'closing.approved', $closing,
            ['status' => $oldStatus],
            ['status' => 'approved', 'closing_date' => optional($closing->closing_date)->toDateString() ?? (string) $closing->closing_date]);

        return back()->with('status', 'Daily closing approved.');
    }
}
