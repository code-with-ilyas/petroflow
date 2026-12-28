<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsOperations;
use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\CashBookEntry;
use App\Models\CashBookEntryName;
use App\Models\Customer;
use App\Models\DailySalePayment;
use App\Models\Expense;
use App\Models\MeterReading;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Services\AccountingService;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Daily Sale Flow Step 2 (Cash Sale) + Step 3 (Cash Book). POS ki jagah yehi flow hai. */
class DailySaleController extends Controller
{
    use GuardsOperations;
    use ResolvesStationScope;

    public function __construct(
        private readonly AccountingService $accounting,
        private readonly StockLedgerService $ledger,
    ) {}

    private function station(Request $request)
    {
        $scope = $this->resolveStationScope($request);
        $station = $scope['activeStation'] ?? $scope['stations']->first();
        abort_unless($station, 403, 'No station assigned.');

        return $station;
    }

    /** Step 2: nozzle quantity auto, saaray Lub items show, payment divide. */
    public function cashSale(Request $request): RedirectResponse
    {
        // Ek hi page: Cash Sale ab Daily Entry ke neeche hai, alag entry khatam.
        return redirect()->route('nozzle-entry.index');
    }

    private function cashSaleLegacy(Request $request): View
    {
        $station = $this->station($request);
        $date = $request->query('date', today()->toDateString());
        $shift = $request->query('shift', ($station->nozzle_entry_mode ?: 'one_shift') === 'shift_wise' ? 'Morning' : 'Daily');

        $fuelRows = MeterReading::with('product')
            ->where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $station->id)
            ->whereDate('reading_date', $date)
            ->where('shift_label', $shift)
            ->get()
            ->groupBy('product_id')
            ->map(fn ($g) => [
                'name' => $g->first()->product?->name ?? 'Fuel',
                'qty' => (float) $g->sum('quantity_sold'),
                'rate' => (float) $g->first()->rate,
                'amount' => (float) $g->sum('total_amount'),
            ])->values();

        $lubProducts = $request->user()->tenant->hasFuelType('lubricants')
            ? Product::where('tenant_id', $request->user()->tenant_id)
                ->where('station_id', $station->id)
                ->whereIn('category', ['lubricant', 'engine_oil'])
                ->where('is_active', true)->orderBy('name')->get()
            : collect();

