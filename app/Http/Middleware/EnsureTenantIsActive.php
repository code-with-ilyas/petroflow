<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    /**
     * Block suspended tenants or expired subscriptions past the 7-day grace period.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            return redirect()->route('login')
                ->withErrors(['email' => 'Your user account has been deactivated. Contact your administrator.']);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $tenant = $user->tenant;

        if (! $tenant || ! $tenant->isActive()) {
            abort(403, 'Your company account is currently suspended. Please contact Super Admin.');
        }

        if (! $tenant->hasValidSubscription()) {
            abort(403, 'Your SaaS subscription has expired beyond the 7-day grace period. Please contact Super Admin to renew.');
        }

        return $next($request);
    }
}
