<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Phase 4 (4.4): Backup & Restore page.
 * Super Admin: full-database backup download + restore.
 * Business Owner (backup.manage): own-tenant backup download.
 * Full restore is Super Admin only because one database holds all
 * tenants — an owner restoring would overwrite other clients.
 */
class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly AuditService $audit,
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can('backup.manage'), 403);
        $allBackups = $request->user()->isSuperAdmin() ? $this->backups->listBackups() : [];
        $page = max(1, (int) $request->input('backups_page', 1));
        $serverBackups = new LengthAwarePaginator(
            array_slice($allBackups, ($page - 1) * 100, 100),
            count($allBackups),
            100,
            $page,
            ['path' => $request->url(), 'pageName' => 'backups_page']
        );

        return view('backup.index', [
            'isSuperAdmin' => $request->user()->isSuperAdmin(),
            'serverBackups' => $serverBackups,
        ]);
    }

    public function download(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->can('backup.manage'), 403);
        $user = $request->user();
        $payload = $user->isSuperAdmin()
            ? $this->backups->fullPayload()
            : $this->backups->tenantPayload($user->tenant_id);

        $filename = 'petroflow_backup_' . ($user->isSuperAdmin() ? 'full' : 'tenant' . $user->tenant_id)
            . '_' . now()->format('Y-m-d_His') . '.json';

        $this->audit->log($request, 'backup.downloaded', $user, null, ['scope' => $payload['scope']]);

        return response(json_encode($payload, JSON_PRETTY_PRINT), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function downloadServerBackup(Request $request, string $name): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $path = $this->backups->directory() . DIRECTORY_SEPARATOR . basename($name);
        abort_unless(is_file($path), 404);

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . basename($name) . '"',
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'],
            'confirm_text' => ['required', 'in:RESTORE'],
            'password' => ['required', 'string'],
        ], [
            'confirm_text.in' => 'Type RESTORE exactly to confirm.',
        ]);

        if (! Hash::check($request->input('password'), $request->user()->password)) {
            return back()->withErrors(['password' => 'Your password is incorrect. Restore cancelled.']);
        }

        $payload = json_decode(file_get_contents($request->file('backup_file')->getRealPath()), true);
        if (! is_array($payload)) {
            return back()->withErrors(['backup_file' => 'This file is not a valid backup (JSON expected).']);
        }

        try {
            $safetyPath = $this->backups->restoreFull($payload);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['backup_file' => $e->getMessage()]);
        }

        return redirect()->route('admin.dashboard')->with('status',
            'Backup restored successfully. A safety backup of the previous data was saved as '
            . basename($safetyPath) . ' on the server.');
    }
}
