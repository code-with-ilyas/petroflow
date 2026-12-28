<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use App\Services\ExcelExportService;
use App\Services\FinancialReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AccountingController extends Controller
{
    use ResolvesStationScope;

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly FinancialReportService $reports,
    )
    {
    }

    public function index(Request $request, string $simpleMode = 'index', $editRecord = null): View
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
            ->paginate(100, ['*'], 'journals_page')->withQueryString();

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
            'simpleMode' => $simpleMode,
            'editRecord' => $editRecord,
        ]);
    }

    public function createEntry(Request $request): View
    {
        return $this->index($request, 'journal-create');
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

        return redirect()->route('accounting.index')->with('status', 'Double-entry journal posted successfully.');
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

    // Phase 3 (3.3): Profit & Loss from journals, live date controls.
    public function profitAndLoss(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());

        return view('accounting.profit-loss', array_merge(
            $this->reports->profitAndLoss($request->user()->tenant_id, $scope['stationIds'], $fromDate, $toDate),
            ['stations' => $scope['stations']]
        ));
    }

    public function printProfitAndLoss(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());

        return view('accounting.profit-loss-print', $this->reports->profitAndLoss($request->user()->tenant_id, $scope['stationIds'], $fromDate, $toDate));
    }

    public function exportProfitAndLossCsv(Request $request): StreamedResponse
    {
        $scope = $this->resolveStationScope($request);
        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $data = $this->reports->profitAndLoss($request->user()->tenant_id, $scope['stationIds'], $fromDate, $toDate);

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Profit & Loss', $data['fromDate'] . ' to ' . $data['toDate']]);
            fputcsv($handle, ['Section', 'Code', 'Account', 'Amount']);
            foreach ($data['revenueRows'] as $row) {
                fputcsv($handle, ['Revenue', $row['account']->code, $row['account']->name, $row['balance']]);
            }
            fputcsv($handle, ['Revenue', '', 'Total Revenue', $data['revenueTotal']]);
            foreach ($data['cogsRows'] as $row) {
                fputcsv($handle, ['COGS', $row['account']->code, $row['account']->name, $row['balance']]);
            }
            fputcsv($handle, ['Gross Profit', '', '', $data['grossProfit']]);
            foreach ($data['expenseRows'] as $row) {
                fputcsv($handle, ['Expenses', $row['account']->code, $row['account']->name, $row['balance']]);
            }
            fputcsv($handle, ['Expenses', '', 'Total Expenses', $data['expenseTotal']]);
            fputcsv($handle, ['Net Profit', '', '', $data['netProfit']]);
            fclose($handle);
        }, 'profit_loss_' . $fromDate . '_to_' . $toDate . '.csv');
    }

    public function exportProfitAndLossPdf(Request $request): Response
    {
        $scope = $this->resolveStationScope($request);
        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());

        $pdf = Pdf::loadView('accounting.profit-loss-print', $this->reports->profitAndLoss($request->user()->tenant_id, $scope['stationIds'], $fromDate, $toDate));

        return $pdf->download('profit_loss_' . $fromDate . '_to_' . $toDate . '.pdf');
    }

    // Phase 3 (3.4): Balance Sheet from journals, as-of date.
    public function balanceSheet(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $asOfDate = $request->input('as_of_date', now()->toDateString());

        return view('accounting.balance-sheet', array_merge(
            $this->reports->balanceSheet($request->user()->tenant_id, $scope['stationIds'], $asOfDate),
            ['stations' => $scope['stations']]
        ));
    }

    public function printBalanceSheet(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $asOfDate = $request->input('as_of_date', now()->toDateString());

        return view('accounting.balance-sheet-print', $this->reports->balanceSheet($request->user()->tenant_id, $scope['stationIds'], $asOfDate));
    }

    public function exportBalanceSheetPdf(Request $request): Response
    {
        $scope = $this->resolveStationScope($request);
        $asOfDate = $request->input('as_of_date', now()->toDateString());

        $pdf = Pdf::loadView('accounting.balance-sheet-print', $this->reports->balanceSheet($request->user()->tenant_id, $scope['stationIds'], $asOfDate));

        return $pdf->download('balance_sheet_' . $asOfDate . '.pdf');
    }

    /** Phase 4 (4.2): Profit & Loss Excel export. */
    public function exportProfitAndLossExcel(Request $request, ExcelExportService $excel): Response
    {
        $scope = $this->resolveStationScope($request);
        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $data = $this->reports->profitAndLoss($request->user()->tenant_id, $scope['stationIds'], $fromDate, $toDate);

        $rows = [['Section', 'Code', 'Account', 'Amount']];
        foreach ($data['revenueRows'] as $row) {
            $rows[] = ['Revenue', $row['account']->code, $row['account']->name, (float) $row['balance']];
        }
        $rows[] = ['Revenue', '', 'Total Revenue', (float) $data['revenueTotal']];
        foreach ($data['cogsRows'] as $row) {
            $rows[] = ['COGS', $row['account']->code, $row['account']->name, (float) $row['balance']];
        }
        $rows[] = ['Gross Profit', '', '', (float) $data['grossProfit']];
        foreach ($data['expenseRows'] as $row) {
            $rows[] = ['Expenses', $row['account']->code, $row['account']->name, (float) $row['balance']];
        }
        $rows[] = ['Expenses', '', 'Total Expenses', (float) $data['expenseTotal']];
        $rows[] = ['Net Profit', '', '', (float) $data['netProfit']];

        return $excel->download('profit_loss_' . $fromDate . '_to_' . $toDate . '.xlsx', ['Profit & Loss' => $rows]);
    }

    /** Phase 4 (4.2): Balance Sheet Excel export. */
    public function exportBalanceSheetExcel(Request $request, ExcelExportService $excel): Response
    {
        $scope = $this->resolveStationScope($request);
        $asOfDate = $request->input('as_of_date', now()->toDateString());
        $data = $this->reports->balanceSheet($request->user()->tenant_id, $scope['stationIds'], $asOfDate);

        $rows = [['Section', 'Code', 'Account', 'Amount']];
        foreach (['assetRows' => 'Assets', 'liabilityRows' => 'Liabilities', 'equityRows' => 'Equity'] as $key => $label) {
            foreach ($data[$key] ?? [] as $row) {
                $rows[] = [$label, $row['account']->code, $row['account']->name, (float) $row['balance']];
            }
        }
        $rows[] = ['Assets', '', 'Total Assets', (float) ($data['assetTotal'] ?? 0)];
        $rows[] = ['Liabilities', '', 'Total Liabilities', (float) ($data['liabilityTotal'] ?? 0)];
        $rows[] = ['Equity', '', 'Total Equity (incl. retained earnings)', (float) ($data['equityTotal'] ?? 0)];

        return $excel->download('balance_sheet_' . $asOfDate . '.xlsx', ['Balance Sheet' => $rows]);
    }
}
