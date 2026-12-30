@extends('layouts.app')

@section('title', 'Register — PSO Petrol Pump & CNG Management System')

@section('content')
    <div class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col lg:flex-row">
        {{-- Left Navy Branding Panel --}}
        <div class="lg:w-5/12 bg-orange-800 text-white p-6 sm:p-8 lg:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -bottom-24 -right-24 w-72 h-72 rounded-full bg-orange-500/15 blur-2xl pointer-events-none"></div>
            <div class="absolute -top-20 -left-20 w-64 h-64 rounded-full bg-blue-500/10 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 flex items-center justify-between">
                @include('partials.logo', ['light' => true])
                <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-300 hover:text-white transition-colors lg:hidden">Home</a>
            </div>

            <div class="relative z-10 my-4 lg:my-0 space-y-3.5">
                <div class="rounded-xl overflow-hidden border border-white/10 shadow-lg hidden sm:block">
                    <img src="{{ asset('images/car-fueling.jpg') }}" alt="Car Refueling at PSO Station" class="w-full h-32 lg:h-36 object-cover">
                </div>

                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-orange-300 text-[11px] font-semibold">
                    <span class="w-2 h-2 rounded-full bg-orange-400"></span>
                    Multi-Tenant SaaS Onboarding
                </span>

                <h1 class="text-2xl sm:text-3xl font-extrabold leading-tight">
                    Register Your <span class="text-orange-400">PSO Account</span>
                </h1>

                <p class="text-slate-300 text-xs sm:text-sm leading-relaxed max-w-md">
                    Launch your Petrol Pump &amp; CNG management portal in seconds—built for single stations and multi-branch networks.
                </p>

                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="p-3 rounded-xl bg-white/5 border border-white/10">
                        <div class="font-bold text-orange-400">Single Pump</div>
                        <div class="text-slate-300 mt-0.5 text-[11px]">Focused single-station control.</div>
                    </div>
                    <div class="p-3 rounded-xl bg-white/5 border border-white/10">
                        <div class="font-bold text-orange-400">Multi-Branch</div>
                        <div class="text-slate-300 mt-0.5 text-[11px]">Consolidated branch reports.</div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 text-[11px] text-slate-400 flex items-center justify-between border-t border-white/10 pt-3">
                <span>PSO Petrol Pump &amp; CNG</span>
                <span class="inline-flex items-center gap-1.5 text-orange-400 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span> System Online
                </span>
            </div>
        </div>

        {{-- Right Registration Form Panel (Zero-Scroll Compact Layout) --}}
        <div class="flex-1 flex items-center justify-center p-5 sm:p-8 bg-surface lg:overflow-hidden">
            <div class="w-full max-w-md">
                <div class="mb-3.5 flex items-center justify-between">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-orange-800 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                        Back to Home
                    </a>
                    <span class="text-xs font-semibold text-orange-600">Free Registration</span>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6">
                    <div class="mb-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-orange-800">Create Account</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Fill in your details to register for PSO ERP.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mb-3 p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.submit') }}" class="space-y-3">
                        @csrf

                        <div>
                            <label for="name" class="block text-[11px] font-bold text-orange-800 uppercase tracking-wide mb-1">Full Name</label>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                required
                                autofocus
                                placeholder="Muhammad Ali"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm text-orange-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 transition-all"
                            >
                        </div>

                        <div>
                            <label for="email" class="block text-[11px] font-bold text-orange-800 uppercase tracking-wide mb-1">Email Address</label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                placeholder="owner@pso-erp.com"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm text-orange-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 transition-all"
                            >
                        </div>

                        <div>
                            <label for="password" class="block text-[11px] font-bold text-orange-800 uppercase tracking-wide mb-1">Password</label>
                            <div class="relative">
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    placeholder="Minimum 8 characters"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm text-orange-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 transition-all pr-16"
                                >
                                <button type="button" onclick="togglePassword('password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400 hover:text-orange-800">
                                    Show
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-[11px] font-bold text-orange-800 uppercase tracking-wide mb-1">Confirm Password</label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                placeholder="Re-enter password"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm text-orange-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-500 transition-all"
                            >
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-sm shadow-lg shadow-orange-500/25 transition-all">
                            Create Account
                        </button>
                    </form>

                    <div class="mt-4 pt-3.5 border-t border-slate-100 text-center text-xs sm:text-sm text-slate-600">
                        Already have an account?
                        <a href="{{ route('login') }}" class="font-bold text-orange-600 hover:text-orange-700">Sign In</a>
                    </div>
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
