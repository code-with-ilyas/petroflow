@extends('layouts.dashboard')

@section('title', 'Backup & Restore — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">Backup &amp; Restore</h2>
        <p class="text-xs sm:text-sm text-slate-500">
            @if ($isSuperAdmin)
                Full database backup of all clients, and restore from a backup file.
            @else
                Download a backup of your own business data.
            @endif
        </p>
    </div>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-2">Download Backup</h3>
            <p class="text-xs text-slate-500 mb-4">
                @if ($isSuperAdmin)
                    Complete backup — every table, every client. Keep this file safe; it contains all business data.
                @else
                    Backup of your stations, stock, sales, purchases, customers and accounts.
                @endif
                A daily automatic backup also runs on the server (last 7 kept).
            </p>
            <a href="{{ route('backup.download') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">
                Download Backup (.json)
            </a>

            @if ($isSuperAdmin && count($serverBackups))
                <section class="pf-mobile" data-pf-list>
                    @include('partials.mobile-list-head', ['title' => 'Server Backups', 'subtitle' => 'Automatic daily backups on the server', 'chips' => [['all', 'All']]])
                    <div class="pf-cards" data-pf-cards>
                        @foreach ($serverBackups as $backup)
                            <x-mobile-card :title="$backup['name']" :subtitle="date('d-m-Y h:i A', $backup['modified'])" :amount="number_format($backup['size'] / 1024, 1) . ' KB'" pill="Backup" pill-type="blue" status="all" :today="date('Y-m-d', $backup['modified']) === now()->toDateString()">
                                <a href="{{ route('backup.server', $backup['name']) }}" class="pf-act pf-act-green">Download</a>
                            </x-mobile-card>
                        @endforeach
                    </div>
                </section>
                <h4 class="text-xs font-extrabold text-navy-800 mt-6 mb-2 uppercase tracking-wide pf-desktop-only">Automatic Server Backups</h4>
                <div class="space-y-1.5 text-xs pf-desktop-only">
                    @foreach ($serverBackups as $backup)
                        <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-surface border border-slate-200/80">
                            <span class="font-semibold text-navy-800 truncate">{{ $backup['name'] }}</span>
                            <span class="text-slate-400 shrink-0">{{ number_format($backup['size'] / 1024, 1) }} KB · {{ date('d-m-Y h:i A', $backup['modified']) }}</span>
                            <a href="{{ route('backup.server', $backup['name']) }}" class="font-bold text-emerald-600 hover:text-emerald-700 shrink-0">Download</a>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $serverBackups->links() }}</div>
            @endif
        </div>

        @if ($isSuperAdmin)
            <div class="bg-white rounded-2xl border border-red-200 card-shadow p-5">
                <h3 class="text-base font-extrabold text-red-700 mb-2">Restore From Backup</h3>
                <p class="text-xs text-slate-500 mb-4">
                    <strong class="text-red-600">Warning:</strong> restore replaces <strong>all current data</strong>
                    with the backup file. A safety backup of the current data is saved on the server first.
                    Type <strong>RESTORE</strong> and enter your password to confirm.
                </p>
                <form method="POST" action="{{ route('backup.restore') }}" enctype="multipart/form-data" class="pf-entry-form space-y-3 text-xs"
                      onsubmit="return confirm('Restore will replace ALL current data. Continue?')" data-pf-mode="create">
                    @csrf
                    <input type="file" name="backup_file" required accept=".json"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    <input type="text" name="confirm_text" required placeholder="Type RESTORE to confirm"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    <input type="password" name="password" required placeholder="Your Super Admin password"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold">
                        Restore Backup
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
