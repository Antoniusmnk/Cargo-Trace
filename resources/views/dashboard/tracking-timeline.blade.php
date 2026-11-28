<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tracking Timeline #{{ $shipment->shipment_number }} — Cagra</title>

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

    <!-- Leaflet.js Interactive Map Assets -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        .cargo-grid-pattern {
            background-size: 40px 40px;
            background-image: 
                linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        }
        .leaflet-popup-content-wrapper {
            background-color: #0f172a !important;
            color: #f1f5f9 !important;
            border: 1px solid #334155;
            border-radius: 0.75rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
        }
        .leaflet-popup-tip {
            background-color: #0f172a !important;
        }
        .leaflet-container {
            background-color: #020617 !important;
            font-family: inherit;
        }
    </style>
</head>
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col relative selection:bg-sky-500 selection:text-white">

    <!-- Background Accents -->
    <div class="fixed inset-0 cargo-grid-pattern pointer-events-none"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[900px] h-[400px] bg-gradient-to-b from-sky-600/10 via-indigo-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Top Navigation -->
    <nav class="relative z-20 border-b border-slate-800/80 bg-slate-900/80 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand & Navigation Links -->
                <div class="flex items-center gap-6">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-tr from-sky-600 to-indigo-500 flex items-center justify-center shadow-md shadow-sky-500/20">
                            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.5 0 2.5 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1" />
                                <path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.15" />
                                <path d="M12 10V4" />
                                <path d="m8 7 4-3 4 3" />
                                <rect x="7" y="11" width="4" height="3" rx="0.5" />
                                <rect x="13" y="11" width="4" height="3" rx="0.5" />
                            </svg>
                        </div>
                        <span class="text-lg font-extrabold tracking-tight text-white">Ca<span class="text-sky-400">gra</span></span>
                    </a>

                    <!-- Nav Links -->
                    <div class="hidden md:flex items-center gap-2 text-xs font-semibold">
                        @php
                            $shipmentsIndexUrl = match(Auth::user()->role) {
                                'admin' => route('admin.shipments'),
                                'operator' => route('operator.shipments'),
                                default => route('customer.shipments'),
                            };
                        @endphp
                        <a href="{{ $shipmentsIndexUrl }}" 
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Kembali ke Daftar Kargo</span>
                        </a>
                        <span class="px-3 py-1.5 rounded-lg bg-sky-500/10 text-sky-300 border border-sky-500/30">
                            Tracking #{{ $shipment->shipment_number }}
                        </span>
                    </div>
                </div>

                <!-- User Profile & Logout -->
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-sky-500/10 text-sky-300 border border-sky-500/30">
                        {{ Auth::user()->role }}
                    </span>

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" 
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-rose-300 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition cursor-pointer">
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Flash Alert Success -->
        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 flex items-center gap-3">
                <svg class="w-5 h-5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-xs font-semibold">{{ session('success') }}</span>
            </div>
        @endif

        <!-- Delay Alert Banner -->
        @if ($shipment->is_delayed)
            @php
                $delayBannerColor = match($shipment->delay_severity) {
                    'HIGH' => 'bg-rose-500/15 border-rose-500/40 text-rose-300',
                    'MEDIUM' => 'bg-amber-500/15 border-amber-500/40 text-amber-300',
                    default => 'bg-sky-500/15 border-sky-500/40 text-sky-300',
                };
            @endphp
            <div class="mb-6 p-4 sm:p-5 rounded-2xl border {{ $delayBannerColor }} flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-lg backdrop-blur-md">
                <div class="flex items-start sm:items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-slate-950/60 border border-current flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-extrabold tracking-tight">⚠️ Peringatan Keterlambatan: Kargo mengalami penundaan {{ $shipment->delay_hours }} jam dari jadwal SLA awal.</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border uppercase {{ $shipment->delay_badge_color }}">
                                {{ $shipment->delay_severity }} SEVERITY
                            </span>
                        </div>
                        <p class="text-xs opacity-90 mt-1">
                            Estimasi waktu tiba (ETA) disesuaikan menjadi <strong>{{ \Carbon\Carbon::parse($shipment->estimated_arrival ?? $shipment->expected_arrival)->format('d M Y, H:i') }}</strong> (Jadwal SLA awal: {{ \Carbon\Carbon::parse($shipment->expected_arrival)->format('d M Y, H:i') }}).
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Header Overview Card -->
        <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-6 sm:p-8 shadow-xl backdrop-blur-md mb-8">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 border-b border-slate-800">
                <div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <span class="text-xs font-mono font-bold tracking-widest text-sky-400 bg-sky-950/80 px-2.5 py-1 rounded-md border border-sky-800/60">
                            {{ $shipment->shipment_number }}
                        </span>
                        @php
                            $statusBadgeClass = match($shipment->current_status) {
                                'CREATED' => 'bg-slate-500/20 text-slate-300 border-slate-500/40',
                                'BOOKED' => 'bg-sky-500/20 text-sky-300 border-sky-500/40',
                                'PICKED_UP' => 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40',
                                'IN_TRANSIT' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                                'CUSTOMS_HOLD' => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                                'DELIVERED' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                                default => 'bg-red-500/20 text-red-300 border-red-500/40',
                            };
                        @endphp
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider border {{ $statusBadgeClass }}">
                            <span class="w-2 h-2 rounded-full {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-400' : 'bg-sky-400 animate-pulse' }}"></span>
                            {{ $shipment->current_status }}
                        </span>

                        @if($shipment->is_delayed)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                DELAYED (Terlambat)
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mt-3">
                        {{ $shipment->origin?->city }} &rarr; {{ $shipment->destination?->city }}
                    </h1>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ $shipment->origin?->name }} ({{ $shipment->origin?->code }}) menuju {{ $shipment->destination?->name }} ({{ $shipment->destination?->code }})
                    </p>
                </div>

                <!-- Carrier & Customer Badge -->
                <div class="flex items-center gap-3 flex-wrap">
                    <div class="bg-slate-950/80 border border-slate-800 rounded-xl p-3.5 min-w-[140px]">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Carrier / Pelayaran</span>
                        <span class="block text-sm font-bold text-slate-200 mt-0.5">{{ $shipment->carrier?->name }}</span>
                        <span class="inline-block text-[10px] font-mono text-sky-400 bg-sky-950 px-1.5 py-0.5 rounded border border-sky-800/40 mt-1">
                            {{ $shipment->carrier?->code }}
                        </span>
                    </div>

                    <div class="bg-slate-950/80 border border-slate-800 rounded-xl p-3.5 min-w-[140px]">
                        <span class="block text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Estimasi Tiba (ETA)</span>
                        <span class="block text-sm font-bold {{ $shipment->is_delayed ? 'text-amber-400' : 'text-emerald-400' }} mt-0.5">
                            {{ \Carbon\Carbon::parse($shipment->estimated_arrival ?? $shipment->expected_arrival)->format('d M Y') }}
                        </span>
                        <span class="block text-[10px] text-slate-500 mt-1">
                            SLA: {{ \Carbon\Carbon::parse($shipment->expected_arrival)->format('d M Y') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Metadata Strip -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6 text-xs text-slate-300">
                <div>
                    <span class="text-slate-500 block">Tipe Muatan:</span>
                    <span class="font-semibold text-slate-200">{{ $shipment->cargo_type }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Total Berat / Volume:</span>
                    <span class="font-semibold text-slate-200">{{ number_format($shipment->total_weight_kg, 2) }} kg &bull; {{ number_format($shipment->total_volume_cbm, 2) }} cbm</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Keberangkatan:</span>
                    <span class="font-semibold text-slate-200">{{ \Carbon\Carbon::parse($shipment->expected_departure)->format('d M Y') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Customer:</span>
                    <span class="font-semibold text-slate-200">{{ $shipment->customer?->name }}</span>
                </div>
            </div>
        </div>

        <!-- Horizontal Stepper Progress Bar -->
        @php
            $steps = [
                ['key' => 'CREATED', 'label' => 'Created', 'desc' => 'Manifes Terdaftar'],
                ['key' => 'BOOKED', 'label' => 'Booked', 'desc' => 'Slot Terkonfirmasi'],
                ['key' => 'PICKED_UP', 'label' => 'Picked Up', 'desc' => 'Kontainer Diambil'],
                ['key' => 'IN_TRANSIT', 'label' => 'In Transit', 'desc' => 'Dalam Pelayaran'],
                ['key' => 'DELIVERED', 'label' => 'Delivered', 'desc' => 'Tiba di Tujuan'],
            ];

            $stepKeys = array_column($steps, 'key');
            $currentIdx = array_search($shipment->current_status, $stepKeys, true);
            if ($currentIdx === false) $currentIdx = 0;
        @endphp

        <div class="rounded-2xl bg-slate-900/70 border border-slate-800 p-6 shadow-xl mb-8 overflow-x-auto">
            <h2 class="text-xs uppercase font-bold tracking-wider text-slate-400 mb-6">Progres Siklus Hidup Kargo (State Machine)</h2>
            <div class="flex items-center justify-between min-w-[620px] relative">
                
                <!-- Background connecting line -->
                <div class="absolute left-6 right-6 top-5 -translate-y-1/2 h-1 bg-slate-800 -z-0"></div>

                @foreach ($steps as $index => $step)
                    @php
                        $isPast = $index < $currentIdx;
                        $isCurrent = $index === $currentIdx;
                        $isFuture = $index > $currentIdx;
                    @endphp
                    
                    <div class="flex flex-col items-center relative z-10 text-center px-2">
                        <!-- Step Circle Icon -->
                        @if ($isPast)
                            <div class="w-10 h-10 rounded-full bg-emerald-500/20 text-emerald-400 border-2 border-emerald-500 flex items-center justify-center font-bold text-xs shadow-md shadow-emerald-500/20">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                        @elseif ($isCurrent)
                            <div class="w-10 h-10 rounded-full bg-sky-500 text-white border-4 border-slate-950 flex items-center justify-center font-bold text-xs shadow-lg shadow-sky-500/40 ring-4 ring-sky-500/30 animate-pulse">
                                {{ $index + 1 }}
                            </div>
                        @else
                            <div class="w-10 h-10 rounded-full bg-slate-900 text-slate-500 border-2 border-slate-800 flex items-center justify-center font-bold text-xs">
                                {{ $index + 1 }}
                            </div>
                        @endif

                        <!-- Step Labels -->
                        <span class="text-xs font-bold mt-2 {{ $isCurrent ? 'text-sky-300' : ($isPast ? 'text-slate-200' : 'text-slate-500') }}">
                            {{ $step['label'] }}
                        </span>
                        <span class="text-[10px] {{ $isCurrent ? 'text-sky-400' : 'text-slate-500' }}">
                            {{ $step['desc'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Interactive Geographic Route & Live Tracking Map Card -->
        <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-6 shadow-xl mb-8 backdrop-blur-md">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-800 mb-4">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                        <span>🗺️ Geographic Route & Live Tracking Map</span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Pemetaan visual rute pelayaran maritim antar-pelabuhan dengan satelit OpenStreetMap.</p>
                </div>

                <!-- Live Maritime Weather Badge -->
                <div class="flex items-center gap-2 flex-wrap text-xs">
                    @if(isset($weatherData) && $weatherData['available'])
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-sky-950/80 border border-sky-800/60 text-sky-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span><strong>Suhu:</strong> {{ $weatherData['temperature'] }}°C</span>
                            <span class="text-slate-600">&bull;</span>
                            <span><strong>Kecepatan Angin:</strong> {{ $weatherData['wind_speed'] }} km/h</span>
                            <span class="text-slate-600">&bull;</span>
                            <span class="text-amber-300 font-semibold"><strong>Kondisi:</strong> {{ $weatherData['condition'] }}</span>
                        </div>
                    @else
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-800/80 border border-slate-700/60 text-slate-400">
                            <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                            <span><strong>Kondisi Cuaca:</strong> {{ $weatherData['condition'] ?? 'Weather data temporarily unavailable' }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kontainer Peta Leaflet -->
            <div id="shipment-route-map" class="h-96 w-full rounded-xl border border-slate-800 shadow-2xl relative z-0"></div>

            <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500">
                <div class="flex items-center gap-4">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span> Origin</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span> Waypoint / Checkpoints</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span> Destination</span>
                </div>
                <span>Tile Provider: OpenStreetMap Maritime</span>
            </div>
        </div>

        <!-- 2-Column Responsive Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Left Column: Vertical Timeline (8 Cols) -->
            <div class="lg:col-span-7 xl:col-span-8 rounded-2xl bg-slate-900/90 border border-slate-800 p-6 sm:p-8 shadow-xl">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-800">
                    <div>
                        <h2 class="text-lg font-bold text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Linimasa Perjalanan Kargo (Tracking Events)</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-0.5">Catatan milestone kronologis terverifikasi dari pelabuhan asal hingga tujuan.</p>
                    </div>
                    <span class="text-xs font-mono font-semibold px-2.5 py-1 rounded-full bg-slate-800 text-slate-300">
                        {{ $timeline->count() }} Checkpoint
                    </span>
                </div>

                @if($timeline->isEmpty())
                    <div class="py-12 text-center text-slate-500">
                        <svg class="w-10 h-10 mx-auto text-slate-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <p class="font-medium text-slate-300 text-sm">Belum ada riwayat milestone kargo.</p>
                        <p class="text-xs text-slate-500 mt-1">Checkpoint pertama akan tampil otomatis saat operator mencatat kejadian.</p>
                    </div>
                @else
                    <!-- Compact Logistics Event Table (DHL / FedEx Style) -->
                    <div class="overflow-x-auto rounded-xl border border-slate-800 bg-slate-950/60 mt-4">
                        <table class="w-full text-left text-xs text-slate-300">
                            <thead class="bg-slate-950 border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[11px] font-semibold">
                                <tr>
                                    <th scope="col" class="py-2.5 px-3 whitespace-nowrap">Waktu & Tanggal</th>
                                    <th scope="col" class="py-2.5 px-3">Status</th>
                                    <th scope="col" class="py-2.5 px-3">Lokasi / Pelabuhan</th>
                                    <th scope="col" class="py-2.5 px-3">Catatan & Aktivitas</th>
                                    <th scope="col" class="py-2.5 px-3 text-right whitespace-nowrap">Petugas & ID</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 font-normal">
                                @foreach ($timeline as $index => $event)
                                    @php
                                        $isLatest = $loop->last;
                                        $statusBadgeClass = match($event->status) {
                                            'CREATED' => 'bg-slate-500/10 text-slate-300 border-slate-500/30',
                                            'BOOKED' => 'bg-sky-500/10 text-sky-300 border-sky-500/30',
                                            'PICKED_UP' => 'bg-indigo-500/10 text-indigo-300 border-indigo-500/30',
                                            'IN_TRANSIT' => 'bg-amber-500/10 text-amber-300 border-amber-500/30',
                                            'CUSTOMS_HOLD' => 'bg-rose-500/10 text-rose-300 border-rose-500/30',
                                            'DELIVERED' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
                                            default => 'bg-red-500/10 text-red-300 border-red-500/30',
                                        };
                                    @endphp
                                    <tr class="{{ $isLatest ? 'bg-sky-500/10 font-medium' : 'hover:bg-slate-800/30' }} transition">
                                        <!-- 1. Waktu & Tanggal -->
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="font-mono text-slate-200 text-xs">
                                                {{ \Carbon\Carbon::parse($event->event_time)->translatedFormat('d M Y') }}
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-mono">
                                                {{ \Carbon\Carbon::parse($event->event_time)->format('H:i') }} WIB
                                            </div>
                                        </td>

                                        <!-- 2. Status Badge -->
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                @if($isLatest)
                                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-400 animate-pulse" title="Checkpoint Aktif"></span>
                                                @endif
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $statusBadgeClass }}">
                                                    {{ $event->status }}
                                                </span>
                                            </div>
                                        </td>

                                        <!-- 3. Lokasi / Pelabuhan -->
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="font-semibold text-slate-200 flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <span class="truncate max-w-[180px]" title="{{ $event->location_name }}">{{ $event->location_name }}</span>
                                            </div>
                                        </td>

                                        <!-- 4. Catatan & Aktivitas -->
                                        <td class="py-2.5 px-3">
                                            <p class="text-slate-300 text-xs leading-snug">
                                                {{ $event->description }}
                                            </p>
                                        </td>

                                        <!-- 5. Petugas & ID -->
                                        <td class="py-2.5 px-3 whitespace-nowrap text-right">
                                            <div class="text-[11px] text-slate-400 font-medium">
                                                {{ $event->creator?->name ?? 'System' }}
                                            </div>
                                            <div class="text-[10px] font-mono text-slate-500">
                                                #EV-{{ str_pad($event->id, 4, '0', STR_PAD_LEFT) }}
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <!-- Section: Riwayat Kendala & Gangguan (Shipment Exceptions) -->
                <div class="mt-8 rounded-2xl bg-slate-900/90 border border-slate-800 p-6 shadow-xl">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-800 mb-6">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                                <h3 class="text-base font-extrabold text-white">Riwayat Kendala & Gangguan</h3>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">Catatan hambatan operasional, kepabeanan, atau kendala cuaca yang mempengaruhi SLA kargo ini.</p>
                        </div>

                        @if (Auth::user()->isAdmin() || Auth::user()->isOperator())
                            <button type="button" onclick="openReportExceptionModal()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 shadow-md shadow-rose-600/30 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Laporkan Kendala Baru</span>
                            </button>
                        @endif
                    </div>

                    @if ($shipment->exceptions->isEmpty())
                        <div class="p-6 rounded-xl bg-slate-950/50 border border-slate-800/80 text-center">
                            <div class="w-10 h-10 rounded-full bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 mx-auto mb-2">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <p class="text-xs font-semibold text-slate-300">Tidak Ada Kendala Operasional</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">Pengiriman kargo ini berjalan lancar tanpa kendala atau deviasi rute yang dilaporkan.</p>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($shipment->exceptions as $exc)
                                @php
                                    $excSeverityClass = match($exc->severity) {
                                        'HIGH' => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
                                        'MEDIUM' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
                                        default => 'bg-sky-500/10 text-sky-400 border-sky-500/30',
                                    };
                                    $excStatusClass = match($exc->status) {
                                        'RESOLVED' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
                                        'INVESTIGATING' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
                                        default => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
                                    };
                                @endphp
                                <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800/80 text-xs">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-800/80">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono font-bold text-slate-200 bg-slate-900 px-2 py-0.5 rounded border border-slate-800">
                                                {{ $exc->exception_type }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $excSeverityClass }}">
                                                {{ $exc->severity }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $excStatusClass }}">
                                                {{ $exc->status }}
                                            </span>
                                            @if ($exc->impact_hours > 0)
                                                <span class="font-mono text-amber-400 text-[11px] font-semibold">
                                                    +{{ $exc->impact_hours }} jam dampak
                                                </span>
                                            @endif
                                        </div>

                                        <div class="text-[11px] text-slate-400">
                                            Terdeteksi: {{ \Carbon\Carbon::parse($exc->detected_at)->format('d M Y, H:i') }}
                                        </div>
                                    </div>

                                    <p class="text-xs text-slate-300 mt-2.5 leading-relaxed">
                                        {{ $exc->description }}
                                    </p>

                                    @if ($exc->resolution_notes)
                                        <div class="mt-3 p-3 rounded-lg bg-emerald-950/30 border border-emerald-800/40 text-emerald-300 text-xs">
                                            <div class="font-bold flex items-center gap-1 text-emerald-400">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <span>Solusi / Resolusi ({{ \Carbon\Carbon::parse($exc->resolved_at)->format('d M Y, H:i') }}):</span>
                                            </div>
                                            <p class="mt-1 text-slate-300 leading-snug">{{ $exc->resolution_notes }}</p>
                                        </div>
                                    @endif

                                    <div class="mt-3 pt-2.5 border-t border-slate-900 flex items-center justify-between text-[11px] text-slate-500">
                                        <span>Dilaporkan oleh: <strong class="text-slate-400">{{ $exc->reporter?->name ?? 'System' }}</strong></span>
                                        @if ($exc->status !== 'RESOLVED' && (Auth::user()->isAdmin() || Auth::user()->isOperator()))
                                            <button type="button" 
                                                    onclick="openResolveTimelineModal('{{ $exc->id }}', '{{ $exc->exception_type }}')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition cursor-pointer">
                                                <span>Selesaikan Kendala</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right Column: Sidebar (Cargo Items & Checkpoint Form) (4-5 Cols) -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">
                
                <!-- Card 1: Manifest Items -->
                <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-6 shadow-xl">
                    <h3 class="text-sm font-bold text-white flex items-center gap-2 mb-4">
                        <svg class="w-4 h-4 text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>Manifes Muatan Barang ({{ $shipment->items->count() }} Item)</span>
                    </h3>

                    <div class="space-y-3">
                        @foreach ($shipment->items as $item)
                            <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800/80 text-xs">
                                <div class="font-bold text-slate-200">{{ $item->item_name }}</div>
                                <div class="grid grid-cols-2 gap-1 text-[11px] text-slate-400 mt-1.5">
                                    <div><span class="text-slate-500">Qty:</span> {{ $item->quantity }} {{ $item->package_type }}</div>
                                    <div><span class="text-slate-500">Berat:</span> {{ number_format($item->weight_kg, 2) }} kg</div>
                                    <div><span class="text-slate-500">Volume:</span> {{ number_format($item->volume_cbm, 2) }} cbm</div>
                                    <div><span class="text-slate-500">HS Code:</span> <span class="font-mono text-sky-300">{{ $item->hs_code ?? '-' }}</span></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Card 2: Tambah Checkpoint Baru (Admin & Operator Only) -->
                @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                    <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-6 shadow-xl">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Catat Checkpoint Baru</span>
                            </h3>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-300 border border-emerald-500/30 uppercase">
                                Operator
                            </span>
                        </div>

                        @if($shipment->current_status === 'DELIVERED')
                            <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs leading-relaxed">
                                <div class="font-bold flex items-center gap-1.5 text-emerald-400 mb-1">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Pengiriman Selesai (Delivered)</span>
                                </div>
                                Kargo telah sampai di tujuan akhir. Siklus hidup pengiriman telah selesai dan status telah dikunci secara permanen sesuai State Machine.
                            </div>
                        @else
                            <!-- Error Transition Alert -->
                            @if($errors->has('transition_error'))
                                <div class="mb-4 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs flex items-start gap-2">
                                    <svg class="w-4 h-4 text-rose-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ $errors->first('transition_error') }}</span>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('shipments.tracking.checkpoint.store', $shipment) }}" class="space-y-4">
                                @csrf

                                <!-- Status Selection -->
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                                        Status Checkpoint Berikutnya <span class="text-rose-400">*</span>
                                    </label>
                                    <select name="status" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-sky-500 transition">
                                        @forelse ($allowedNextStatuses as $nextStatus)
                                            <option value="{{ $nextStatus }}" {{ old('status') === $nextStatus ? 'selected' : '' }}>
                                                {{ $nextStatus }} {{ $nextStatus === 'IN_TRANSIT' && $shipment->current_status === 'IN_TRANSIT' ? '(Pembaruan Waypoint)' : '' }}
                                            </option>
                                        @empty
                                            <option value="" disabled>Tidak ada transisi tersedia</option>
                                        @endforelse
                                    </select>
                                    @error('status')
                                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Location Selector / Input -->
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                                        Pilih Titik Lokasi Master (Opsional)
                                    </label>
                                    <select name="location_id" id="location_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-300 focus:outline-none focus:border-sky-500 transition">
                                        <option value="">-- Ketik manual atau pilih lokasi --</option>
                                        @foreach ($locations as $loc)
                                            <option value="{{ $loc->id }}" 
                                                    data-name="{{ $loc->name }}, {{ $loc->city }}" 
                                                    data-lat="{{ $loc->latitude }}" 
                                                    data-lon="{{ $loc->longitude }}"
                                                    {{ old('location_id') == $loc->id ? 'selected' : '' }}>
                                                {{ $loc->code }} — {{ $loc->name }} ({{ $loc->city }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                                        Nama Lokasi / Checkpoint <span class="text-rose-400">*</span>
                                    </label>
                                    <input type="text" name="location_name" id="location_name" required 
                                           value="{{ old('location_name') }}"
                                           placeholder="Contoh: Tanjung Priok Yard 2, Jakarta"
                                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-sky-500 transition">
                                    @error('location_name')
                                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Event Time -->
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                                        Waktu Kejadian <span class="text-rose-400">*</span>
                                    </label>
                                    <input type="datetime-local" name="event_time" required 
                                           value="{{ old('event_time', now()->format('Y-m-d\TH:i')) }}"
                                           class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-sky-500 transition">
                                    @error('event_time')
                                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Coordinates (Optional) -->
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-xs text-slate-400 mb-1">Latitude</label>
                                        <input type="number" step="0.0000001" name="latitude" id="latitude" 
                                               value="{{ old('latitude') }}"
                                               placeholder="-6.1018800"
                                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-sky-500 transition">
                                    </div>
                                    <div>
                                        <label class="block text-xs text-slate-400 mb-1">Longitude</label>
                                        <input type="number" step="0.0000001" name="longitude" id="longitude" 
                                               value="{{ old('longitude') }}"
                                               placeholder="106.8833800"
                                               class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-sky-500 transition">
                                    </div>
                                </div>

                                <!-- Description -->
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">
                                        Deskripsi Aktivitas <span class="text-rose-400">*</span>
                                    </label>
                                    <textarea name="description" rows="3" required
                                              placeholder="Tuliskan catatan kejadian kargo..."
                                              class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-sky-500 transition">{{ old('description') }}</textarea>
                                    @error('description')
                                        <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit" 
                                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-sky-600 hover:bg-sky-500 shadow-md shadow-sky-600/30 transition flex items-center justify-center gap-2 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>Catat Checkpoint & Perbarui Status</span>
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

        </div>

    </main>

    @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
        {{-- Modal 1: Laporkan Kendala Baru (Report Exception Modal) --}}
        <div id="reportExceptionModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm hidden">
            <div class="relative w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-800 p-6 shadow-2xl">
                <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-rose-500/10 border border-rose-500/30 flex items-center justify-center text-rose-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-white">Laporkan Kendala / Gangguan Kargo</h3>
                    </div>
                    <button type="button" onclick="closeReportExceptionModal()" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">
                            Jenis Kendala <span class="text-rose-400">*</span>
                        </label>
                        <select name="exception_type" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500 transition">
                            <option value="CUSTOMS_HOLD">CUSTOMS_HOLD (Tertahan Kepabeanan / Cukai)</option>
                            <option value="WEATHER_DELAY">WEATHER_DELAY (Cuaca Ekstrem / Gelombang Tinggi)</option>
                            <option value="PORT_CONGESTION">PORT_CONGESTION (Kepadatan Antrean Pelabuhan)</option>
                            <option value="DAMAGED">DAMAGED (Kerusakan Fisik Kontainer / Muatan)</option>
                            <option value="MISROUTED">MISROUTED (Penyimpangan Jalur Pelayaran)</option>
                            <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE (Ketidaksesuaian Dokumen)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">
                                Tingkat Keparahan <span class="text-rose-400">*</span>
                            </label>
                            <select name="severity" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500 transition">
                                <option value="LOW">LOW (Rendah &le; 6 Jam)</option>
                                <option value="MEDIUM" selected>MEDIUM (Sedang 6-24 Jam)</option>
                                <option value="HIGH">HIGH (Tinggi &gt; 24 Jam)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">
                                Estimasi Dampak Jam (Hours)
                            </label>
                            <input type="number" name="impact_hours" min="0" value="0"
                                   placeholder="Contoh: 12"
                                   class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-rose-500 transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">
                            Deskripsi Rinci Kendala <span class="text-rose-400">*</span>
                        </label>
                        <textarea name="description" rows="3" required
                                  placeholder="Jelaskan detail kendala, lokasi terjadinya, dan tindakan awal..."
                                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-rose-500 transition"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" onclick="closeReportExceptionModal()"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-500 shadow-md shadow-rose-600/30 transition flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Laporkan & Sesuaikan ETA</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal 2: Selesaikan Kendala (Resolve Exception Modal) -->
        <div id="resolveTimelineModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm hidden">
            <div class="relative w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-800 p-6 shadow-2xl">
                <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-white">Selesaikan Kendala Kargo</h3>
                    </div>
                    <button type="button" onclick="closeResolveTimelineModal()" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form id="resolveTimelineForm" method="POST" action="" class="mt-4 space-y-4">
                    @csrf
                    <div class="text-xs text-slate-300">
                        Menyelesaikan kendala <strong id="modalTimelineExcType" class="text-rose-400"></strong> pada kargo ini.
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">
                            Catatan Penyelesaian & Solusi <span class="text-rose-400">*</span>
                        </label>
                        <textarea name="resolution_notes" rows="4" required
                                  placeholder="Tuliskan tindakan korektif atau hasil verifikasi yang menyelesaikan kendala ini..."
                                  class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-emerald-500 transition"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" onclick="closeResolveTimelineModal()"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 shadow-md shadow-emerald-600/30 transition flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Konfirmasi Selesai</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    </main>

    <!-- Footer -->
    <footer class="relative z-10 border-t border-slate-900 bg-slate-950/80 py-4 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} Cagra Global Logistics. Seluruh hak cipta dilindungi.</p>
            <div class="flex items-center gap-4 text-slate-400">
                <span>Milestone P11.4: Visual Timeline & Exception Management UI</span>
            </div>
        </div>
    </footer>

    <script>
        document.getElementById('location_id')?.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.value) {
                const name = opt.getAttribute('data-name');
                const lat = opt.getAttribute('data-lat');
                const lon = opt.getAttribute('data-lon');

                if (name) document.getElementById('location_name').value = name;
                if (lat) document.getElementById('latitude').value = lat;
                if (lon) document.getElementById('longitude').value = lon;
            }
        });

        function openReportExceptionModal() {
            document.getElementById('reportExceptionModal')?.classList.remove('hidden');
        }

        function closeReportExceptionModal() {
            document.getElementById('reportExceptionModal')?.classList.add('hidden');
        }

        function openResolveTimelineModal(id, excType) {
            const form = document.getElementById('resolveTimelineForm');
            if (form) {
                form.action = `/exceptions/${id}/resolve`;
                document.getElementById('modalTimelineExcType').textContent = excType;
                document.getElementById('resolveTimelineModal')?.classList.remove('hidden');
            }
        }

        function closeResolveTimelineModal() {
            document.getElementById('resolveTimelineModal')?.classList.add('hidden');
        }

        // Inisialisasi Peta Interaktif Leaflet.js
        document.addEventListener('DOMContentLoaded', function() {
            const mapContainer = document.getElementById('shipment-route-map');
            if (!mapContainer || typeof L === 'undefined') return;

            const mapPoints = @json($mapPoints ?? []);

            const map = L.map('shipment-route-map');

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors | Cagra Visibility'
            }).addTo(map);

            if (mapPoints && mapPoints.length > 0) {
                const latLngArray = [];

                mapPoints.forEach((point, index) => {
                    const latLng = [point.lat, point.lng];
                    latLngArray.push(latLng);

                    let markerColor = '#0284c7'; // Sky
                    let fillColor = '#38bdf8';
                    let radius = 7;

                    if (point.type === 'origin') {
                        markerColor = '#059669'; // Emerald
                        fillColor = '#10b981';
                        radius = 9;
                    } else if (point.type === 'destination') {
                        markerColor = '#e11d48'; // Rose
                        fillColor = '#f43f5e';
                        radius = 9;
                    } else if (point.type === 'checkpoint') {
                        const isLastCheckpoint = (index === mapPoints.length - 2) || (index === mapPoints.length - 1 && point.type !== 'destination');
                        markerColor = isLastCheckpoint ? '#f59e0b' : '#0284c7';
                        fillColor = isLastCheckpoint ? '#fbbf24' : '#38bdf8';
                        radius = isLastCheckpoint ? 8 : 6;
                    }

                    const marker = L.circleMarker(latLng, {
                        radius: radius,
                        color: markerColor,
                        fillColor: fillColor,
                        fillOpacity: 0.9,
                        weight: 2
                    }).addTo(map);

                    let popupHtml = `<div class="text-xs p-1">
                        <div class="font-bold text-white mb-1 uppercase tracking-wider text-[11px]">${point.type.toUpperCase()}: ${point.name}</div>`;
                    
                    if (point.type === 'origin') {
                        popupHtml += `<div class="text-slate-300">Waktu Berangkat: <span class="font-semibold text-emerald-400">${point.date}</span></div>`;
                    } else if (point.type === 'destination') {
                        popupHtml += `<div class="text-slate-300">Estimasi Tiba (ETA): <span class="font-semibold text-rose-400">${point.eta}</span></div>`;
                    } else {
                        popupHtml += `<div class="text-slate-300">Status: <span class="font-semibold text-amber-400">${point.status}</span></div>
                                      <div class="text-slate-300">Waktu: <span class="text-slate-200">${point.time}</span></div>`;
                        if (point.desc) {
                            popupHtml += `<div class="text-slate-400 mt-1 text-[11px]">${point.desc}</div>`;
                        }
                    }
                    popupHtml += `</div>`;

                    marker.bindPopup(popupHtml);
                });

                if (latLngArray.length > 1) {
                    const polyline = L.polyline(latLngArray, {
                        color: '#0284c7', // Sky blue maritime path
                        weight: 4,
                        opacity: 0.85,
                        dashArray: '8, 8'
                    }).addTo(map);

                    map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
                } else if (latLngArray.length === 1) {
                    map.setView(latLngArray[0], 10);
                }
            } else {
                // Default fallback view (Maritime hub Jakarta)
                map.setView([-6.2088, 106.8456], 5);
            }
        });
    </script>
</body>
</html>
