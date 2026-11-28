<!-- Topbar Header -->
<header class="sticky top-0 z-30 h-16 bg-slate-900/80 backdrop-blur-md border-b border-slate-800/80 px-4 sm:px-6 flex items-center justify-between">
    <div class="flex items-center gap-3">
        <!-- Toggle Sidebar Button -->
        <button type="button" 
                onclick="toggleCagraSidebar()" 
                class="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700/60 transition cursor-pointer"
                title="Buka / Tutup Sidebar">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider">
            {{ $pageTitle ?? 'Cagra Operations' }}
        </span>
    </div>

    <div class="flex items-center gap-4">
        @include('partials.notification-bell')
        <div class="hidden sm:block text-right">
            <span class="block text-xs font-bold text-white">{{ Auth::user()->name }}</span>
            <span class="block text-[10px] text-slate-400">{{ strtoupper(Auth::user()->role) }}</span>
        </div>
    </div>
</header>

<!-- Global Script Toggle & LocalStorage Persistence -->
<script>
    function toggleCagraSidebar() {
        const sidebar = document.getElementById('cagra-sidebar');
        const mainWrapper = document.getElementById('cagra-main-wrapper');
        const backdrop = document.getElementById('cagra-sidebar-backdrop');
        if (!sidebar || !mainWrapper) return;

        const isClosed = sidebar.classList.contains('-translate-x-full');

        if (isClosed) {
            // Buka sidebar
            sidebar.classList.remove('-translate-x-full');
            if (window.innerWidth >= 768) {
                mainWrapper.classList.add('md:pl-64');
            } else {
                if (backdrop) backdrop.classList.remove('hidden');
            }
            localStorage.setItem('cagra_sidebar_open', 'true');
        } else {
            // Tutup sidebar (memberikan keleluasaan penuh pada konten)
            sidebar.classList.add('-translate-x-full');
            if (window.innerWidth >= 768) {
                mainWrapper.classList.remove('md:pl-64');
            } else {
                if (backdrop) backdrop.classList.add('hidden');
            }
            localStorage.setItem('cagra_sidebar_open', 'false');
        }

        // Trigger resize event agar peta Leaflet dan grafik Chart.js otomatis menyesuaikan lebar canvas
        setTimeout(() => { window.dispatchEvent(new Event('resize')); }, 320);
    }

    // Auto-apply posisi sidebar dari localStorage saat halaman pertama dimuat
    (function() {
        if (localStorage.getItem('cagra_sidebar_open') === 'false' && window.innerWidth >= 768) {
            const sidebar = document.getElementById('cagra-sidebar');
            const mainWrapper = document.getElementById('cagra-main-wrapper');
            if (sidebar && mainWrapper) {
                sidebar.classList.add('-translate-x-full');
                mainWrapper.classList.remove('md:pl-64');
            }
        }
    })();
</script>
