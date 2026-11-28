<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Portal — Cagra</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Styles & Scripts -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        .cargo-grid-pattern {
            background-size: 40px 40px;
            background-image: 
                linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        }
    </style>
</head>
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col relative selection:bg-emerald-500 selection:text-white">

    <!-- Background Accents -->
    <div class="fixed inset-0 cargo-grid-pattern pointer-events-none"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[900px] h-[400px] bg-gradient-to-b from-emerald-600/10 via-sky-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Layout Wrapper Samping (Sidebar + Content) -->
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div id="cagra-main-wrapper" class="flex-1 flex flex-col min-w-0 transition-all duration-300 md:pl-64">
            @include('partials.topbar', ['pageTitle' => 'Client Portal'])

    <!-- Main Content -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Welcome Hero Banner -->
        <div class="rounded-2xl bg-gradient-to-r from-emerald-950/40 via-slate-900 to-sky-950/30 border border-emerald-900/40 p-6 sm:p-8 shadow-xl">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <div class="inline-flex items-center gap-2 text-xs font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full mb-3">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        ROLE: CARGO CUSTOMER / CLIENT
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Client Shipment Portal
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 max-w-3xl leading-relaxed">
                        Portal pelacakan mandiri kargo dan kontainer pengiriman Anda. Pantau linimasa perjalanan secara real-time, estimasi kedatangan (ETA), serta rute pelayaran kapal pada peta interaktif.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <div class="bg-slate-900/80 border border-emerald-800/40 rounded-xl p-4 text-center min-w-[140px]">
                        <span class="block text-xs uppercase tracking-wider text-slate-400 font-semibold">Status Klien</span>
                        <span class="block text-base font-extrabold text-emerald-400 mt-1">VERIFIED</span>
                    </div>
                    <div class="bg-slate-900/80 border border-emerald-800/40 rounded-xl p-4 text-center min-w-[140px]">
                        <span class="block text-xs uppercase tracking-wider text-slate-400 font-semibold">Cakupan Data</span>
                        <span class="block text-base font-extrabold text-white mt-1">OWN CARGO</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metric & Feature Panels -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- Card 1: My Active Cargo -->
            <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-white">Kargo & Kontainer Saya</h3>
                <p class="mt-2 text-xs text-slate-400 leading-relaxed">
                    Daftar pengiriman milik akun Anda dengan isolasi data yang aman (hanya dapat melihat shipment milik sendiri).
                </p>
                <div class="mt-4 pt-4 border-t border-slate-800 flex items-center justify-between text-xs">
                    <span class="text-emerald-300 font-medium">Owner-Scoped Active</span>
                    <a href="{{ route('customer.shipments') }}" class="text-emerald-400 hover:text-emerald-300 font-semibold transition">
                        Buka Daftar Kargo &rarr;
                    </a>
                </div>
            </div>

            <!-- Card 2: Interactive Timeline -->
            <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-white">Timeline & Peta Rute</h3>
                <p class="mt-2 text-xs text-slate-400 leading-relaxed">
                    Visualisasi perjalanan kargo dari pelabuhan asal (Origin) ke pelabuhan tujuan (Destination) via Leaflet.js.
                </p>
                <div class="mt-4 pt-4 border-t border-slate-800 text-xs">
                    <a href="{{ route('customer.shipments') }}" class="text-sky-400 hover:text-sky-300 font-semibold transition">Lihat Peta & Timeline &rarr;</a>
                </div>
            </div>

            <!-- Card 3: ETA & Delivery Status -->
            <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-white">Estimasi Kedatangan (ETA)</h3>
                <p class="mt-2 text-xs text-slate-400 leading-relaxed">
                    Informasi akurat perkiraan waktu tiba di pelabuhan tujuan beserta notifikasi jika terjadi penundaan jadwal kapal.
                </p>
                <div class="mt-4 pt-4 border-t border-slate-800 text-xs">
                    <a href="{{ route('customer.shipments', ['delayed' => '1']) }}" class="text-cyan-400 hover:text-cyan-300 font-semibold transition">Pantau Status & Delay &rarr;</a>
                </div>
            </div>

        </div>

        <!-- Tracking Quick Search Box Placeholder -->
        <div class="mt-8 p-6 rounded-2xl bg-slate-900/50 border border-slate-800">
            <h2 class="text-base font-bold text-white">Lacak Pengiriman Cepat</h2>
            <p class="mt-1 text-xs text-slate-400">Masukkan nomor resi pengiriman atau nomor kontainer untuk melihat status terkini secara langsung.</p>
            
            <form action="{{ route('customer.quick_track') }}" method="GET" class="mt-4 max-w-xl flex gap-2">
                <input type="text" 
                       name="search"
                       required
                       placeholder="Contoh: CT-2026-98765 atau MSCU9876543" 
                       class="flex-1 bg-slate-950/70 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                <button type="submit" 
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs transition cursor-pointer shadow-lg shadow-emerald-600/20 flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>Lacak Kargo</span>
                </button>
            </form>
            <p class="mt-2 text-[11px] text-slate-400">Pencarian terintegrasi otomatis dengan sistem pelacakan kargo Anda.</p>
        </div>

    </main>

            <!-- Footer -->
            <footer class="relative z-10 border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} Cagra Platform &bull; Global Logistics Visibility
            </footer>
        </div>
    </div>

</body>
</html>
