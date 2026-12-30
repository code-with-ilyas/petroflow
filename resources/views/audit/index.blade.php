@extends('layouts.dashboard')

@section('title', 'Audit Trail — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">Audit Trail</h2>
        <p class="text-xs sm:text-sm text-slate-500">Who did what, and when — sales, reversals, purchases, payments, price changes, settings, closing approvals, deactivations and logins. Visible to Business Owner and Station Manager only.</p>
    </div>

    <form method="GET" action="{{ route('audit.index') }}" class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-4 flex flex-wrap gap-3 text-xs">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search action or user..." class="px-3 py-2 rounded-xl border border-slate-300 w-56" data-live-submit>
        <label class="flex items-center gap-2 text-slate-500 font-semibold">From
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-3 py-2 rounded-xl border border-slate-300" onchange="this.form.submit()">
        </label>
        <label class="flex items-center gap-2 text-slate-500 font-semibold">To
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="px-3 py-2 rounded-xl border border-slate-300" onchange="this.form.submit()">
        </label>
        @if (request()->hasAny(['search', 'from_date', 'to_date']))
            <a href="{{ route('audit.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold">Clear</a>
        @endif
    </form>

    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Audit Trail', 'subtitle' => 'Who did what, and when', 'chips' => [['all', 'All'], ['today', 'Today']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($logs as $log)
                @php
                    $pfChange = collect([
                        $log->old_values ? 'Was: ' . collect($log->old_values)->map(fn ($v, $k) => $k . ': ' . (is_bool($v) ? ($v ? 'yes' : 'no') : $v))->implode(', ') : null,
                        $log->new_values ? collect($log->new_values)->map(fn ($v, $k) => $k . ': ' . (is_bool($v) ? ($v ? 'yes' : 'no') : $v))->implode(', ') : null,
                    ])->filter()->implode(' • ');
                    $pfSubtitle = collect([$log->user?->email, $log->created_at->format('d M Y h:i A'), $log->model_type ? class_basename($log->model_type) . ' #' . $log->model_id : '—', $pfChange, 'IP ' . ($log->ip_address ?? '—')])->filter()->implode(' • ');
                @endphp
                <x-mobile-card :title="$log->user?->name ?? 'System'" :subtitle="$pfSubtitle" :amount="$log->action" :pill="$log->model_type ? class_basename($log->model_type) : '—'" pill-type="blue" :status="$log->created_at->isToday() ? 'today' : 'older'" :today="$log->created_at->isToday()"></x-mobile-card>
            @empty
                <div class="pf-empty">No audit entries yet for this selection.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </section>
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-bold">Date &amp; Time</th>
                        <th class="px-4 py-3 font-bold">User</th>
                        <th class="px-4 py-3 font-bold">Action</th>
                        <th class="px-4 py-3 font-bold">Record</th>
                        <th class="px-4 py-3 font-bold">Change</th>
                        <th class="px-4 py-3 font-bold">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('d M Y h:i A') }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-navy-800">{{ $log->user?->name ?? 'System' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $log->user?->email }}</div>
                            </td>
                            <td class="px-4 py-2.5"><span class="px-2 py-1 rounded-lg bg-slate-100 font-semibold text-slate-700">{{ $log->action }}</span></td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $log->model_type ? class_basename($log->model_type) . ' #' . $log->model_id : '—' }}</td>
                            <td class="px-4 py-2.5 text-slate-600">
                                @if ($log->old_values)
                                    <div class="text-[11px] text-slate-400">Was: {{ collect($log->old_values)->map(fn ($v, $k) => $k . ': ' . (is_bool($v) ? ($v ? 'yes' : 'no') : $v))->implode(', ') }}</div>
                                @endif
                                @if ($log->new_values)
                                    <div>{{ collect($log->new_values)->map(fn ($v, $k) => $k . ': ' . (is_bool($v) ? ($v ? 'yes' : 'no') : $v))->implode(', ') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No audit entries yet for this selection.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $logs->links() }}</div>
    </div>

    <script>
        document.querySelectorAll('[data-live-submit]').forEach(function (input) {
            var timer;
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { input.form.submit(); }, 600);
            });
        });
    </script>
@endsection
