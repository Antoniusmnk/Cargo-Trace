@php
    $unreadCount = Auth::user()->notifications()->unread()->count();
    $recentNotifications = Auth::user()->notifications()->take(5)->get();
@endphp

<details class="relative inline-block text-left">
    <summary class="list-none cursor-pointer focus:outline-none flex items-center">
        <div class="relative p-2 rounded-xl text-slate-300 hover:text-white bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700/60 transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            @if($unreadCount > 0)
                <span class="absolute -top-1 -right-1 px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white animate-pulse">
                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                </span>
            @endif
        </div>
    </summary>

    <div class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl z-50 overflow-hidden divide-y divide-slate-800/80">
        <!-- Header -->
        <div class="p-3.5 bg-slate-950/80 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-white uppercase tracking-wider">Notifikasi</span>
                @if($unreadCount > 0)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                        {{ $unreadCount }} Baru
                    </span>
                @endif
            </div>

            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-[11px] font-semibold text-sky-400 hover:text-sky-300 transition">
                        Tandai Semua Dibaca
                    </button>
                </form>
            @endif
        </div>

        <!-- Notification List -->
        <div class="max-h-80 overflow-y-auto divide-y divide-slate-800/60">
            @forelse($recentNotifications as $notif)
                <div class="p-3.5 hover:bg-slate-800/40 transition {{ $notif->is_read ? 'opacity-70' : 'bg-slate-850' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2">
                            @if(!$notif->is_read)
                                <span class="w-2 h-2 rounded-full bg-rose-400 mt-1 shrink-0 animate-ping"></span>
                            @else
                                <span class="w-2 h-2 rounded-full bg-slate-600 mt-1 shrink-0"></span>
                            @endif
                            <div>
                                <h4 class="text-xs font-bold text-white">{{ $notif->title }}</h4>
                                <p class="text-[11px] text-slate-300 mt-0.5 leading-relaxed">{{ $notif->message }}</p>
                                <span class="text-[10px] text-slate-500 font-mono mt-1 block">
                                    {{ $notif->created_at->diffForHumans() }}
                                </span>
                            </div>
                        </div>

                        @if(!$notif->is_read)
                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                @csrf
                                <button type="submit" 
                                        class="text-[10px] font-semibold text-slate-400 hover:text-white px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 transition"
                                        title="Tandai telah dibaca">
                                    &check;
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-slate-500 text-xs">
                    <svg class="w-6 h-6 mx-auto mb-2 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    Belum ada notifikasi baru.
                </div>
            @endforelse
        </div>
    </div>
</details>
