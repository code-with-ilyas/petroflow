@extends('layouts.app')

@php $loginSoftwareName = \App\Models\SiteSetting::softwareName(); @endphp
@section('title', 'Sign In — ' . $loginSoftwareName)

@section('content')
    <style>
        /* Mobile/inspect only: DigiKhata strong orange login, direct show, scroll nahi. Laptop purana navy/green. */
        @media (max-width: 1023px) {
            .bg-emerald-500 { background:linear-gradient(135deg,#ff7a00,#e63e00) !important; box-shadow:0 10px 25px rgba(255,77,0,.35) !important; }
            .text-navy-800 { color:#bf360c !important; }
            .text-emerald-600 { color:#e64a19 !important; }
            input:focus { border-color:#ff5722 !important; box-shadow:0 0 0 3px rgba(255,87,34,.25) !important; }
        }
    </style>

    <div class="h-[100dvh] overflow-hidden lg:h-screen lg:overflow-hidden flex flex-col lg:flex-row">
        {{-- Left Navy Branding Panel --}}
        <div class="hidden lg:flex lg:w-5/12 bg-navy-800 text-white p-6 sm:p-8 lg:p-10 flex-col justify-between relative overflow-hidden">
            <div class="absolute -bottom-24 -right-24 w-72 h-72 rounded-full bg-emerald-500/15 blur-2xl pointer-events-none"></div>
            <div class="absolute -top-20 -left-20 w-64 h-64 rounded-full bg-blue-500/10 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 flex items-center justify-between">
                @include('partials.logo', ['light' => true])
                <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-300 hover:text-white transition-colors lg:hidden">Home</a>
            </div>

            <div class="relative z-10 my-5 lg:my-0 space-y-4">
                <div class="rounded-xl overflow-hidden border border-white/10 shadow-lg hidden sm:block">
                    <img src="{{ asset('images/hero-station.jpg') }}" alt="PSO Petrol Station" class="w-full h-36 lg:h-40 object-cover">
                </div>

                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-emerald-300 text-[11px] font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    {{ \App\Models\SiteSetting::footerTagline() }}
                </span>

                <h1 class="text-2xl sm:text-3xl font-extrabold leading-tight">
                    Sign In to <span class="text-emerald-400">{{ $loginSoftwareName }}</span>
                </h1>

                <p class="text-slate-300 text-xs sm:text-sm leading-relaxed max-w-md">
                    Access your station dashboard for live fuel sales, nozzle meter readings, tank dip stock, and daily shift closings.
                </p>

                <div class="grid grid-cols-2 gap-2.5 pt-1 text-xs text-slate-200">
                    <div class="flex items-center gap-2 bg-white/5 border border-white/10 rounded-lg px-3 py-2">
                        <span class="text-emerald-400 font-bold">✓</span> Multi-Branch Ready
                    </div>
                    <div class="flex items-center gap-2 bg-white/5 border border-white/10 rounded-lg px-3 py-2">
                        <span class="text-emerald-400 font-bold">✓</span> Double-Entry Ledger
                    </div>
                </div>
            </div>

            <div class="relative z-10 text-[11px] text-slate-400 flex items-center justify-between border-t border-white/10 pt-3">
                <span>{{ $loginSoftwareName }}</span>
                <span class="inline-flex items-center gap-1.5 text-emerald-400 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> System Online
                </span>
            </div>
        </div>

        {{-- Right Login Form Panel --}}
        <div class="flex-1 flex items-center justify-center p-4 sm:p-8 bg-[#fff8f2] lg:bg-surface overflow-hidden">
            <div class="w-full max-w-md">
                <div class="lg:hidden mb-4 rounded-3xl bg-gradient-to-br from-[#ff7a00] to-[#e63e00] text-white px-5 py-4 shadow-lg shadow-orange-500/30">
                    <div class="text-lg font-extrabold leading-tight">{{ $loginSoftwareName }}</div>
                    <div class="text-xs font-semibold text-orange-100">Roz ka hisaab, ek tap par</div>
                </div>

                <div class="mb-4 flex items-center justify-between">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-navy-800 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                        Back to Home
                    </a>
                    <span class="text-xs font-semibold text-emerald-600">Secure Station Portal</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6 sm:p-7">
                    <div class="mb-5">
                        <h2 class="text-2xl font-extrabold text-navy-800">Welcome Back</h2>
                        <p class="mt-1 text-xs sm:text-sm text-slate-500">Enter your credentials to continue to your dashboard.</p>
                    </div>

                    @if (session('status'))
                        <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.submit') }}" class="space-y-3.5">
                        @csrf

                        <div>
                            <label for="email" class="block text-[11px] font-bold text-navy-800 uppercase tracking-wide mb-1">Email Address</label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                placeholder="admin@pso-erp.com"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-navy-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all"
                            >
                        </div>

                        <div>
                            <label for="password" class="block text-[11px] font-bold text-navy-800 uppercase tracking-wide mb-1">Password</label>
                            <div class="relative">
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    placeholder="••••••••"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-navy-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all pr-16"
                                >
                                <button type="button" onclick="togglePassword('password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400 hover:text-navy-800">
                                    Show
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-0.5">
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                                <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-500 focus:ring-emerald-500">
                                Keep me signed in
                            </label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">Forgot password?</a>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm shadow-lg shadow-emerald-500/25 transition-all">
                            Sign In
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
            btn.textContent = 'Hide';
        } else {
            input.type = 'password';
            btn.textContent = 'Show';
        }
    }
</script>
@endpush