        $payment = DailySalePayment::where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $station->id)->whereDate('sale_date', $date)
            ->where('shift_label', $shift)->first();

        $customers = Customer::where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $station->id)->where('is_active', true)->orderBy('name')->get();

        return view('daily.cash-sale', compact('station', 'date', 'shift', 'fuelRows', 'lubProducts', 'payment', 'customers'));
    }

    public function storeCashSale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'sale_date' => ['required', 'date'],
            'shift_label' => ['required', 'string', 'max:50'],
            'lub' => ['nullable', 'array'],
            'lub.*.product_id' => ['required', 'integer'],
            'lub.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'cash_amount' => ['nullable', 'numeric', 'min:0'],
            'pso_card_amount' => ['nullable', 'numeric', 'min:0'],
            'bank_amount' => ['nullable', 'numeric', 'min:0'],
            'udhar_amount' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'integer'],
        ]);
        $this->authorizeStationId($request, (int) $validated['station_id']);
        $tenantId = $request->user()->tenant_id;

        if (DailySalePayment::where('tenant_id', $tenantId)->where('station_id', $validated['station_id'])
            ->whereDate('sale_date', $validated['sale_date'])->where('shift_label', $validated['shift_label'])->exists()) {
            return redirect()->route('daily-entries-record.index', ['date' => $validated['sale_date']])
                ->with('status', 'Is date/shift ki sale pehle se save hai — Daily Record khul gaya hai.');
        }
        if ($modal = $this->closingLockModal($tenantId, (int) $validated['station_id'], $validated['sale_date'], 'cash sale')) {
            return back()->withInput()->with('limit_modal', $modal);
        }

        $fuelTotal = round((float) MeterReading::where('tenant_id', $tenantId)
            ->where('station_id', $validated['station_id'])->whereDate('reading_date', $validated['sale_date'])
            ->where('shift_label', $validated['shift_label'])->sum('total_amount'), 2);

        $lubLines = collect($validated['lub'] ?? [])
            ->filter(fn ($l) => (float) ($l['quantity'] ?? 0) > 0)->values();

        $result = DB::transaction(function () use ($validated, $request, $tenantId, $fuelTotal, $lubLines) {
            $lubTotal = 0.0;
            $lines = [];
            foreach ($lubLines as $line) {
                $product = Product::where('tenant_id', $tenantId)->where('station_id', $validated['station_id'])
                    ->whereIn('category', ['lubricant', 'engine_oil'])->lockForUpdate()->findOrFail($line['product_id']);
                $qty = (float) $line['quantity'];
                if ($qty > (float) $product->current_stock + 0.0005) {
                    return ['title' => 'Insufficient Stock', 'message' => "{$product->name} mein itna stock nahi hai.", 'details' => ['Product' => $product->name, 'Available' => number_format((float) $product->current_stock, 2), 'Requested' => number_format($qty, 2)]];
                }
                $amount = round($qty * (float) $product->selling_price, 2);
                $lubTotal += $amount;
                $lines[] = compact('product', 'qty', 'amount');
            }
            $total = round($fuelTotal + $lubTotal, 2);
            $split = round((float) ($validated['cash_amount'] ?? 0) + (float) ($validated['pso_card_amount'] ?? 0)
                + (float) ($validated['bank_amount'] ?? 0) + (float) ($validated['udhar_amount'] ?? 0), 2);
            if (abs($split - $total) > 0.01) {
                return ['title' => 'Payment Total Match Nahi', 'message' => 'Cash + PSO Card + Bank + Udhar ka total, Total Sale ke barabar hona chahiye.', 'details' => ['Total Sale' => 'Rs. '.number_format($total, 2), 'Payment Total' => 'Rs. '.number_format($split, 2)]];
            }
            $udharAmount = (float) ($validated['udhar_amount'] ?? 0);
            if ($udharAmount > 0 && empty($validated['customer_id'])) {
                return ['title' => 'Customer Select Karen', 'message' => 'Udhar amount ke liye customer select karen.', 'details' => []];
            }
            $udharCustomer = null;
            if ($udharAmount > 0) {
                $udharCustomer = Customer::where('tenant_id', $tenantId)
                    ->where('station_id', $validated['station_id'])->where('is_active', true)
                    ->lockForUpdate()->find($validated['customer_id']);
                if (! $udharCustomer) {
                    return ['title' => 'Customer Nahi Mila', 'message' => 'Udhar customer is station par nahi mila ya deactive hai.', 'details' => []];
                }
                $newBalance = (float) $udharCustomer->balance + $udharAmount;
                if ((float) $udharCustomer->credit_limit > 0 && $newBalance > (float) $udharCustomer->credit_limit) {
                    return ['title' => 'Credit Limit Exceeded', 'message' => "{$udharCustomer->name} ki credit limit se udhar zyada ho jayega.", 'details' => [
                        'Customer' => $udharCustomer->name,
                        'Current Udhar' => 'Rs. '.number_format((float) $udharCustomer->balance, 2),
                        'Credit Limit' => 'Rs. '.number_format((float) $udharCustomer->credit_limit, 2),
                        'Exceeded By' => 'Rs. '.number_format($newBalance - (float) $udharCustomer->credit_limit, 2),
                    ]];
                }
            }

            foreach ($lines as $line) {
                $product = $line['product'];
                $product->decrement('current_stock', $line['qty']);
                $sale = Sale::create([
                    'tenant_id' => $tenantId, 'station_id' => $validated['station_id'],
                    'invoice_no' => 'LUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'sale_type' => 'manual', 'product_id' => $product->id,
                    'customer_id' => $validated['customer_id'] ?? null,
                    'quantity' => $line['qty'], 'unit_price' => $product->selling_price,
                    'total_amount' => $line['amount'], 'payment_method' => 'cash',
                    'status' => 'completed', 'sold_at' => \Illuminate\Support\Carbon::parse($validated['sale_date']), 'created_by' => $request->user()->id,
                ]);
                $this->accounting->postByAccountCodes($tenantId, (int) $validated['station_id'], $validated['sale_date'],
                    "Lubricant Sale {$sale->invoice_no} ({$product->name})", '1010', '4010', $line['amount'], Sale::class, $sale->id, $request->user()->id);
                $this->ledger->recordInOut($product, null, 'daily_lub_sale', $line['qty'], false, null, Sale::class, $sale->id, $request->user()->id, "Daily lub sale {$sale->invoice_no}");
                $this->ledger->postCogs($product, $line['qty'], $validated['sale_date'], "COGS {$sale->invoice_no} ({$product->name})", Sale::class, $sale->id, $request->user()->id);
            }

            DailySalePayment::create([
                'tenant_id' => $tenantId, 'station_id' => $validated['station_id'],
                'sale_date' => $validated['sale_date'], 'shift_label' => $validated['shift_label'],
                'fuel_total' => $fuelTotal, 'lub_total' => round($lubTotal, 2), 'total_amount' => $total,
                'cash_amount' => $validated['cash_amount'] ?? 0, 'pso_card_amount' => $validated['pso_card_amount'] ?? 0,
                'bank_amount' => $validated['bank_amount'] ?? 0, 'udhar_amount' => $validated['udhar_amount'] ?? 0,
                'customer_id' => $validated['customer_id'] ?? null, 'created_by' => $request->user()->id,
            ]);
            $udharCustomer?->increment('balance', $udharAmount);

            return null;
        });

        if ($result) {
            return back()->withInput()->with('limit_modal', $result);
        }

        return redirect()->route('daily-entries-record.index', ['date' => $validated['sale_date']])
            ->with('status', 'Sale save ho gayi — Daily Record mein poora hisaab hai.');
    }

    /** Step 3: ek hi sheet — sale payment, expenses auto + manual entries. */
    public function cashBook(Request $request): RedirectResponse
    {
        // Ek hi page: kharchay ab Daily Entry ke neeche hain, alag Cash Book entry khatam.
        return redirect()->route('nozzle-entry.index');
    }

    private function cashBookLegacy(Request $request): View
    {
        $station = $this->station($request);
        $date = $request->query('date', today()->toDateString());
        $tenantId = $request->user()->tenant_id;

        $payments = DailySalePayment::where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->whereDate('sale_date', $date)->get();
        $expenses = Expense::where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->whereDate('expense_date', $date)->get();
        $entries = CashBookEntry::where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->whereDate('entry_date', $date)->orderBy('id')->get();

        $rows = collect();
        foreach ($payments as $p) {
            foreach ([['Cash Sale', $p->cash_amount], ['PSO Card', $p->pso_card_amount], ['Online Deposit', $p->bank_amount], ['Baqaya (Udhar)', $p->udhar_amount]] as [$label, $amt]) {
                if ((float) $amt > 0) {
                    $rows->push(['party' => $label, 'type' => $label, 'debit' => (float) $amt, 'credit' => 0, 'desc' => 'Daily sale '.$p->shift_label, 'auto' => true, 'id' => null]);
                }
            }
        }
        foreach ($expenses as $e) {
            $rows->push(['party' => $e->title, 'type' => 'Expenses', 'debit' => 0, 'credit' => (float) $e->amount, 'desc' => ucfirst($e->category), 'auto' => true, 'id' => null]);
        }
        foreach ($entries as $e) {
            $rows->push(['party' => $e->party_name, 'type' => $e->entry_type, 'debit' => (float) $e->debit, 'credit' => (float) $e->credit, 'desc' => $e->description, 'auto' => false, 'id' => $e->id]);
        }

        // Field click par default suggestions: fixed types + customers + suppliers + purani parties.
        $suggestions = CashBookEntryName::where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->where('is_active', true)->orderBy('name')->pluck('name')
            ->merge(collect(['Cash', 'PSO Card', 'Online Deposit', 'Telenor Receiving', 'Expenses', 'Baqaya (Udhar)', 'Cash Sale', 'Supplier Payment', 'Customer Payment']))
            ->merge(Customer::where('tenant_id', $tenantId)->where('station_id', $station->id)->pluck('name'))
            ->merge(Supplier::where('tenant_id', $tenantId)->pluck('name'))
            ->merge(CashBookEntry::where('tenant_id', $tenantId)->distinct()->pluck('party_name'))
            ->unique()->values();

        return view('daily.cash-book', compact('station', 'date', 'rows', 'suggestions'));
    }

    public function storeCashBookEntry(Request $request): RedirectResponse
    {
        // Table ki line-wise entries (entries[]) — khali lines skip, aakhir mein ek Save.
        // Purani single entry (party_name waghera) bhi chalti rahegi.
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
            'entry_date' => ['required', 'date'],
            'entries' => ['nullable', 'array'],
            'entries.*.party_name' => ['nullable', 'string', 'max:255'],
            'entries.*.entry_type' => ['nullable', 'string', 'max:50'],
            'entries.*.debit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.credit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.description' => ['nullable', 'string', 'max:255'],
            'party_name' => ['nullable', 'string', 'max:255'],
            'entry_type' => ['nullable', 'string', 'max:50'],
            'debit' => ['nullable', 'numeric', 'min:0'],
            'credit' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        $this->authorizeStationId($request, (int) $validated['station_id']);

        $lines = collect($validated['entries'] ?? [])
            ->filter(fn ($l) => filled($l['party_name'] ?? null) || (float) ($l['debit'] ?? 0) > 0 || (float) ($l['credit'] ?? 0) > 0)
            ->values();
        if ($lines->isEmpty() && filled($validated['party_name'] ?? null)) {
            $lines = collect([[
                'party_name' => $validated['party_name'], 'entry_type' => $validated['entry_type'] ?? 'Cash',
                'debit' => $validated['debit'] ?? 0, 'credit' => $validated['credit'] ?? 0,
                'description' => $validated['description'] ?? null,
            ]]);
        }
        if ($lines->isEmpty()) {
            return back()->withInput()->withErrors(['entries' => 'Kam az kam ek line mein Party aur Debit ya Credit likhen.']);
        }
        foreach ($lines as $line) {
            if (blank($line['party_name'] ?? null)) {
                return back()->withInput()->withErrors(['entries' => 'Har line mein Party / Naam likhen.']);
            }
            if ((float) ($line['debit'] ?? 0) <= 0 && (float) ($line['credit'] ?? 0) <= 0) {
                return back()->withInput()->withErrors(['entries' => 'Har line mein Debit ya Credit amount likhen.']);
            }
        }

        DB::transaction(function () use ($lines, $validated, $request) {
            foreach ($lines as $line) {
                // Manually likha naya naam ek dafa pass — agli dafa dropdown list mein ayega.
                CashBookEntryName::firstOrCreate(
                    ['tenant_id' => $request->user()->tenant_id, 'station_id' => $validated['station_id'], 'name' => trim($line['party_name'])],
                    ['entry_type' => $line['entry_type'] ?? 'Cash', 'description' => $line['description'] ?? null, 'is_active' => true, 'created_by' => $request->user()->id]
                );
                CashBookEntry::create([
                    'tenant_id' => $request->user()->tenant_id,
                    'station_id' => $validated['station_id'],
                    'entry_date' => $validated['entry_date'],
                    'party_name' => $line['party_name'],
                    'entry_type' => $line['entry_type'] ?? 'Cash',
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'description' => $line['description'] ?? null,
                    'created_by' => $request->user()->id,
                ]);
            }
        });

        // Save ke baad seedha Daily Entry first page — entries Cash Book Records page par nazar ayengi.
        return redirect()->route('nozzle-entry.index')
            ->with('status', $lines->count().' Cash Book entries save ho gayin — record Cash Book Records page par hai.');
    }


    /** Cash Book Records: save ki hui saari manual entries ek page par. */
    public function cashBookRecords(Request $request): View
    {
        $station = $this->station($request);
        $search = trim((string) $request->query('search', ''));
        $date = $request->query('date');
        $query = CashBookEntry::where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $station->id)
            ->when($date, fn ($q) => $q->whereDate('entry_date', $date))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('party_name', 'like', "%{$search}%")
                ->orWhere('entry_type', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")));
        $totals = (clone $query)->selectRaw('COALESCE(SUM(debit),0) as debit, COALESCE(SUM(credit),0) as credit')->first();
        $entries = $query->orderByDesc('entry_date')->orderByDesc('id')->paginate(100)->withQueryString();

        return view('daily.cash-book-records', compact('station', 'entries', 'totals', 'search', 'date'));
    }


    /** Daily Entries Record: ek din ki mukammal daily entries ek hi page par + print. */
    public function dailyEntriesRecord(Request $request): View
    {
        return view('daily.entries-record', $this->dailyEntriesData($request));
    }

    public function dailyEntriesRecordPrint(Request $request): View
    {
        return view('daily.entries-record-print', $this->dailyEntriesData($request));
    }

    private function dailyEntriesData(Request $request): array
    {
        $station = $this->station($request);
        $tenantId = $request->user()->tenant_id;
        $date = $request->query('date', today()->toDateString());

        $readings = MeterReading::with(['nozzle', 'product'])
            ->where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->whereDate('reading_date', $date)->orderBy('shift_label')->orderBy('id')->get();
        $payments = DailySalePayment::with('customer')
            ->where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->whereDate('sale_date', $date)->orderBy('id')->get();
        $lubSales = Sale::with('product')
            ->where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->where('invoice_no', 'like', 'LUB-%')->whereDate('sold_at', $date)->orderBy('id')->get();
        $cashEntries = CashBookEntry::where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->whereDate('entry_date', $date)->orderBy('id')->get();
        $expenses = Expense::where('tenant_id', $tenantId)->where('station_id', $station->id)
            ->whereDate('expense_date', $date)->orderBy('id')->get();

        $totals = [
            'fuel_litres' => (float) $readings->sum('quantity_sold'),
            'fuel_amount' => (float) $readings->sum('total_amount'),
            'lub_amount' => (float) ($payments->sum('lub_total') ?: $lubSales->sum('total_amount')),
            'total_sale' => (float) $payments->sum('total_amount'),
            'cash' => (float) $payments->sum('cash_amount'),
            'pso_card' => (float) $payments->sum('pso_card_amount'),
            'bank' => (float) $payments->sum('bank_amount'),
            'udhar' => (float) $payments->sum('udhar_amount'),
            'cashbook_debit' => (float) $cashEntries->sum('debit'),
            'cashbook_credit' => (float) $cashEntries->sum('credit'),
            'expenses' => (float) $expenses->sum('amount'),
        ];
        // Cash Sale save na ho to din ka total sirf nozzle fuel se.
        if ($totals['total_sale'] <= 0) {
            $totals['total_sale'] = $totals['fuel_amount'];
        }
        $totals['cashbook_net'] = $totals['cashbook_debit'] - $totals['cashbook_credit'];

        // Date dropdown ke liye woh din jin ki entries mojood hain.
        $entryDates = collect()
            ->merge(MeterReading::where('tenant_id', $tenantId)->where('station_id', $station->id)->pluck('reading_date'))
            ->merge(DailySalePayment::where('tenant_id', $tenantId)->where('station_id', $station->id)->pluck('sale_date'))
            ->merge(CashBookEntry::where('tenant_id', $tenantId)->where('station_id', $station->id)->pluck('entry_date'))
            ->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->toDateString())
            ->unique()->sortDesc()->values();

        return compact('station', 'date', 'readings', 'payments', 'lubSales', 'cashEntries', 'expenses', 'totals', 'entryDates');
    }

    private function entryNameTypes(): array
    {
        return ['Cash', 'PSO Card', 'Online Deposit', 'Telenor Receiving', 'Expenses', 'Baqaya (Udhar)', 'Supplier Payment', 'Customer Payment', 'Other'];
    }

    public function entryNames(Request $request, string $simpleMode = 'index', ?CashBookEntryName $record = null): View
    {
        $station = $this->station($request);
        $names = CashBookEntryName::where('tenant_id', $request->user()->tenant_id)
            ->where('station_id', $station->id)->orderBy('name')->paginate(100)->withQueryString();

        return view('daily.entry-names', ['station' => $station, 'names' => $names, 'types' => $this->entryNameTypes(), 'simpleMode' => $simpleMode, 'record' => $record]);
    }

    public function createEntryName(Request $request): View
    {
        return $this->entryNames($request, 'create');
    }

    public function editEntryName(Request $request, CashBookEntryName $entryName): View
    {
        abort_unless($entryName->tenant_id === $request->user()->tenant_id, 404);
        $this->authorizeStationId($request, $entryName->station_id);

        return $this->entryNames($request, 'edit', $entryName);
    }

    public function storeEntryName(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'], 'name' => ['required', 'string', 'max:255'],
            'entry_type' => ['nullable', 'string', 'max:50'], 'description' => ['nullable', 'string', 'max:255'],
        ]);
        $this->authorizeStationId($request, (int) $validated['station_id']);
        CashBookEntryName::updateOrCreate(
            ['tenant_id' => $request->user()->tenant_id, 'station_id' => $validated['station_id'], 'name' => trim($validated['name'])],
            ['entry_type' => $validated['entry_type'] ?? 'Cash', 'description' => $validated['description'] ?? null, 'is_active' => true, 'created_by' => $request->user()->id]
        );

        return redirect()->route('cash-book-entry-names.index')->with('status', 'Entry name save ho gaya — ab Cash Book dropdown mein ayega.');
    }

    public function updateEntryName(Request $request, CashBookEntryName $entryName): RedirectResponse
    {
        abort_unless($entryName->tenant_id === $request->user()->tenant_id, 404);
        $this->authorizeStationId($request, $entryName->station_id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'entry_type' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'], 'is_active' => ['nullable', 'boolean'],
        ]);
        $entryName->update(['name' => trim($validated['name']), 'entry_type' => $validated['entry_type'] ?? 'Cash', 'description' => $validated['description'] ?? null, 'is_active' => $request->boolean('is_active', $entryName->is_active)]);

        return redirect()->route('cash-book-entry-names.index')->with('status', 'Entry name update ho gaya.');
    }

    public function toggleEntryName(Request $request, CashBookEntryName $entryName): RedirectResponse
    {
        abort_unless($entryName->tenant_id === $request->user()->tenant_id, 404);
        $this->authorizeStationId($request, $entryName->station_id);
        $entryName->update(['is_active' => ! $entryName->is_active]);

        return redirect()->route('cash-book-entry-names.index')->with('status', $entryName->is_active ? 'Entry name Active ho gaya.' : 'Entry name Deactive ho gaya.');
    }

    public function destroyEntryName(Request $request, CashBookEntryName $entryName): RedirectResponse
    {
        abort_unless($entryName->tenant_id === $request->user()->tenant_id, 404);
        $this->authorizeStationId($request, $entryName->station_id);
        $entryName->delete();

        return redirect()->route('cash-book-entry-names.index')->with('status', 'Entry name delete ho gaya.');
    }

    public function destroyCashBookEntry(Request $request, CashBookEntry $entry): RedirectResponse
    {
        abort_unless($entry->tenant_id === $request->user()->tenant_id, 404);
        $this->authorizeStationId($request, $entry->station_id);
        $date = $entry->entry_date->toDateString();
        $entry->delete();

        return redirect()->route('cash-book.index', ['date' => $date])->with('status', 'Entry delete ho gayi.');
    }
}
