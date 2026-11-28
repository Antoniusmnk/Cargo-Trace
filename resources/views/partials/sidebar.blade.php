<!-- Sidebar Backdrop for Mobile -->
<div id="cagra-sidebar-backdrop" 
     class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm hidden md:hidden transition-opacity" 
     onclick="toggleCagraSidebar()"></div>

<!-- Collapsible Sidebar -->
<aside id="cagra-sidebar" 
       class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 border-r border-slate-800 flex flex-col transition-transform duration-300 ease-in-out shadow-2xl">
    
    <!-- Sidebar Header: Logo Brand & Role Badge -->
    <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800/80">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5">
            @php
                $roleTheme = Auth::user()->isAdmin() ? 'purple' : (Auth::user()->isOperator() ? 'cyan' : 'emerald');
            @endphp
            <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-sky-600 to-cyan-500 flex items-center justify-center shadow-md">
                <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.5 0 2.5 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1" />
                    <path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.15" />
                    <path d="M12 10V4" />
                    <path d="m8 7 4-3 4 3" />
                </svg>
            </div>
            <span class="text-base font-extrabold tracking-tight text-white">Ca<span class="text-{{ $roleTheme }}-400">gra</span></span>
        </a>

        <!-- Mobile Close Button -->
        <button type="button" onclick="toggleCagraSidebar()" class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Role Indicator Strip -->
    <div class="px-5 py-2.5 bg-slate-950/50 border-b border-slate-800/60 flex items-center justify-between text-[11px]">
        <span class="text-slate-400 font-semibold uppercase tracking-wider">Peran Aktif</span>
        <span class="font-bold text-{{ $roleTheme }}-400">
            {{ strtoupper(Auth::user()->role) }}
        </span>
    </div>

    <!-- Clean Typography Menu (Tanpa Icon) -->
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
            Navigasi Utama
        </div>

        @if(Auth::user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('admin.dashboard') ? 'bg-purple-500/15 text-purple-300 font-bold border-l-2 border-purple-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Dashboard Admin
            </a>
            <a href="{{ route('admin.shipments') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('admin.shipments') ? 'bg-purple-500/15 text-purple-300 font-bold border-l-2 border-purple-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Data Shipments
            </a>
            <a href="{{ route('admin.carriers') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('admin.carriers') ? 'bg-purple-500/15 text-purple-300 font-bold border-l-2 border-purple-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Master Carriers
            </a>
            <a href="{{ route('admin.locations') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('admin.locations') ? 'bg-purple-500/15 text-purple-300 font-bold border-l-2 border-purple-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Master Locations
            </a>
            <a href="{{ route('exceptions.index') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('exceptions.*') ? 'bg-purple-500/15 text-purple-300 font-bold border-l-2 border-purple-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Exception Center
            </a>
            <a href="{{ route('fleet-map.index') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('fleet-map.*') ? 'bg-purple-500/15 text-purple-300 font-bold border-l-2 border-purple-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Global Fleet Map
            </a>
            <a href="{{ route('admin.audit-logs') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('admin.audit-logs') ? 'bg-purple-500/15 text-purple-300 font-bold border-l-2 border-purple-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Audit Logs
            </a>

            <div class="pt-4 px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                Pintas
            </div>
            <a href="{{ route('operator.dashboard') }}" 
               class="block px-3 py-2 text-xs rounded-lg text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium transition">
                Workspace Operator &rarr;
            </a>

        @elseif(Auth::user()->isOperator())
            <a href="{{ route('operator.dashboard') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('operator.dashboard') ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Workspace Operator
            </a>
            <a href="{{ route('operator.shipments') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('operator.shipments') ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Data Shipments
            </a>
            <a href="{{ route('operator.carriers') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('operator.carriers') ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Master Carriers
            </a>
            <a href="{{ route('operator.locations') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('operator.locations') ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Master Locations
            </a>
            <a href="{{ route('exceptions.index') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('exceptions.*') ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Exception Center
            </a>
            <a href="{{ route('fleet-map.index') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('fleet-map.*') ? 'bg-cyan-500/15 text-cyan-300 font-bold border-l-2 border-cyan-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Global Fleet Map
            </a>

        @else
            <a href="{{ route('customer.dashboard') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('customer.dashboard') ? 'bg-emerald-500/15 text-emerald-300 font-bold border-l-2 border-emerald-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Client Portal
            </a>
            <a href="{{ route('customer.shipments') }}" 
               class="block px-3 py-2 text-xs rounded-lg transition {{ request()->routeIs('customer.shipments') ? 'bg-emerald-500/15 text-emerald-300 font-bold border-l-2 border-emerald-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 font-medium' }}">
                Kargo & Kontainer Saya
            </a>
        @endif
    </nav>

    <!-- Sidebar Footer: Profile & Logout -->
    <div class="p-4 border-t border-slate-800 bg-slate-950/60">
        <div class="mb-3">
            <span class="block text-xs font-bold text-white truncate">{{ Auth::user()->name }}</span>
            <span class="block text-[10px] text-slate-400 truncate">{{ Auth::user()->email }}</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" 
                    class="w-full text-left px-3 py-2 text-xs font-semibold rounded-lg text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition cursor-pointer">
                Keluar dari Akun
            </button>
        </form>
    </div>
</aside>
