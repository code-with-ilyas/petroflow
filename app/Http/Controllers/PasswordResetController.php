<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Phase 4 (4.3): forgot-password via Laravel's password broker.
 * Generic response always (no user enumeration), throttled routes.
 */
class PasswordResetController extends Controller
{
    public function showForgot(Request $request): View
    {
        $clientSlug = $request->query('client');
        $brandTenantId = $clientSlug ? \App\Models\Tenant::where('slug', $clientSlug)->value('id') : null;

        return view('auth.forgot-password', compact('brandTenantId'));
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Result intentionally ignored: same message whether or not
        // the email exists, so accounts cannot be enumerated.
        Password::sendResetLink($request->only('email'));

        return back()->with('status',
            'If an account exists for that email, a password reset link has been sent. Please check your inbox.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
            'brandTenantId' => null,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Your password has been reset. Please sign in with your new password.');
        }

        return back()
            ->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new one.'])
            ->onlyInput('email');
    }
}
