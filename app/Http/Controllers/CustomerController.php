<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsOperations;
use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Mail\CustomerUdharStatementMail;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\DailySalePayment;
use App\Models\FinancialAccount;
use App\Models\Sale;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\ExcelExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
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
        $filterCustomerId = $request->integer('customer_id');

        $customers = Customer::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest()
            ->paginate(100, ['*'], 'customers_page')
            ->withQueryString();

        $allCustomers = Customer::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('name')
            ->get();

        $accounts = FinancialAccount::where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->get();

        $creditSalesQuery = Sale::with(['customer', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('payment_method', 'credit')
            ->where('status', 'completed')
            ->latest('sold_at');

        if ($filterCustomerId) {
            $creditSalesQuery->where('customer_id', $filterCustomerId);
        }

        $creditSales = $creditSalesQuery
            ->paginate(100, ['*'], 'udhar_page')
            ->withQueryString();

        // Daily Entry se likha gaya udhar bhi ledger history mein nazar aye.
        $dailyUdhar = DailySalePayment::with('customer')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('udhar_amount', '>', 0)
            ->when($filterCustomerId, fn ($q) => $q->where('customer_id', $filterCustomerId))
            ->latest('sale_date')->limit(100)->get();

        $paymentsQuery = CustomerPayment::with('customer')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->latest('paid_at');

        if ($filterCustomerId) {
            $paymentsQuery->where('customer_id', $filterCustomerId);
        }

        $payments = $paymentsQuery
            ->paginate(100, ['*'], 'payments_page')
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'allCustomers' => $allCustomers,
            'accounts' => $accounts,
            'creditSales' => $creditSales,
            'dailyUdhar' => $dailyUdhar,
            'payments' => $payments,
            'stations' => $scope['stations'],
            'filterCustomerId' => $filterCustomerId,
            'simpleMode' => $simpleMode,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->index($request, 'create');
    }

    public function createCustomerPayment(Request $request): View
    {
        return $this->index($request, 'pay');
    }

    public function printLedger(Request $request): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;
        $filterCustomerId = $request->integer('customer_id');

        $customersQuery = Customer::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->orderBy('name');

        $selectedCustomer = null;
        if ($filterCustomerId) {
            $customersQuery->where('id', $filterCustomerId);
            $selectedCustomer = Customer::where('tenant_id', $tenantId)
                ->whereIn('station_id', $scope['stationIds'])
                ->find($filterCustomerId);
        }

        $customers = $customersQuery->get();

        $creditSales = Sale::with(['customer', 'product', 'station'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('payment_method', 'credit')
            ->where('status', 'completed')
            ->when($filterCustomerId, fn ($q) => $q->where('customer_id', $filterCustomerId))
            ->latest('sold_at')
            ->get();

        $payments = CustomerPayment::with('customer')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->when($filterCustomerId, fn ($q) => $q->where('customer_id', $filterCustomerId))
            ->latest('paid_at')
            ->get();

        $dailyUdhar = DailySalePayment::with('customer')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('udhar_amount', '>', 0)
            ->when($filterCustomerId, fn ($q) => $q->where('customer_id', $filterCustomerId))
            ->latest('sale_date')->get();

        return view('customers.print', [
            'customers' => $customers,
            'creditSales' => $creditSales,
            'dailyUdhar' => $dailyUdhar,
            'payments' => $payments,
            'selectedCustomer' => $selectedCustomer,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $request->user()->tenant_id;
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50',
                Rule::unique('customers', 'phone')->where('tenant_id', $tenantId)],
            'email' => ['nullable', 'email', 'max:255'],
            'vehicle_no' => ['nullable', 'string', 'max:50'],
            'cnic' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
        ], [
            'phone.unique' => 'A customer with this phone number already exists in your account.',
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);
        $openingBalance = (float) ($validated['opening_balance'] ?? 0);

        $customer = DB::transaction(function () use ($validated, $tenantId, $openingBalance, $request) {
            $customer = Customer::create([
                'tenant_id' => $tenantId,
                'station_id' => $validated['station_id'],
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'vehicle_no' => $validated['vehicle_no'] ?? null,
                'cnic' => $validated['cnic'] ?? null,
                'address' => $validated['address'] ?? null,
                'credit_limit' => $validated['credit_limit'],
                'balance' => $openingBalance,
            ]);

            // Opening udhar is a receivable against Owner Equity, so the
            // Balance Sheet stays exact from day one.
            if ($openingBalance > 0) {
                $this->accounting->ensureDefaultAccounts($tenantId);
                $this->accounting->postByAccountCodes(
                    $tenantId,
                    (int) $validated['station_id'],
                    now()->toDateString(),
                    "Opening balance — {$customer->name}",
                    '1100',
                    '3000',
                    $openingBalance,
                    Customer::class,
                    $customer->id,
                    $request->user()->id
                );
            }

            $this->audit->log($request, 'customer.create', $customer, null, [
                'customer' => $customer->name,
                'opening_balance' => $openingBalance,
            ]);

            return $customer;
        });

        return redirect()->route('customers.index')->with('status', "Customer '{$customer->name}' added successfully.");
    }

    public function receivePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer'],
            'account_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $blockModal = DB::transaction(function () use ($validated, $request) {
            $tenantId = $request->user()->tenant_id;

            $customer = Customer::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['customer_id']);
            $account = FinancialAccount::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($validated['account_id']);

            $this->authorizeStationId($request, $customer->station_id);

            $amount = (float) $validated['amount'];

            // Phase 1: customer balance can never go negative.
            if ($modal = $this->overpaymentModal($customer, $amount)) {
                return $modal;
            }

            $payment = CustomerPayment::create([
                'tenant_id' => $tenantId,
                'station_id' => $customer->station_id,
                'customer_id' => $customer->id,
                'amount' => $amount,
                'payment_method' => $account->type,
                'reference_no' => $validated['reference_no'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'paid_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            $customer->decrement('balance', $amount);
            $account->increment('balance', $amount);

            $debitCode = $account->type === 'bank' ? '1020' : '1010';
            $this->accounting->postByAccountCodes(
                $tenantId,
                $customer->station_id,
                now()->toDateString(),
                "Customer payment from {$customer->name}",
                $debitCode,
                '1100',
                $amount,
                CustomerPayment::class,
                $payment->id,
                $request->user()->id
            );

            $this->audit->log($request, 'customer.payment', $payment, null, ['customer' => $customer->name, 'amount' => $amount]);
            return null;
        });

        if ($blockModal) {
            return back()->withInput()->with('limit_modal', $blockModal);
        }

        return redirect()->route('customers.index')->with('status', 'Customer payment received and balance updated.');
    }

    public function sendUdharEmail(Request $request, Customer $customer): RedirectResponse
    {
        if ((int) $customer->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }
        $this->authorizeStationId($request, $customer->station_id);

        $targetEmail = $request->input('email') ?: $customer->email;
        if (! $targetEmail || ! filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['email' => 'Please provide a valid email address for this customer.']);
        }

        if ($request->filled('email') && $targetEmail !== $customer->email) {
            $customer->update(['email' => $targetEmail]);
        }

        $creditSales = Sale::with('product')
            ->where('customer_id', $customer->id)
            ->where('payment_method', 'credit')
            ->where('status', 'completed')
            ->latest('sold_at')
            ->take(20)
            ->get();

        $payments = CustomerPayment::where('customer_id', $customer->id)
            ->latest('paid_at')
            ->take(15)
            ->get();

        Mail::to($targetEmail)->send(new CustomerUdharStatementMail($customer, $creditSales, $payments));

        return back()->with('status', "Udhar Khata statement sent to {$targetEmail}.");
    }

    private function authorizeCustomer(Request $request, Customer $customer): void
    {
        if ((int) $customer->tenant_id !== (int) $request->user()->tenant_id) {
            abort(403);
        }

        $this->authorizeStationId($request, $customer->station_id);
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->authorizeCustomer($request, $customer);
        $scope = $this->resolveStationScope($request);

        return view('customers.edit', [
            'customer' => $customer,
            'stations' => $scope['stations'],
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($request, $customer);

        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50',
                Rule::unique('customers', 'phone')->where('tenant_id', $customer->tenant_id)->ignore($customer->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'vehicle_no' => ['nullable', 'string', 'max:50'],
            'cnic' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
        ], [
            'phone.unique' => 'A customer with this phone number already exists in your account.',
        ]);

        $this->authorizeStationId($request, (int) $validated['station_id']);

        $customer->update([
            'station_id' => $validated['station_id'],
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'vehicle_no' => $validated['vehicle_no'] ?? null,
            'cnic' => $validated['cnic'] ?? null,
            'address' => $validated['address'] ?? null,
            'credit_limit' => $validated['credit_limit'],
        ]);

        return redirect()->route('customers.index')
            ->with('status', "Customer '{$customer->name}' updated successfully.");
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($request, $customer);

        $hasHistory = Sale::where('customer_id', $customer->id)->exists()
            || CustomerPayment::where('customer_id', $customer->id)->exists()
            || DB::table('driver_trips')->where('customer_id', $customer->id)->exists();

        if ((float) $customer->balance != 0.0 || $hasHistory) {
            $customer->update(['is_active' => false]);
            $this->audit->log($request, 'customer.deactivate', $customer, null, ['name' => $customer->name, 'balance' => (float) $customer->balance]);

            return back()->with('status', "Customer '{$customer->name}' delete nahi ho sakta — sales/payment history ya udhar balance maujood hai. Customer ko deactivate kar diya gaya hai, record mehfooz hai.");
        }

        $name = $customer->name;
        $this->audit->log($request, 'customer.delete', $customer, null, ['name' => $name]);
        $customer->delete();

        return back()->with('status', "Customer '{$name}' deleted successfully.");
    }

    public function updateLimit(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($request, $customer);

        $validated = $request->validate([
            'credit_limit' => ['required', 'numeric', 'min:0'],
        ]);

        $customer->update(['credit_limit' => $validated['credit_limit']]);

        return back()->with('status', "Updated credit limit for {$customer->name} to Rs. " . number_format((float) $validated['credit_limit'], 2) . '.');
    }

    /** Phase 4 (4.2): customer ledger / statement Excel export. */
    public function exportExcel(Request $request, ExcelExportService $excel): Response
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;
        $filterCustomerId = $request->integer('customer_id');

        $customers = Customer::with('station')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->when($filterCustomerId, fn ($q) => $q->where('id', $filterCustomerId))
            ->orderBy('name')->get();

        $summary = [['Customer', 'Station', 'Phone', 'Credit Limit', 'Balance (Udhar)']];
        foreach ($customers as $c) {
            $summary[] = [$c->name, $c->station->name, $c->phone, (float) $c->credit_limit, (float) $c->balance];
        }

        $sales = [['Date', 'Customer', 'Invoice', 'Product', 'Quantity', 'Total Amount']];
        Sale::with(['customer', 'product'])
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->where('payment_method', 'credit')
            ->where('status', 'completed')
            ->when($filterCustomerId, fn ($q) => $q->where('customer_id', $filterCustomerId))
            ->latest('sold_at')->get()
            ->each(function ($sale) use (&$sales) {
                $sales[] = [$sale->sold_at->format('Y-m-d H:i'), $sale->customer?->name, $sale->invoice_no,
                    $sale->product->name, (float) $sale->quantity, (float) $sale->total_amount];
            });

        $payments = [['Date', 'Customer', 'Amount', 'Method', 'Reference']];
        CustomerPayment::with('customer')
            ->where('tenant_id', $tenantId)
            ->whereIn('station_id', $scope['stationIds'])
            ->when($filterCustomerId, fn ($q) => $q->where('customer_id', $filterCustomerId))
            ->latest('paid_at')->get()
            ->each(function ($pay) use (&$payments) {
                $payments[] = [$pay->paid_at->format('Y-m-d H:i'), $pay->customer?->name,
                    (float) $pay->amount, $pay->payment_method ?? '', $pay->reference_no ?? ''];
            });

        return $excel->download('customer_ledger_' . now()->format('Ymd') . '.xlsx', [
            'Customers' => $summary, 'Credit Sales' => $sales, 'Payments' => $payments,
        ]);
    }
}
