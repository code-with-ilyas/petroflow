@extends('layouts.dashboard')

@section('title', 'Station Expenses — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="pf-page-head flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Station Expenses</h2>
            <p class="text-xs sm:text-sm text-slate-500">Track utility bills, employee salaries, maintenance, and other station expenses.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="px-3.5 py-2 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-extrabold">
                Total: Rs. {{ number_format($totalExpenses, 2) }}
            </span>
            @if (($simpleMode ?? 'index') === 'index')
                <a href="{{ route('expenses.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">
                    + Record Expense
                </a>
            @else
                <a href="{{ route('expenses.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-bold shadow-sm">Back to Expenses</a>
            @endif
        </div>
    </div>

    {{-- Record Expense Form --}}
    @if (($simpleMode ?? 'index') === 'expense')
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Record Station Expense</h3>
        <form method="POST" action="{{ route('finance.expenses.store') }}" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs" data-pf-mode="create">
            @csrf
            <select name="account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->name }} (Rs. {{ number_format($acc->balance) }})</option>
                @endforeach
            </select>
            <select name="category" required class="px-3 py-2 rounded-xl border border-slate-300">
                <option value="utility">Utility</option>
                <option value="salary">Employee Salary</option>
                <option value="maintenance">Maintenance</option>
                <option value="other">Other</option>
            </select>
            <input type="text" name="title" required placeholder="Expense Title (e.g. WAPDA Bill)" class="px-3 py-2 rounded-xl border border-slate-300">
            <input type="number" step="0.01" name="amount" required placeholder="Amount (Rs.)" class="px-3 py-2 rounded-xl border border-slate-300">
            <div class="flex gap-2">
                <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required class="flex-1 px-3 py-2 rounded-xl border border-slate-300">
                <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold shrink-0">Save</button>
            </div>
        </form>
    </div>
    @endif

    {{-- Mobile: Design 1 Expenses cards picture same-to-same --}}
    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Expenses', 'subtitle' => 'Roz ke kharchay', 'chips' => [['all', 'All'], ['paid', 'Paid'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($expenses as $exp)
                <x-mobile-card :title="$exp->title" :subtitle="ucfirst($exp->category) . ' • ' . ($exp->account?->name ?? '—') . ' • ' . $exp->expense_date->format('d M Y')" :amount="'Rs ' . number_format($exp->amount)" pill="Paid" pill-type="green" status="paid" :today="$exp->expense_date->isToday()">
                    <a class="pf-act pf-act-green" href="{{ route('expenses.create') }}">New Expense</a>
                </x-mobile-card>
            @empty
                <div class="pf-empty">No expenses recorded yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $expenses->links() }}</div>
    </section>
    @endif

    {{-- Expenses Table with Category Filter --}}
    @if (($simpleMode ?? 'index') === 'index')
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h3 class="text-base font-extrabold text-navy-800">Expenses History</h3>
            <form method="GET" action="{{ route('expenses.index') }}" class="flex items-center gap-2 text-xs">
                <select name="category" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-surface font-semibold">
                    <option value="">All Categories</option>
                    @foreach (['utility' => 'Utility', 'salary' => 'Employee Salary', 'maintenance' => 'Maintenance', 'other' => 'Other'] as $key => $label)
                        <option value="{{ $key }}" {{ $selectedCategory === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2.5 font-bold w-10">S.No</th>
                    <th class="pb-2.5 font-bold">Date</th>
                    <th class="pb-2.5 font-bold">Title</th>
                    <th class="pb-2.5 font-bold">Category</th>
                    <th class="pb-2.5 font-bold">Paid From</th>
                    <th class="pb-2.5 font-bold text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($expenses as $exp)
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $expenses->firstItem() + $loop->index }}</td>
                        <td class="py-2.5 text-slate-500">{{ $exp->expense_date->format('d M Y') }}</td>
                        <td class="py-2.5 font-bold text-navy-800">{{ $exp->title }}</td>
                        <td class="py-2.5">
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-bold uppercase">{{ $exp->category }}</span>
                        </td>
                        <td class="py-2.5 text-slate-600">{{ $exp->account?->name ?? '—' }}</td>
                        <td class="py-2.5 text-right font-extrabold text-red-600">Rs. {{ number_format($exp->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-slate-500 text-xs">No expenses recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $expenses->links() }}</div>
    </div>
    @endif
@endsection
