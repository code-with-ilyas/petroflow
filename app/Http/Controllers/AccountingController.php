<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AccountingController extends Controller
{
    use ResolvesStationScope;

    public function __construct(private readonly AccountingService $accounting)
    {
    }

    public function index(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $this->accounting->ensureDefaultAccounts($tenantId);

        $accounts = ChartOfAccount::where('tenant_id', $tenantId)
            ->orderBy('code')
            ->get();

        $entries = JournalEntry::with(['lines.account', 'station'])
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($scope) {
                $q->whereIn('station_id', $scope['stationIds'])->orWhereNull('station_id');
            })
            ->latest('entry_date')
            ->latest('id')
            ->take(20)
            ->get();

        // Compute Trial Balance, P&L, and Balance Sheet from posted + reversal lines
        $trialRows = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $revenueTotal = 0.0;
        $expenseTotal = 0.0;
        $assetTotal = 0.0;
        $liabilityTotal = 0.0;
        $equityTotal = 0.0;

        foreach ($accounts as $acc) {
            $lineQuery = $acc->lines()->whereHas('entry', function ($q) use ($tenantId, $scope) {
                $q->where('tenant_id', $tenantId)
                  ->where(function ($sq) use ($scope) {
                      $sq->whereIn('station_id', $scope['stationIds'])->orWhereNull('station_id');
                  });
            });

            $debit = (float) (clone $lineQuery)->sum('debit');
            $credit = (float) (clone $lineQuery)->sum('credit');

            if ($debit > 0 || $credit > 0) {
                $trialRows[] = [
                    'code' => $acc->code,
                    'name' => $acc->name,
                    'type' => $acc->type,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            match ($acc->type) {
                'revenue' => $revenueTotal += ($credit - $debit),
                'expense' => $expenseTotal += ($debit - $credit),
                'asset' => $assetTotal += ($debit - $credit),
                'liability' => $liabilityTotal += ($credit - $debit),
                'equity' => $equityTotal += ($credit - $debit),
            };
        }

        $netProfit = $revenueTotal - $expenseTotal;

        return view('accounting.index', [
            'accounts' => $accounts,
            'entries' => $entries,
            'stations' => $scope['stations'],
            'trialRows' => $trialRows,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'revenueTotal' => $revenueTotal,
            'expenseTotal' => $expenseTotal,
            'netProfit' => $netProfit,
            'assetTotal' => $assetTotal,
            'liabilityTotal' => $liabilityTotal,
            'equityTotal' => $equityTotal,
        ]);
    }

    public function storeEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['nullable', 'integer'],
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'debit_account_id' => ['required', 'integer'],
            'credit_account_id' => ['required', 'integer', 'different:debit_account_id'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $tenantId = $request->user()->tenant_id;
        $stationId = ! empty($validated['station_id']) ? (int) $validated['station_id'] : null;

        if ($stationId) {
            $this->authorizeStationId($request, $stationId);
        }

        ChartOfAccount::where('tenant_id', $tenantId)->findOrFail($validated['debit_account_id']);
        ChartOfAccount::where('tenant_id', $tenantId)->findOrFail($validated['credit_account_id']);

        $amount = (float) $validated['amount'];

        try {
            $this->accounting->postEntry(
                $tenantId,
                $stationId,
                $validated['entry_date'],
                $validated['description'],
                [
                    ['account_id' => (int) $validated['debit_account_id'], 'debit' => $amount, 'credit' => 0],
                    ['account_id' => (int) $validated['credit_account_id'], 'debit' => 0, 'credit' => $amount],
                ],
                'Manual',
                null,
                $request->user()->id
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', 'Double-entry journal posted successfully.');
    }

    public function reverseEntry(Request $request, JournalEntry $entry): RedirectResponse
    {
        if ((int) $entry->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        if ($entry->station_id) {
            $this->authorizeStationId($request, $entry->station_id);
        }

        try {
            $this->accounting->reverseEntry($entry, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['entry' => $e->getMessage()]);
        }

        return back()->with('status', "Journal entry {$entry->entry_no} reversed.");
    }
}
