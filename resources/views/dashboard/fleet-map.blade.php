<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Global Fleet Visibility & Operational Map — Cagra</title>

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
        /* Dark Maritime Filter untuk OpenStreetMap resmi tanpa watermark & tanpa API key */
        #global-fleet-map .leaflet-tile {
            filter: brightness(0.6) invert(1) contrast(3) hue-rotate(200deg) saturate(0.3) brightness(0.7);
        }
    </style>
</head>
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col relative selection:bg-sky-500 selection:text-white">

    <!-- Background Accents -->
    <div class="fixed inset-0 cargo-grid-pattern pointer-events-none"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[1000px] h-[450px] bg-gradient-to-b from-sky-600/10 via-indigo-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Layout Wrapper Samping (Sidebar + Content) -->
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div id="cagra-main-wrapper" class="flex-1 flex flex-col min-w-0 transition-all duration-300 md:pl-64">
            @include('partials.topbar', ['pageTitle' => 'Global Fleet Visibility Map'])


    <!-- Main Content -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Header & Quick Metrics -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-sky-400 animate-pulse"></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-sky-400">Global Maritime Command Center &bull; Milestone P12.3</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">🌍 Global Fleet Visibility & Operational Map</h1>
                <p class="text-xs text-slate-400 mt-1 max-w-2xl">
                    Peta pemantauan sebaran kargo aktif dunia secara real-time. Pantau posisi kapal, status keterlambatan SLA, serta insiden gangguan operasional di seluruh koridor maritim global.
                </p>
            </div>

            <!-- KPI Metric Badges -->
            <div class="flex items-center gap-3 shrink-0 flex-wrap">
                <div class="px-3.5 py-2.5 rounded-xl bg-slate-900/90 border border-slate-800 shadow-md min-w-[110px]">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Total Armada</span>
                    <span class="text-lg font-extrabold text-white font-mono block mt-0.5" id="metric-total">{{ count($fleetMarkers) }}</span>
                </div>
                <div class="px-3.5 py-2.5 rounded-xl bg-indigo-950/40 border border-indigo-800/40 shadow-md min-w-[110px]">
                    <span class="text-[10px] uppercase font-bold text-indigo-300 block tracking-wider">In Transit</span>
                    <span class="text-lg font-extrabold text-indigo-400 font-mono block mt-0.5">
                        {{ collect($fleetMarkers)->where('status', 'IN_TRANSIT')->count() }}
                    </span>
                </div>
                <div class="px-3.5 py-2.5 rounded-xl bg-amber-950/40 border border-amber-800/40 shadow-md min-w-[110px]">
                    <span class="text-[10px] uppercase font-bold text-amber-300 block tracking-wider">Terlambat</span>
                    <span class="text-lg font-extrabold text-amber-400 font-mono block mt-0.5">
                        {{ collect($fleetMarkers)->where('is_delayed', true)->count() }}
                    </span>
                </div>
                <div class="px-3.5 py-2.5 rounded-xl bg-rose-950/40 border border-rose-800/40 shadow-md min-w-[110px]">
                    <span class="text-[10px] uppercase font-bold text-rose-300 block tracking-wider">Kendala Aktif</span>
                    <span class="text-lg font-extrabold text-rose-400 font-mono block mt-0.5">
                        {{ collect($fleetMarkers)->where('has_exceptions', true)->count() }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Filter Controls Bar -->
        <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-3 sm:p-4 mb-6 shadow-xl backdrop-blur-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs font-semibold text-slate-400 mr-1">Filter Armada:</span>
                <button type="button" onclick="setFleetFilter('all')" id="btn-filter-all"
                        class="fleet-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold transition bg-sky-600 text-white shadow-md shadow-sky-600/30">
                    Semua Kargo (All)
                </button>
                <button type="button" onclick="setFleetFilter('in_transit')" id="btn-filter-in_transit"
                        class="fleet-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-950/70 text-slate-400 hover:text-white border border-slate-800">
                    Sedang Berlayar (In Transit)
                </button>
                <button type="button" onclick="setFleetFilter('delayed')" id="btn-filter-delayed"
                        class="fleet-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-950/70 text-slate-400 hover:text-white border border-slate-800">
                    Kargo Terlambat (Delayed)
                </button>
                <button type="button" onclick="setFleetFilter('exceptions')" id="btn-filter-exceptions"
                        class="fleet-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-950/70 text-slate-400 hover:text-white border border-slate-800">
                    Kargo Mengalami Gangguan (Exceptions)
                </button>
            </div>

            <div class="text-xs text-slate-400 flex items-center gap-2">
                <span>Menampilkan:</span>
                <span id="filtered-count" class="font-bold text-sky-400 font-mono">{{ count($fleetMarkers) }}</span>
                <span>kargo</span>
            </div>
        </div>

        <!-- Card Peta Interaktif Leaflet Global -->
        <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-4 sm:p-6 shadow-2xl backdrop-blur-md">
            <div id="global-fleet-map" class="h-[620px] w-full rounded-2xl border border-slate-800 shadow-2xl relative z-0"></div>

            <!-- Legend & Tile Attribution Strip -->
            <div class="mt-4 pt-3 border-t border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-400">
                <div class="flex items-center gap-5 flex-wrap">
                    <span class="font-semibold text-slate-300">Legenda Status:</span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span> Tepat Waktu (On Schedule)
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span> Terlambat (Delayed)
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span> Deviasi Kritis / High Delay
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500 inline-block"></span> Selesai (Delivered)
                    </span>
                </div>
                <div class="text-slate-500 text-[11px]">
                    Tile Provider: OpenStreetMap contributors | Cagra Global Fleet
                </div>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="relative z-10 border-t border-slate-900 bg-slate-950/80 py-4 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} Cagra Global Logistics. Seluruh hak cipta dilindungi.</p>
            <div class="flex items-center gap-4 text-slate-400">
                <span>Milestone P12.3: Global Fleet Map & Operational Overview</span>
            </div>
        </div>
    </footer>
        </div>
    </div>

    <!-- Leaflet Map Script -->
    <script>
        const rawFleetData = @json($fleetMarkers ?? []);
        let mapInstance = null;
        let markersGroup = null;
        let currentFilter = 'all';

        document.addEventListener('DOMContentLoaded', function () {
            const mapContainer = document.getElementById('global-fleet-map');
            if (!mapContainer || typeof L === 'undefined') return;

            mapInstance = L.map('global-fleet-map');

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors | Cagra Global Fleet'
            }).addTo(mapInstance);

            markersGroup = L.featureGroup().addTo(mapInstance);

            renderFleetMarkers('all');
        });

        function setFleetFilter(filter) {
            currentFilter = filter;

            document.querySelectorAll('.fleet-filter-btn').forEach(btn => {
                btn.className = 'fleet-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-950/70 text-slate-400 hover:text-white border border-slate-800';
            });

            const activeBtn = document.getElementById('btn-filter-' + filter);
            if (activeBtn) {
                activeBtn.className = 'fleet-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold transition bg-sky-600 text-white shadow-md shadow-sky-600/30';
            }

            renderFleetMarkers(filter);
        }

        function renderFleetMarkers(filter) {
            if (!markersGroup) return;

            markersGroup.clearLayers();

            const filteredData = rawFleetData.filter(item => {
                if (filter === 'in_transit') return item.status === 'IN_TRANSIT';
                if (filter === 'delayed') return item.is_delayed === true;
                if (filter === 'exceptions') return item.has_exceptions === true;
                return true;
            });

            document.getElementById('filtered-count').textContent = filteredData.length;

            if (filteredData.length > 0) {
                filteredData.forEach(item => {
                    // Custom Maritime Vessel Marker dengan Radar Glow & Label Kargo
                    const vesselHtml = `
                        <div class="relative flex items-center justify-center cursor-pointer group" style="width: 28px; height: 28px;">
                            <!-- Gelombang Radar Pulse -->
                            <span class="absolute w-8 h-8 rounded-full animate-ping opacity-35" style="background-color: ${item.pin_color};"></span>
                            
                            <!-- Badge Icon Kapal Utama -->
                            <div class="relative w-7 h-7 rounded-full flex items-center justify-center shadow-lg border-2 border-slate-900 transition transform group-hover:scale-125" style="background-color: ${item.pin_color};">
                                <svg class="w-3.5 h-3.5 text-white drop-shadow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.5 0 2.5 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1" />
                                    <path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.15" />
                                    <path d="M12 10V4" />
                                    <path d="m8 7 4-3 4 3" />
                                </svg>
                            </div>
                            
                            <!-- Label Nomor Resi Otomatis Mengambang di Sebelah Kapal -->
                            <div class="absolute left-8 top-1 whitespace-nowrap bg-slate-950/90 text-white border border-slate-700/80 rounded-md px-1.5 py-0.5 text-[10px] font-mono font-bold shadow-md pointer-events-none">
                                ${item.shipment_number}
                            </div>
                        </div>
                    `;

                    const shipIcon = L.divIcon({
                        html: vesselHtml,
                        className: 'custom-fleet-marker',
                        iconSize: [28, 28],
                        iconAnchor: [14, 14],
                        popupAnchor: [0, -16]
                    });

                    const marker = L.marker([item.lat, item.lng], { icon: shipIcon }).addTo(markersGroup);

                    let delayHtml = '';
                    if (item.is_delayed) {
                        delayHtml = `<div class="mt-1">
                            <span class="inline-block px-1.5 py-0.5 text-[10px] font-bold rounded bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                TERLAMBAT (+${item.delay_hours}h) [${item.delay_severity}]
                            </span>
                        </div>`;
                    } else {
                        delayHtml = `<div class="mt-1">
                            <span class="inline-block px-1.5 py-0.5 text-[10px] font-bold rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                ON SCHEDULE
                            </span>
                        </div>`;
                    }

                    let exceptionHtml = '';
                    if (item.has_exceptions) {
                        exceptionHtml = `<div class="mt-1 text-[11px] text-rose-400 font-semibold flex items-center gap-1">
                            <span>⚠️ Kendala Aktif Terdeteksi</span>
                        </div>`;
                    }

                    const popupContent = `
                        <div class="text-xs p-1">
                            <div class="flex items-center justify-between gap-3 pb-1 border-b border-slate-700 mb-2">
                                <span class="font-mono font-bold text-sky-400 text-xs">${item.shipment_number}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-800 text-slate-300">${item.status}</span>
                            </div>
                            <div class="text-slate-300"><strong class="text-slate-400">Muatan:</strong> ${item.cargo_type}</div>
                            <div class="text-slate-300"><strong class="text-slate-400">Pelayaran:</strong> ${item.carrier}</div>
                            <div class="text-slate-300 mt-1"><strong class="text-slate-400">Rute:</strong> ${item.origin} &rarr; ${item.destination}</div>
                            ${delayHtml}
                            ${exceptionHtml}
                            <div class="mt-3 pt-2 border-t border-slate-800 text-right">
                                <a href="${item.tracking_url}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-sky-400 bg-sky-500/10 hover:bg-sky-500/20 border border-sky-500/30 transition">
                                    <span>Buka Timeline Kargo Ini &rarr;</span>
                                </a>
                            </div>
                        </div>
                    `;

                    marker.bindPopup(popupContent);
                });

                mapInstance.fitBounds(markersGroup.getBounds().pad(0.2));
            } else {
                mapInstance.setView([-2.5, 118.0], 4);
            }
        }
    </script>
</body>
</html>
