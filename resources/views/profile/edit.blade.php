@extends('layouts.dashboard')

@section('title', 'My Profile — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div>
        <h2 class="text-2xl font-extrabold text-navy-800">My Profile &amp; Security</h2>
        <p class="text-xs sm:text-sm text-slate-500">Update your profile photo, contact details, and account password.</p>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 max-w-5xl">
        {{-- Profile Details & Photo --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6">
            <div class="flex items-center gap-4 pb-5 mb-5 border-b border-slate-100">
                @if ($user->profile_photo)
                    <img src="{{ asset($user->profile_photo) }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-2xl object-cover border border-slate-200 shadow-sm">
                @else
                    <div class="w-16 h-16 rounded-2xl bg-navy-800 text-white text-xl font-extrabold flex items-center justify-center">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div>
                    <div class="text-lg font-extrabold text-navy-800">{{ $user->name }}</div>
                    <div class="text-xs text-slate-500">{{ $user->email }}</div>
                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">
                        {{ $user->getRoleNames()->first() ?? 'User' }}
                    </span>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="pf-entry-form space-y-4 text-xs sm:text-sm" data-pf-mode="edit">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Upload Profile Photo</label>
                    <input type="file" name="profile_photo" accept="image/*" class="w-full text-xs text-slate-600">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs shadow-sm">
                    Save Profile Changes
                </button>
            </form>
        </div>

        {{-- Change Password --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-6">
            <h3 class="text-base font-extrabold text-navy-800 mb-4">Change Password</h3>
            <form method="POST" action="{{ route('profile.password') }}" class="pf-entry-form space-y-4 text-xs sm:text-sm" data-pf-mode="edit">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Current Password</label>
                    <input type="password" name="current_password" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">New Password</label>
                    <input type="password" name="password" required placeholder="Minimum 8 characters" class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy-800 mb-1">Confirm New Password</label>
                    <input type="password" name="password_confirmation" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-bold text-xs shadow-sm">
                    Update Password
                </button>
            </form>
        </div>
    </div>
@endsection
