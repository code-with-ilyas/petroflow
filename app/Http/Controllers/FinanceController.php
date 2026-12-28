<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsOperations;
use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Services\AccountingService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceController extends Controller
{
    use GuardsOperations;
    use ResolvesStationScope;

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly AuditService $audit,
    )
    {
    }

    public function index(Request $request, string $simpleMode = 'index'): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $accounts = FinancialAccount::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        return view('finance.index', [
            'accounts' => $accounts,
            'stations' => $scope['stations'],
            'simpleMode' => $simpleMode,
        ]);
    }

    public function createAccount(Request $request): View
    {
        return $this->index($request, 'account');
    }

    public function createTransfer(Request $request): View
    {
        return $this->index($request, 'transfer');
    }

    public function expensesIndex(Request $request, string $simpleMode = 'index'): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;
        $category = $request->query('category');

        $accounts = FinancialAccount::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        $expensesQuery = Expense::with(['station', 'account'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('expense_date');

        if ($category) {
            $expensesQuery->where('category', $category);
        }

        $expenses = $expensesQuery->paginate(100)->withQueryString();
        $totalExpenses = (float) Expense::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->sum('amount');

        return view('finance.expenses', [
            'accounts' => $accounts,
            'expenses' => $expenses,
            'totalExpenses' => $totalExpenses,
            'selectedCategory' => $category,
            'simpleMode' => $simpleMode,
        ]);
    }

    public function createExpense(Request $request): View
    {
        return $this->expensesIndex($request, 'expense');
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:cash,bank'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'balance' => ['required', 'numeric', 'min:0'],
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        FinancialAccount::create([
            'tenant_id' => $request->user()->tenant_id,
            'station_id' => $validated['station_id'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'bank_name' => $validated['bank_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'balance' => $validated['balance'],
        ]);

        return redirect()->route('finance.index')->with('status', 'Cash/Bank account created.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'category' => ['required', 'in:utility,salary,maintenance,other'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $blockModal = DB::transaction(function () use ($validated, $request) {
            $account = FinancialAccount::where('tenant_id', $request->user()->tenant_id)
                ->lockForUpdate()
                ->findOrFail($validated['account_id']);

            $this->authorizeStationId($request, $account->station_id);

            // Phase 1: approved closing locks that date and everything before it.
            if ($modal = $this->closingLockModal($account->tenant_id, $account->station_id, $validated['expense_date'], 'expense')) {
                return $modal;
            }

            $amount = (float) $validated['amount'];

            $expense = Expense::create([
                'tenant_id' => $account->tenant_id,
                'station_id' => $account->station_id,
                'financial_account_id' => $account->id,
                'category' => $validated['category'],
                'title' => $validated['title'],
                'amount' => $amount,
                'expense_date' => $validated['expense_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $account->decrement('balance', $amount);

            $creditCode = $account->type === 'bank' ? '1020' : '1010';
            $this->accounting->postByAccountCodes(
                $account->tenant_id,
                $account->station_id,
                $validated['expense_date'],
                "Expense: {$validated['title']}",
                '5020',
                $creditCode,
                $amount,
                Expense::class,
                $expense->id,
                $request->user()->id
            );

            $this->audit->log($request, 'expense.created', $expense, null, ['title' => $validated['title'], 'category' => $validated['category'], 'amount' => $amount]);
            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return redirect()->route('expenses.index')->with('status', 'Expense recorded and accounting updated.');
    }

    public function transferFunds(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_account_id' => ['required', 'integer'],
            'to_account_id' => ['required', 'integer', 'different:from_account_id'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $tenantId = $request->user()->tenant_id;
        $fromCheck = FinancialAccount::where('tenant_id', $tenantId)->findOrFail($validated['from_account_id']);
        $toCheck = FinancialAccount::where('tenant_id', $tenantId)->findOrFail($validated['to_account_id']);

        $this->authorizeStationId($request, $fromCheck->station_id);
        $this->authorizeStationId($request, $toCheck->station_id);

        $amount = (float) $validated['amount'];
        if ((float) $fromCheck->balance < $amount) {
            return back()->withInput()->with('limit_modal', [
                'title' => 'Insufficient Account Balance',
                'message' => "Transfer failed because {$fromCheck->name} does not have enough balance.",
                'details' => [
                    'Source Account' => $fromCheck->name,
                    'Available Balance' => 'Rs. ' . number_format((float) $fromCheck->balance, 2),
                    'Requested Transfer' => 'Rs. ' . number_format($amount, 2),
                ],
            ]);
        }

        DB::transaction(function () use ($validated, $request, $tenantId, $amount) {
            $from = FinancialAccount::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['from_account_id']);
            $to = FinancialAccount::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['to_account_id']);

            $from->decrement('balance', $amount);
            $to->increment('balance', $amount);

            $debitCode = $to->type === 'bank' ? '1020' : '1010';
            $creditCode = $from->type === 'bank' ? '1020' : '1010';

            if ($debitCode !== $creditCode) {
                $this->accounting->postByAccountCodes(
                    $tenantId,
                    $from->station_id,
                    now()->toDateString(),
                    "Transfer: {$from->name} -> {$to->name}",
                    $debitCode,
                    $creditCode,
                    $amount,
                    'Transfer',
                    null,
                    $request->user()->id
                );
            }
        });

        return redirect()->route('finance.index')->with('status', 'Funds transferred successfully.');
    }
}
