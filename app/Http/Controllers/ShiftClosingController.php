<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\DailyClosing;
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

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $shifts = Shift::with(['station', 'user'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('opened_at')
            ->paginate(5, ['*'], 'shifts_page')->withQueryString();

        $closings = DailyClosing::with(['station', 'approver'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('closing_date')
            ->paginate(5, ['*'], 'closings_page')->withQueryString();

        return view('closings.index', [
            'shifts' => $shifts,
            'closings' => $closings,
            'stations' => $scope['stations'],
        ]);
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

        return back()->with('status', 'Shift opened.');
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
            $expectedCash = $openingCash + $cashSales - $expensesTotal - $supplierPayments;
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

        return back()->with('status', 'Daily closing generated and pending approval.');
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
