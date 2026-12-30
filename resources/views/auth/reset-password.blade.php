@extends('layouts.app')

@php $softwareName = \App\Models\SiteSetting::softwareName($brandTenantId ?? null); @endphp
@section('title', 'Reset Password — ' . $softwareName)

@section('content')
    <div class="min-h-screen flex items-center justify-center p-5 sm:p-8 bg-surface">
        <div class="w-full max-w-md">
            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 sm:p-7">
                <h2 class="text-2xl font-extrabold text-orange-800">Reset Password</h2>
                <p class="mt-1 text-xs sm:text-sm text-slate-500">Choose a new password for your account.</p>

                @if ($errors->any())
                    <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium space-y-0.5">
                        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-3.5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div>
                        <label for="email" class="block text-[11px] font-bold text-orange-800 uppercase tracking-wide mb-1">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-orange-800 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 transition-all">
                    </div>
                    <div>
                        <label for="password" class="block text-[11px] font-bold text-orange-800 uppercase tracking-wide mb-1">New Password</label>
                        <input id="password" type="password" name="password" required placeholder="••••••••"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-orange-800 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 transition-all">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-bold text-orange-800 uppercase tracking-wide mb-1">Confirm New Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required placeholder="••••••••"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-orange-800 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 transition-all">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-sm shadow-lg shadow-orange-500/25 transition-all">
                        Reset Password
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
