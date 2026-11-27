<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Operator Workspace — CargoTrace</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col relative selection:bg-cyan-500 selection:text-white">

    <!-- Background Accents -->
    <div class="fixed inset-0 cargo-grid-pattern pointer-events-none"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[900px] h-[400px] bg-gradient-to-b from-cyan-600/10 via-sky-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Top Navigation -->
    <nav class="relative z-20 border-b border-slate-800/80 bg-slate-900/80 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand -->
                <div class="flex items-center gap-3">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-tr from-cyan-600 to-sky-500 flex items-center justify-center shadow-md shadow-cyan-500/20">
                            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.5 0 2.5 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1" />
                                <path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.15" />
                                <path d="M12 10V4" />
                                <path d="m8 7 4-3 4 3" />
                                <rect x="7" y="11" width="4" height="3" rx="0.5" />
                                <rect x="13" y="11" width="4" height="3" rx="0.5" />
                            </svg>
                        </div>
                        <span class="text-lg font-extrabold tracking-tight text-white">Cargo<span class="text-cyan-400">Trace</span></span>
                    </a>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-cyan-500/10 text-cyan-300 border border-cyan-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
                        Operator Area
                    </span>

                    <div class="hidden lg:flex items-center gap-2 ml-2 text-xs font-semibold">
                        <a href="{{ route('operator.shipments') }}" class="px-3 py-1 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                            Data Shipments
                        </a>
                        <a href="{{ route('operator.carriers') }}" class="px-3 py-1 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                            Master Carriers
                        </a>
                        <a href="{{ route('operator.locations') }}" class="px-3 py-1 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                            Master Locations
                        </a>
                        <a href="{{ route('exceptions.index') }}" class="px-3 py-1 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                            Exception Center
                        </a>
                        <a href="{{ route('fleet-map.index') }}" class="px-3 py-1 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                            Fleet Map
                        </a>
                    </div>
                </div>

                <!-- Navigation & User actions -->
                <div class="flex items-center gap-3">
                    @include('partials.notification-bell')

                    <div class="hidden sm:flex flex-col text-right">
                        <span class="text-sm font-bold text-white">{{ Auth::user()->name }}</span>
                        <span class="text-xs text-cyan-300">{{ Auth::user()->email }}</span>
                    </div>

                    <!-- Logout Button Form -->
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" 
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition cursor-pointer"
                                title="Keluar dari akun">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        
        <!-- Welcome Hero Banner -->
        <div class="rounded-2xl bg-gradient-to-r from-cyan-950/40 via-slate-900 to-sky-950/30 border border-cyan-900/40 p-6 sm:p-8 shadow-xl">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <div class="inline-flex items-center gap-2 text-xs font-bold text-cyan-400 bg-cyan-500/10 border border-cyan-500/20 px-3 py-1 rounded-full mb-3">
                        <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                        ROLE: LOGISTICS OPERATOR
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        Logistics Operations Workspace
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 max-w-3xl leading-relaxed">
                        Workspace terpusat untuk memantau performa pengiriman kargo maritim, distribusi status kontainer aktual, volume armada maskapai, serta investigasi insiden penundaan logistik secara real-time.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <div class="bg-slate-900/80 border border-cyan-800/40 rounded-xl p-4 text-center min-w-[130px]">
                        <span class="block text-xs uppercase tracking-wider text-slate-400 font-semibold">Tugas Operasional</span>
                        <span class="block text-base font-extrabold text-cyan-400 mt-1">READY</span>
                    </div>
                    <div class="bg-slate-900/80 border border-cyan-800/40 rounded-xl p-4 text-center min-w-[130px]">
                        <span class="block text-xs uppercase tracking-wider text-slate-400 font-semibold">Otorisasi</span>
                        <span class="block text-base font-extrabold text-white mt-1">DISPATCHER</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6 Live Operational Metric Cards -->
        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    Ringkasan Metrik Operasional Aktual
                </h2>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-800 text-slate-400 border border-slate-700">
                    Live Data
                </span>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <!-- Card 1: Total Shipments -->
                <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 backdrop-blur-sm hover:border-cyan-500/40 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Total Shipments</span>
                        <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white mt-2">{{ $metrics['total_shipments'] }}</div>
                    <p class="text-xs text-slate-400 mt-1">Seluruh muatan</p>
                </div>

                <!-- Card 2: In Transit -->
                <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 backdrop-blur-sm hover:border-sky-500/40 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">In Transit</span>
                        <span class="w-2 h-2 rounded-full bg-sky-400 animate-pulse"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-sky-400 mt-2">{{ $metrics['in_transit'] }}</div>
                    <p class="text-xs text-slate-400 mt-1">Dalam pelayaran</p>
                </div>

                <!-- Card 3: Delivered -->
                <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 backdrop-blur-sm hover:border-emerald-500/40 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Delivered</span>
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-emerald-400 mt-2">{{ $metrics['delivered'] }}</div>
                    <p class="text-xs text-slate-400 mt-1">Tiba di tujuan</p>
                </div>

                <!-- Card 4: Delayed Alerts -->
                <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 backdrop-blur-sm hover:border-amber-500/40 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Delayed Alerts</span>
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-amber-400 mt-2">{{ $metrics['delayed'] }}</div>
                    <p class="text-xs text-amber-300/80 mt-1">Terlambat dari ETA</p>
                </div>

                <!-- Card 5: Open Exceptions -->
                <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 backdrop-blur-sm hover:border-rose-500/40 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Open Exceptions</span>
                        <span class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-rose-400 mt-2">{{ $metrics['open_exceptions'] }}</div>
                    <p class="text-xs text-rose-300/80 mt-1">Kendala aktif</p>
                </div>

                <!-- Card 6: On-Time Rate -->
                <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 backdrop-blur-sm hover:border-teal-500/40 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">On-Time Rate</span>
                        <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-teal-400 mt-2">{{ $metrics['on_time_rate'] }}%</div>
                    <p class="text-xs text-slate-400 mt-1">Ketepatan waktu</p>
                </div>
            </div>
        </div>

        <!-- 2-Column Visual Charts Section (Chart.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Left Chart: Status Distribution Doughnut Chart -->
            <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg backdrop-blur-sm flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                            Distribusi Status Siklus Hidup
                        </h3>
                        <p class="text-xs text-slate-400 mt-1">
                            Proporsi muatan kargo pada 5 status alur linear State Machine.
                        </p>
                    </div>
                    <span class="text-xs text-slate-500 font-mono">Doughnut</span>
                </div>
                <div class="relative flex-1 flex items-center justify-center min-h-[280px]">
                    <canvas id="statusDistributionChart" class="max-h-72"></canvas>
                </div>
            </div>

            <!-- Right Chart: Shipments by Carrier Bar Chart -->
            <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg backdrop-blur-sm flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-sky-400"></span>
                            Volume Kargo per Maskapai Pelayaran
                        </h3>
                        <p class="text-xs text-slate-400 mt-1">
                            Distribusi beban volume pengiriman antar carrier logistik maritim.
                        </p>
                    </div>
                    <span class="text-xs text-slate-500 font-mono">Bar Chart</span>
                </div>
                <div class="relative flex-1 flex items-center justify-center min-h-[280px]">
                    <canvas id="carrierVolumeChart" class="max-h-72 w-full"></canvas>
                </div>
            </div>
        </div>

        <!-- Urgent Attention Feed (Delayed or Disrupted Shipments) -->
        <div class="rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg overflow-hidden backdrop-blur-sm">
            <div class="p-6 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                        Feed Perhatian Mendesak (Urgent Attention Feed)
                    </h3>
                    <p class="mt-1 text-xs text-slate-400">
                        Kargo yang mengalami keterlambatan jadwal berlayar atau memiliki exception aktif yang membutuhkan penanganan.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('exceptions.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 transition">
                        <span>Exception Center &rarr;</span>
                    </a>
                    <a href="{{ route('fleet-map.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-cyan-300 bg-cyan-500/10 hover:bg-cyan-500/20 border border-cyan-500/30 transition">
                        <span>Fleet Map &rarr;</span>
                    </a>
                </div>
            </div>

            @if($urgentShipments->isEmpty())
                <div class="p-8 text-center text-slate-400">
                    <div class="w-12 h-12 mx-auto rounded-full bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-200">Semua Pengiriman Berjalan Normal</p>
                    <p class="text-xs text-slate-500 mt-1">Tidak ada kargo yang terdeteksi terlambat atau mengalami kendala terbuka saat ini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-300">
                        <thead class="bg-slate-950/60 uppercase font-semibold text-slate-400 border-b border-slate-800">
                            <tr>
                                <th class="px-6 py-3.5">Nomor Resi / Kargo</th>
                                <th class="px-6 py-3.5">Maskapai Carrier</th>
                                <th class="px-6 py-3.5">Rute Pelabuhan</th>
                                <th class="px-6 py-3.5">Status & Indikator Keterlambatan</th>
                                <th class="px-6 py-3.5 text-right">Aksi Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @foreach($urgentShipments as $urgent)
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="px-6 py-4 font-mono font-bold text-white whitespace-nowrap">
                                        {{ $urgent->shipment_number }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-semibold text-slate-200">{{ $urgent->carrier->name ?? '-' }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5 font-medium">
                                            <span>{{ $urgent->origin->name ?? '-' }}</span>
                                            <span class="text-slate-500">&rarr;</span>
                                            <span class="text-slate-200">{{ $urgent->destination->name ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($urgent->is_delayed)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-300 border border-amber-500/30">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                                    DELAYED: {{ $urgent->delay_severity ?? 'MEDIUM' }} (+{{ $urgent->delay_hours ?? 0 }}h)
                                                </span>
                                            @endif

                                            @if($urgent->openExceptions->isNotEmpty())
                                                @foreach($urgent->openExceptions as $exc)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-500/10 text-rose-300 border border-rose-500/30" title="{{ $exc->description }}">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                                                        {{ $exc->exception_type }} ({{ $exc->severity }})
                                                    </span>
                                                @endforeach
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('shipments.tracking.show', $urgent) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-cyan-400 hover:text-cyan-300 transition">
                                            <span>Buka Tracking</span>
                                            <span>&rarr;</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Metric & Operational Feature Panels -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Card 1: Shipment Lifecycle -->
            <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-white">Siklus Hidup Shipment</h3>
                <p class="mt-2 text-xs text-slate-400 leading-relaxed">
                    Pengendalian alur status baku: <span class="font-mono text-cyan-300">CREATED &rarr; BOOKED &rarr; PICKED_UP &rarr; IN_TRANSIT &rarr; DELIVERED</span>.
                </p>
                <div class="mt-4 pt-4 border-t border-slate-800 flex items-center justify-between text-xs">
                    <span class="text-cyan-300 font-medium">CRUD & State Machine Active</span>
                    <a href="{{ route('operator.shipments') }}" class="text-cyan-400 hover:text-cyan-300 font-semibold transition">
                        Kelola Shipments &rarr;
                    </a>
                </div>
            </div>

            <!-- Card 2: Tracking Event Dispatcher -->
            <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-white">Pencatatan Tracking Event</h3>
                <p class="mt-2 text-xs text-slate-400 leading-relaxed">
                    Pencatatan milestone historis kontainer kargo dengan verifikasi urutan waktu (timestamp) dan koordinat GPS pelabuhan.
                </p>
                <div class="mt-4 pt-4 border-t border-slate-800 flex items-center justify-between text-xs">
                    <span class="text-sky-300 font-medium">State Machine Ready</span>
                    <a href="{{ route('fleet-map.index') }}" class="text-sky-400 hover:text-sky-300 font-semibold transition">
                        Buka Fleet Map &rarr;
                    </a>
                </div>
            </div>

            <!-- Card 3: Exception & Delay Resolution -->
            <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-white">Resolusi Exception & Delay</h3>
                <p class="mt-2 text-xs text-slate-400 leading-relaxed">
                    Investigasi kendala operasional: <span class="font-mono text-amber-300">CUSTOMS_HOLD, PORT_CONGESTION, WEATHER_DELAY</span>.
                </p>
                <div class="mt-4 pt-4 border-t border-slate-800 flex items-center justify-between text-xs">
                    <span class="text-amber-300 font-medium">Thresholds Active</span>
                    <a href="{{ route('exceptions.index') }}" class="text-amber-400 hover:text-amber-300 font-semibold transition">
                        Buka Exception Center &rarr;
                    </a>
                </div>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="relative z-10 border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} CargoTrace Platform &bull; Logistics Operations Workspace
    </footer>

    <!-- Chart.js Initialization Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Status Distribution Doughnut Chart
            const statusData = @json($statusDistribution);
            const ctxStatus = document.getElementById('statusDistributionChart');
            if (ctxStatus && statusData) {
                new Chart(ctxStatus, {
                    type: 'doughnut',
                    data: {
                        labels: statusData.labels,
                        datasets: [{
                            data: statusData.data,
                            backgroundColor: statusData.colors || ['#64748b', '#38bdf8', '#818cf8', '#f59e0b', '#10b981'],
                            borderWidth: 2,
                            borderColor: '#0f172a'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: '#94a3b8',
                                    font: { family: "'Plus Jakarta Sans', sans-serif", size: 12 },
                                    padding: 14,
                                    usePointStyle: true
                                }
                            },
                            tooltip: {
                                backgroundColor: '#1e293b',
                                titleColor: '#f8fafc',
                                bodyColor: '#cbd5e1',
                                borderColor: '#334155',
                                borderWidth: 1,
                                padding: 10
                            }
                        },
                        cutout: '65%'
                    }
                });
            }

            // Shipments by Carrier Bar Chart
            const carrierData = @json($carrierData);
            const ctxCarrier = document.getElementById('carrierVolumeChart');
            if (ctxCarrier && carrierData) {
                new Chart(ctxCarrier, {
                    type: 'bar',
                    data: {
                        labels: carrierData.labels,
                        datasets: [{
                            label: 'Jumlah Kontainer',
                            data: carrierData.data,
                            backgroundColor: '#0284c7',
                            hoverBackgroundColor: '#38bdf8',
                            borderRadius: 8,
                            borderSkipped: false
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1,
                                    color: '#94a3b8',
                                    font: { family: "'Plus Jakarta Sans', sans-serif" }
                                },
                                grid: {
                                    color: 'rgba(255, 255, 255, 0.05)'
                                }
                            },
                            x: {
                                ticks: {
                                    color: '#94a3b8',
                                    font: { family: "'Plus Jakarta Sans', sans-serif" }
                                },
                                grid: {
                                    display: false
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: '#1e293b',
                                titleColor: '#f8fafc',
                                bodyColor: '#cbd5e1',
                                borderColor: '#334155',
                                borderWidth: 1,
                                padding: 10
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
