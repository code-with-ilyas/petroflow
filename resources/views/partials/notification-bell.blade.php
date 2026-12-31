{{-- Phase 4 (4.6): notification bell — badge only when unread exist --}}
@php
    $bellNotifications = \App\Models\UserNotification::where('user_id', auth()->id())
        ->latest()->take(5)->get();
    $bellUnread = \App\Models\UserNotification::where('user_id', auth()->id())->whereNull('read_at')->count();
@endphp
<div class="relative" id="notificationBellWrapper">
    <button type="button" onclick="document.getElementById('notificationBellMenu').classList.toggle('hidden')"
        class="relative p-2 rounded-xl hover:bg-surface border border-transparent hover:border-slate-200/80 transition-all" aria-label="Notifications">
        <svg class="w-5 h-5 text-navy-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if ($bellUnread > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-extrabold flex items-center justify-center">{{ $bellUnread > 9 ? '9+' : $bellUnread }}</span>
        @endif
    </button>

    <div id="notificationBellMenu" class="hidden absolute right-0 mt-2 w-80 max-w-[85vw] bg-white rounded-2xl border border-slate-200 shadow-xl py-2 z-50 max-lg:fixed max-lg:left-3 max-lg:right-3 max-lg:top-16 max-lg:w-auto max-lg:max-w-none max-lg:rounded-[1.75rem]">
        <div class="px-4 py-2 flex items-center justify-between border-b border-slate-100">
            <span class="text-sm font-extrabold text-navy-800">Notifications</span>
            <button type="button" onclick="document.getElementById('notificationBellMenu').classList.add('hidden')" aria-label="Close notifications" class="w-8 h-8 rounded-full bg-orange-50 text-[#e63e00] font-extrabold flex items-center justify-center shrink-0">×</button>
            @if ($bellUnread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-[11px] font-bold text-emerald-600 hover:text-emerald-700">Mark all read</button>
                </form>
            @endif
        </div>
        <div class="max-h-80 overflow-y-auto">
            @forelse ($bellNotifications as $notification)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2.5 hover:bg-surface {{ $notification->read_at ? 'opacity-60' : '' }}">
                        <div class="flex items-start gap-2">
                            @if (! $notification->read_at)
                                <span class="mt-1.5 w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            @else
                                <span class="mt-1.5 w-2 h-2 shrink-0"></span>
                            @endif
                            <span class="min-w-0">
                                <span class="block text-xs font-bold text-navy-800">{{ $notification->title }}</span>
                                <span class="block text-[11px] text-slate-500 leading-snug">{{ $notification->message }}</span>
                                <span class="block text-[10px] text-slate-400 mt-0.5">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </div>
                    </button>
                </form>
            @empty
                <div class="px-4 py-6 text-center text-xs text-slate-400">No notifications. All clear.</div>
            @endforelse
        </div>
    </div>
</div>
