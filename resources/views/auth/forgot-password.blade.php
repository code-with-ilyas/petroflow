@extends('layouts.app')

@php $softwareName = \App\Models\SiteSetting::softwareName($brandTenantId ?? null); @endphp
@section('title', 'Forgot Password — ' . $softwareName)

@section('content')
    <div class="min-h-screen flex items-center justify-center p-5 sm:p-8 bg-surface">
        <div class="w-full max-w-md">
            <div class="mb-4 flex items-center justify-between">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-navy-800 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Back to Sign In
                </a>
                <span class="text-xs font-semibold text-emerald-600">{{ $softwareName }}</span>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 sm:p-7">
                <h2 class="text-2xl font-extrabold text-navy-800">Forgot Password?</h2>
                <p class="mt-1 text-xs sm:text-sm text-slate-500">Enter your email address and we will send you a link to reset your password.</p>

                @if (session('status'))
                    <div class="mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium space-y-0.5">
                        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-3.5">
                    @csrf
                    <div>
                        <label for="email" class="block text-[11px] font-bold text-navy-800 uppercase tracking-wide mb-1">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                            placeholder="admin@pso-erp.com"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-navy-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm shadow-lg shadow-emerald-500/25 transition-all">
                        Send Reset Link
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
