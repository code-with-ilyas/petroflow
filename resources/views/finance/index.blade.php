@extends('layouts.dashboard')

@section('title', 'Cash & Bank Accounts — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Cash &amp; Bank Accounts</h2>
            <p class="text-xs sm:text-sm text-slate-500">Manage cash drawers, bank accounts, and cash-to-bank deposits or transfers.</p>
        </div>
        @if (($simpleMode ?? 'index') === 'index')
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('finance.accounts.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">+ Add Account</a>
                <a href="{{ route('finance.transfer.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">Transfer Funds</a>
                <a href="{{ route('expenses.index') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold shadow-sm">
                    Go to Expenses
                </a>
            </div>
        @else
            <a href="{{ route('finance.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-bold shadow-sm self-start sm:self-auto">Back to Accounts</a>
        @endif
    </div>

    {{-- Account Balances --}}
    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Cash & Bank Accounts', 'subtitle' => 'Cash drawers and bank account balances', 'chips' => [['all', 'All'], ['cash', 'Cash'], ['bank', 'Bank']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($accounts as $acc)
                <x-mobile-card :title="$acc->name" :subtitle="ucfirst($acc->type) . ' • ' . $acc->station->code" :amount="'Rs ' . number_format($acc->balance, 2)" :pill="ucfirst($acc->type)" :pill-type="strtolower($acc->type) === 'bank' ? 'blue' : 'green'" :status="strtolower($acc->type)" :today="false" />
            @empty
                <div class="pf-empty">No cash or bank accounts yet.</div>
            @endforelse
        </div>
    </section>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 pf-desktop-only">
        @foreach ($accounts as $acc)
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
                <div class="text-xs font-bold uppercase text-emerald-600">{{ $acc->type }} • {{ $acc->station->code }}</div>
                <div class="text-base font-extrabold text-navy-800 mt-1">{{ $acc->name }}</div>
                <div class="text-xl font-extrabold text-navy-800 mt-2">Rs. {{ number_format($acc->balance, 2) }}</div>
            </div>
        @endforeach
    </div>
    @endif

    @if (in_array(($simpleMode ?? 'index'), ['account', 'transfer']))
    <div class="grid lg:grid-cols-2 gap-5">
        {{-- Cash / Bank Funds Transfer --}}
        @if (($simpleMode ?? 'index') === 'transfer')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 lg:col-span-2">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Cash Deposit / Bank Transfer</h3>
            <form method="POST" action="{{ route('finance.transfer') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <select name="from_account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">From: {{ $acc->name }} (Rs. {{ number_format($acc->balance) }})</option>
                        @endforeach
                    </select>
                    <select name="to_account_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">To: {{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-3">
                    <input type="number" step="0.01" name="amount" required placeholder="Amount (Rs.)" class="flex-1 px-3 py-2 rounded-xl border border-slate-300">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold">Transfer Funds</button>
                </div>
            </form>
        </div>
        @endif

        {{-- Add Cash / Bank Account --}}
        @if (($simpleMode ?? 'index') === 'account')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 lg:col-span-2">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Add Cash / Bank Account</h3>
            <form method="POST" action="{{ route('finance.accounts.store') }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="create">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <select name="station_id" required class="px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                    <select name="type" required class="px-3 py-2 rounded-xl border border-slate-300">
                        <option value="cash">Cash Account</option>
                        <option value="bank">Bank Account</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="name" required placeholder="Account Name" class="px-3 py-2 rounded-xl border border-slate-300">
                    <input type="number" step="0.01" name="balance" value="0" required placeholder="Opening Balance" class="px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Create Account</button>
            </form>
        </div>
        @endif
    </div>
    @endif
@endsection
