<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperAdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_clients' => Tenant::count(),
            'active_clients' => Tenant::where('status', 'active')->count(),
            'suspended_clients' => Tenant::where('status', 'suspended')->count(),
            'single_pump_clients' => Tenant::where('pump_mode', 'single')->count(),
            'multi_pump_clients' => Tenant::where('pump_mode', 'multiple')->count(),
            'total_stations' => Station::count(),
            'total_users' => User::whereNotNull('tenant_id')->count(),
            'total_revenue' => SubscriptionPayment::sum('amount') ?: Subscription::sum('amount'),
        ];

        $expiringSubscriptions = Subscription::with('tenant')
            ->where('billing_type', 'expiring')
            ->where(function ($q) {
                $q->where('status', 'grace_period')
                  ->orWhere('status', 'expired')
                  ->orWhere('expires_at', '<=', now()->addDays(14));
            })
            ->latest()
            ->take(5)
            ->get();

        $tenants = Tenant::with(['latestSubscription', 'stations'])
            ->latest()
            ->take(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'expiringSubscriptions', 'tenants'));
    }

    public function downloadBackup(): StreamedResponse
    {
        $filename = 'pso_erp_backup_' . now()->format('Y-m-d_His') . '.json';

        return response()->streamDownload(function () {
            $payload = [
                'exported_at' => now()->toIso8601String(),
                'tenants' => DB::table('tenants')->get(),
                'stations' => DB::table('stations')->get(),
                'subscriptions' => DB::table('subscriptions')->get(),
                'products' => DB::table('products')->get(),
                'sales' => DB::table('sales')->get(),
                'purchases' => DB::table('purchases')->get(),
                'journal_entries' => DB::table('journal_entries')->get(),
            ];
            echo json_encode($payload, JSON_PRETTY_PRINT);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
