<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Phase 3 (3.3/3.4): Profit & Loss and Balance Sheet from journals.
 *
 * All figures come from journal_entry_lines (posted entries plus
 * their reversals, which net out), so P&L reconciles with the
 * journals and the Balance Sheet balances by double-entry.
 */
class FinancialReportService
{
    public function __construct(private readonly AccountingService $accounting)
    {
    }

    /**
     * Per-account debit/credit sums for a tenant + station scope,
     * optionally bounded by entry_date.
     *
     * @param  array<int, int>  $stationIds
     * @return array<int, array{account: ChartOfAccount, debit: float, credit: float, balance: float}>
     */
    private function accountBalances(int $tenantId, array $stationIds, ?string $fromDate, ?string $toDate): array
    {
        $this->accounting->ensureDefaultAccounts($tenantId);

        $sums = DB::table('journal_entry_lines as l')
            ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.tenant_id', $tenantId)
            ->where(function ($q) use ($stationIds) {
                $q->whereIn('e.station_id', $stationIds)->orWhereNull('e.station_id');
            })
            ->when($fromDate, fn ($q) => $q->whereDate('e.entry_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('e.entry_date', '<=', $toDate))
            ->groupBy('l.account_id')
            ->select('l.account_id', DB::raw('SUM(l.debit) as debit'), DB::raw('SUM(l.credit) as credit'))
            ->get()
            ->keyBy('account_id');

        $rows = [];
        foreach (ChartOfAccount::where('tenant_id', $tenantId)->orderBy('code')->get() as $account) {
            $debit = (float) ($sums[$account->id]->debit ?? 0);
            $credit = (float) ($sums[$account->id]->credit ?? 0);
            $balance = in_array($account->type, ['asset', 'expense'], true)
                ? $debit - $credit
                : $credit - $debit;

            $rows[] = [
                'account' => $account,
                'debit' => round($debit, 2),
                'credit' => round($credit, 2),
                'balance' => round($balance, 2),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, int>  $stationIds
     * @return array<string, mixed>
     */
    public function profitAndLoss(int $tenantId, array $stationIds, string $fromDate, string $toDate): array
    {
        $rows = $this->accountBalances($tenantId, $stationIds, $fromDate, $toDate);

        $revenueRows = array_values(array_filter($rows, fn ($r) => $r['account']->type === 'revenue'));
        $cogsRows = array_values(array_filter($rows, fn ($r) => $r['account']->code === '5010'));
        $expenseRows = array_values(array_filter(
            $rows,
            fn ($r) => $r['account']->type === 'expense' && $r['account']->code !== '5010'
        ));

        $revenueTotal = round(array_sum(array_column($revenueRows, 'balance')), 2);
        $cogsTotal = round(array_sum(array_column($cogsRows, 'balance')), 2);
        $expenseTotal = round(array_sum(array_column($expenseRows, 'balance')), 2);
        $grossProfit = round($revenueTotal - $cogsTotal, 2);

        return [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'revenueRows' => $revenueRows,
            'cogsRows' => $cogsRows,
            'expenseRows' => $expenseRows,
            'revenueTotal' => $revenueTotal,
            'cogsTotal' => $cogsTotal,
            'expenseTotal' => $expenseTotal,
            'grossProfit' => $grossProfit,
            'netProfit' => round($grossProfit - $expenseTotal, 2),
        ];
    }

    /**
     * @param  array<int, int>  $stationIds
     * @return array<string, mixed>
     */
    public function balanceSheet(int $tenantId, array $stationIds, string $asOfDate): array
    {
        $rows = $this->accountBalances($tenantId, $stationIds, null, $asOfDate);

        $byType = fn (string $type) => array_values(array_filter($rows, fn ($r) => $r['account']->type === $type));

        $assetRows = $byType('asset');
        $liabilityRows = $byType('liability');
        $equityRows = $byType('equity');

        $assetTotal = round(array_sum(array_column($assetRows, 'balance')), 2);
        $liabilityTotal = round(array_sum(array_column($liabilityRows, 'balance')), 2);
        $equityTotal = round(array_sum(array_column($equityRows, 'balance')), 2);

        // Retained earnings = cumulative revenue − expenses to date.
        $revenueTotal = round(array_sum(array_column($byType('revenue'), 'balance')), 2);
        $expenseTotal = round(array_sum(array_column($byType('expense'), 'balance')), 2);
        $retainedEarnings = round($revenueTotal - $expenseTotal, 2);

        $liabilitiesAndEquity = round($liabilityTotal + $equityTotal + $retainedEarnings, 2);

        // Memo: physical stock value at weighted-average cost.
        $stockValue = 0.0;
        foreach (Product::where('tenant_id', $tenantId)->whereIn('station_id', $stationIds)->get() as $product) {
            $avg = (float) ($product->average_cost ?? 0) > 0
                ? (float) $product->average_cost
                : (float) $product->purchase_price;
            $stockValue += (float) $product->current_stock * $avg;
        }

        return [
            'asOfDate' => $asOfDate,
            'assetRows' => $assetRows,
            'liabilityRows' => $liabilityRows,
            'equityRows' => $equityRows,
            'assetTotal' => $assetTotal,
            'liabilityTotal' => $liabilityTotal,
            'equityTotal' => $equityTotal,
            'retainedEarnings' => $retainedEarnings,
            'liabilitiesAndEquity' => $liabilitiesAndEquity,
            'difference' => round($assetTotal - $liabilitiesAndEquity, 2),
            'stockValueAtAvgCost' => round($stockValue, 2),
        ];
    }
}
