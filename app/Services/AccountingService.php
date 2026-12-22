<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountingService
{
    public function ensureDefaultAccounts(int $tenantId): void
    {
        $defaults = [
            ['code' => '1010', 'name' => 'Cash in Hand', 'type' => 'asset'],
            ['code' => '1020', 'name' => 'Bank Account', 'type' => 'asset'],
            ['code' => '1100', 'name' => 'Accounts Receivable', 'type' => 'asset'],
            ['code' => '1200', 'name' => 'Fuel & Stock Inventory', 'type' => 'asset'],
            ['code' => '2010', 'name' => 'Accounts Payable', 'type' => 'liability'],
            ['code' => '3000', 'name' => 'Owner Equity', 'type' => 'equity'],
            ['code' => '4010', 'name' => 'Fuel & CNG Sales Revenue', 'type' => 'revenue'],
            ['code' => '5010', 'name' => 'Cost of Goods Sold', 'type' => 'expense'],
            ['code' => '5020', 'name' => 'Station Operating Expenses', 'type' => 'expense'],
            ['code' => '5030', 'name' => 'Stock Variance (Dip)', 'type' => 'expense'],
        ];

        foreach ($defaults as $acc) {
            ChartOfAccount::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $acc['code']],
                ['name' => $acc['name'], 'type' => $acc['type'], 'is_system' => true]
            );
        }
    }

    /**
     * Post a strictly balanced double-entry journal entry.
     *
     * @param  array<int, array{account_id: int, debit: float, credit: float, memo?: string|null}>  $lines
     */
    public function postEntry(
        int $tenantId,
        ?int $stationId,
        string $date,
        string $description,
        array $lines,
        ?string $refType = null,
        ?int $refId = null,
        ?int $userId = null
    ): JournalEntry {
        $totalDebit = round(array_sum(array_column($lines, 'debit')), 2);
        $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);

        if ($totalDebit <= 0 || abs($totalDebit - $totalCredit) > 0.001) {
            throw new InvalidArgumentException('Journal entry must be balanced (Debits must equal Credits and be greater than zero).');
        }

        return DB::transaction(function () use ($tenantId, $stationId, $date, $description, $lines, $refType, $refId, $userId) {
            $entry = JournalEntry::create([
                'tenant_id' => $tenantId,
                'station_id' => $stationId,
                'entry_no' => 'JE-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'entry_date' => $date,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'description' => $description,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                JournalEntryLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $entry;
        });
    }

    /**
     * Reverse a posted journal entry without modifying or deleting history.
     */
    public function reverseEntry(JournalEntry $entry, int $userId): JournalEntry
    {
        if ($entry->status === 'reversed') {
            throw new InvalidArgumentException('Journal entry is already reversed.');
        }

        return DB::transaction(function () use ($entry, $userId) {
            $locked = JournalEntry::with('lines')->lockForUpdate()->findOrFail($entry->id);

            $reversalLines = $locked->lines->map(fn ($line) => [
                'account_id' => $line->account_id,
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
                'memo' => 'Reversal of ' . $locked->entry_no,
            ])->all();

            $reversal = $this->postEntry(
                $locked->tenant_id,
                $locked->station_id,
                now()->toDateString(),
                'Reversal: ' . $locked->description,
                $reversalLines,
                JournalEntry::class,
                $locked->id,
                $userId
            );

            $locked->update([
                'status' => 'reversed',
                'reversed_by_entry_id' => $reversal->id,
            ]);

            return $reversal;
        });
    }

    /**
     * Convenience helper to post a balanced entry using standard Chart of Account codes.
     */
    public function postByAccountCodes(
        int $tenantId,
        ?int $stationId,
        string $date,
        string $description,
        string $debitCode,
        string $creditCode,
        float $amount,
        ?string $refType = null,
        ?int $refId = null,
        ?int $userId = null
    ): ?JournalEntry {
        if ($amount <= 0) {
            return null;
        }

        $this->ensureDefaultAccounts($tenantId);

        $debitAcc = ChartOfAccount::where('tenant_id', $tenantId)->where('code', $debitCode)->first();
        $creditAcc = ChartOfAccount::where('tenant_id', $tenantId)->where('code', $creditCode)->first();

        if (! $debitAcc || ! $creditAcc) {
            return null;
        }

        return $this->postEntry(
            $tenantId,
            $stationId,
            $date,
            $description,
            [
                ['account_id' => $debitAcc->id, 'debit' => $amount, 'credit' => 0],
                ['account_id' => $creditAcc->id, 'debit' => 0, 'credit' => $amount],
            ],
            $refType,
            $refId,
            $userId
        );
    }

    /**
     * Signed balance of one account by code (debit-positive for
     * asset/expense, credit-positive for liability/equity/revenue).
     */
    public function accountBalance(int $tenantId, string $code): float
    {
        $account = ChartOfAccount::where('tenant_id', $tenantId)->where('code', $code)->first();

        if (! $account) {
            return 0.0;
        }

        $debit = (float) $account->lines()->sum('debit');
        $credit = (float) $account->lines()->sum('credit');

        return in_array($account->type, ['asset', 'expense'], true)
            ? round($debit - $credit, 2)
            : round($credit - $debit, 2);
    }

    /**
     * Reverse every posted journal entry for a reference (e.g. a sale
     * has a revenue entry and, from Phase 3, a COGS entry).
     */
    public function reverseReferenceEntries(string $referenceType, int $referenceId, int $userId): int
    {
        $entries = JournalEntry::where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->where('status', 'posted')
            ->get();

        foreach ($entries as $entry) {
            $this->reverseEntry($entry, $userId);
        }

        return $entries->count();
    }
}
