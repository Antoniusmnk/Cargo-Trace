<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Master Data Locations — Cagra</title>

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
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col relative selection:bg-purple-500 selection:text-white">

    <!-- Background Accents -->
    <div class="fixed inset-0 cargo-grid-pattern pointer-events-none"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[900px] h-[400px] bg-gradient-to-b from-indigo-600/10 via-sky-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Layout Wrapper Samping (Sidebar + Content) -->
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div id="cagra-main-wrapper" class="flex-1 flex flex-col min-w-0 transition-all duration-300 md:pl-64">
            @include('partials.topbar', ['pageTitle' => 'Master Data Locations'])

    <!-- Main Content -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Master Data Engine &bull; Milestone P9.1</span>
                <h1 class="text-2xl font-extrabold text-white mt-1">Daftar Titik Pelabuhan & Hub Logistik (Locations)</h1>
                <p class="text-xs text-slate-400 mt-1">Titik asal (Origin) dan tujuan (Destination) pengiriman global beserta koordinat peta Leaflet.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-slate-900 border border-slate-800 text-slate-300">
                    Total: {{ count($locations) }} Titik Lokasi
                </span>
            </div>
        </div>

        <!-- Table Card -->
        <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[11px] font-semibold">
                        <tr>
                            <th scope="col" class="py-3.5 px-4">Kode UN/LOCODE</th>
                            <th scope="col" class="py-3.5 px-4">Nama Pelabuhan / Lokasi</th>
                            <th scope="col" class="py-3.5 px-4">Tipe</th>
                            <th scope="col" class="py-3.5 px-4">Kota & Negara</th>
                            <th scope="col" class="py-3.5 px-4 font-mono">Koordinat (Latitude, Longitude)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 font-normal">
                        @forelse($locations as $location)
                            <tr class="hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 font-mono font-bold text-white">{{ $location->code }}</td>
                                <td class="py-3 px-4 font-semibold text-slate-200">
                                    {{ $location->name }}
                                    @if($location->address)
                                        <span class="block text-[11px] text-slate-400 font-normal mt-0.5">{{ $location->address }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wide bg-sky-500/10 text-sky-400 border border-sky-500/20">
                                        {{ $location->type }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-300 font-medium">
                                    {{ $location->city }}, <span class="text-slate-400">{{ $location->country }}</span>
                                </td>
                                <td class="py-3 px-4 font-mono text-xs text-indigo-300">
                                    {{ number_format($location->latitude, 6) }}, {{ number_format($location->longitude, 6) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500">
                                    Belum ada data lokasi. Jalankan `php artisan db:seed` untuk memuat data awal.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>

            <!-- Footer -->
            <footer class="relative z-10 border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} Cagra Platform &bull; Geographic Master Data
            </footer>
        </div>
    </div>

</body>
</html>
