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
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col relative selection:bg-indigo-500 selection:text-white">

    <!-- Background Accents -->
    <div class="fixed inset-0 cargo-grid-pattern pointer-events-none"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[900px] h-[400px] bg-gradient-to-b from-indigo-600/10 via-sky-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Layout Wrapper Samping (Sidebar + Content) -->
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div id="cagra-main-wrapper" class="flex-1 flex flex-col min-w-0 transition-all duration-300 md:pl-64">
            @include('partials.topbar', ['pageTitle' => 'Master Data Locations'])

            <!-- Main Content -->
            <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
                
                <!-- Flash Alerts -->
                @if (session('success'))
                    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 flex items-center gap-3 shadow-lg">
                        <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-xs font-semibold">{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 flex items-center gap-3 shadow-lg">
                        <svg class="w-5 h-5 text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-xs font-semibold">{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs shadow-lg">
                        <div class="font-bold mb-1">Terdapat kesalahan pengisian data:</div>
                        <ul class="list-disc pl-5 space-y-1 text-slate-300">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Page Header with Action Button -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Master Data Engine</span>
                        <h1 class="text-2xl font-extrabold text-white mt-1">Daftar Titik Pelabuhan & Hub Logistik (Locations)</h1>
                        <p class="text-xs text-slate-400 mt-1">Titik asal (Origin) dan tujuan (Destination) pengiriman global beserta koordinat peta Leaflet.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-semibold px-3 py-1.5 rounded-full bg-slate-900 border border-slate-800 text-slate-300">
                            Total: {{ count($locations) }} Titik Lokasi
                        </span>
                        @if(Auth::user()->isAdmin())
                            <button type="button" onclick="openCreateLocationModal()"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold tracking-wide transition shadow-lg shadow-indigo-600/25">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Tambah Titik Lokasi
                            </button>
                        @endif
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
                                    @if(Auth::user()->isAdmin())
                                        <th scope="col" class="py-3.5 px-4 text-right">Aksi</th>
                                    @endif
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
                                        @if(Auth::user()->isAdmin())
                                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <!-- Edit Button -->
                                                    <button type="button" title="Edit Titik Lokasi"
                                                        onclick="openEditLocationModal({{ json_encode($location) }})"
                                                        class="p-1.5 rounded-lg bg-slate-800/80 border border-slate-700 text-slate-300 hover:text-indigo-400 hover:border-indigo-500/50 text-xs font-medium transition">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                        </svg>
                                                    </button>

                                                    <!-- Delete Form -->
                                                    <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" class="inline"
                                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus lokasi {{ $location->name }}? Penghapusan hanya berhasil bila lokasi belum pernah digunakan dalam rute pengiriman kargo.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus Lokasi"
                                                            class="p-1.5 rounded-lg bg-slate-800/80 border border-slate-700 text-slate-400 hover:text-rose-400 hover:border-rose-500/50 text-xs font-medium transition">
                                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ Auth::user()->isAdmin() ? 6 : 5 }}" class="py-8 text-center text-slate-500">
                                            Belum ada data lokasi yang terdaftar.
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

    <!-- Modal 1: Tambah Titik Lokasi Baru -->
    @if(Auth::user()->isAdmin())
        <div id="createLocationModal" 
             class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/80 p-3 sm:p-6 transition-opacity"
             onclick="if(event.target === this) closeCreateLocationModal()">
            <div class="min-h-full flex items-start justify-center py-6 sm:py-10">
                <div class="relative w-full max-w-xl rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl overflow-hidden"
                     onclick="event.stopPropagation()">
                    
                    <!-- Fixed Header -->
                    <div class="flex items-center justify-between border-b border-slate-800 px-6 py-4 bg-slate-950/50">
                        <div>
                            <h3 class="text-lg font-bold text-white">Tambah Titik Lokasi / Pelabuhan</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Daftarkan pelabuhan, bandara, atau hub baru beserta titik koordinat peta Leaflet.</p>
                        </div>
                        <button type="button" onclick="closeCreateLocationModal()" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.locations.store') }}">
                        @csrf
                        
                        <div class="p-6 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="create_loc_code" class="block text-xs font-semibold text-slate-300 mb-1.5">Kode UN/LOCODE <span class="text-rose-400">*</span></label>
                                    <input type="text" id="create_loc_code" name="code" required maxlength="50" placeholder="Contoh: IDTPP, SGSIN, NLRTM"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 font-mono uppercase">
                                </div>
                                <div>
                                    <label for="create_loc_type" class="block text-xs font-semibold text-slate-300 mb-1.5">Tipe Fasilitas <span class="text-rose-400">*</span></label>
                                    <select id="create_loc_type" name="type" required
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-indigo-500">
                                        <option value="port" selected>Pelabuhan Laut (Port)</option>
                                        <option value="airport">Bandara Udara (Airport)</option>
                                        <option value="hub">Pusat Hub Logistik (Hub)</option>
                                        <option value="warehouse">Gudang Penyimpanan (Warehouse)</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="create_loc_name" class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Pelabuhan / Lokasi <span class="text-rose-400">*</span></label>
                                <input type="text" id="create_loc_name" name="name" required maxlength="255" placeholder="Contoh: Port of Tanjung Priok"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="create_loc_city" class="block text-xs font-semibold text-slate-300 mb-1.5">Kota <span class="text-rose-400">*</span></label>
                                    <input type="text" id="create_loc_city" name="city" required maxlength="255" placeholder="Contoh: Jakarta Utara"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label for="create_loc_country" class="block text-xs font-semibold text-slate-300 mb-1.5">Negara <span class="text-rose-400">*</span></label>
                                    <input type="text" id="create_loc_country" name="country" required maxlength="255" placeholder="Contoh: Indonesia"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <div>
                                <label for="create_loc_address" class="block text-xs font-semibold text-slate-300 mb-1.5">Alamat Terminal (Opsional)</label>
                                <input type="text" id="create_loc_address" name="address" placeholder="Contoh: Jl. Raya Pelabuhan No. 9"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="create_loc_lat" class="block text-xs font-semibold text-slate-300 mb-1.5">Latitude (-90 s/d 90) <span class="text-rose-400">*</span></label>
                                    <input type="number" step="any" id="create_loc_lat" name="latitude" required min="-90" max="90" placeholder="-6.102500"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 font-mono">
                                </div>
                                <div>
                                    <label for="create_loc_lng" class="block text-xs font-semibold text-slate-300 mb-1.5">Longitude (-180 s/d 180) <span class="text-rose-400">*</span></label>
                                    <input type="number" step="any" id="create_loc_lng" name="longitude" required min="-180" max="180" placeholder="106.883000"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- Fixed Footer -->
                        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-800 bg-slate-950/60">
                            <button type="button" onclick="closeCreateLocationModal()"
                                class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition shadow-lg shadow-indigo-600/25">
                                Simpan Lokasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal 2: Edit Lokasi -->
        <div id="editLocationModal" 
             class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/80 p-3 sm:p-6 transition-opacity"
             onclick="if(event.target === this) closeEditLocationModal()">
            <div class="min-h-full flex items-start justify-center py-6 sm:py-10">
                <div class="relative w-full max-w-xl rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl overflow-hidden"
                     onclick="event.stopPropagation()">
                    
                    <!-- Fixed Header -->
                    <div class="flex items-center justify-between border-b border-slate-800 px-6 py-4 bg-slate-950/50">
                        <div>
                            <h3 class="text-lg font-bold text-white">Edit Data Lokasi</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Perbarui nama, alamat, atau koordinat geografis titik pelabuhan.</p>
                        </div>
                        <button type="button" onclick="closeEditLocationModal()" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form id="editLocationForm" method="POST" action="">
                        @csrf
                        @method('PUT')
                        
                        <div class="p-6 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">Kode UN/LOCODE (Permanen)</label>
                                    <input type="text" id="edit_loc_code" disabled
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/60 border border-slate-800/80 text-xs text-slate-400 font-mono cursor-not-allowed">
                                </div>
                                <div>
                                    <label for="edit_loc_type" class="block text-xs font-semibold text-slate-300 mb-1.5">Tipe Fasilitas <span class="text-rose-400">*</span></label>
                                    <select id="edit_loc_type" name="type" required
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-indigo-500">
                                        <option value="port">Pelabuhan Laut (Port)</option>
                                        <option value="airport">Bandara Udara (Airport)</option>
                                        <option value="hub">Pusat Hub Logistik (Hub)</option>
                                        <option value="warehouse">Gudang Penyimpanan (Warehouse)</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="edit_loc_name" class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Pelabuhan / Lokasi <span class="text-rose-400">*</span></label>
                                <input type="text" id="edit_loc_name" name="name" required maxlength="255"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_loc_city" class="block text-xs font-semibold text-slate-300 mb-1.5">Kota <span class="text-rose-400">*</span></label>
                                    <input type="text" id="edit_loc_city" name="city" required maxlength="255"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label for="edit_loc_country" class="block text-xs font-semibold text-slate-300 mb-1.5">Negara <span class="text-rose-400">*</span></label>
                                    <input type="text" id="edit_loc_country" name="country" required maxlength="255"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <div>
                                <label for="edit_loc_address" class="block text-xs font-semibold text-slate-300 mb-1.5">Alamat Terminal (Opsional)</label>
                                <input type="text" id="edit_loc_address" name="address"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_loc_lat" class="block text-xs font-semibold text-slate-300 mb-1.5">Latitude (-90 s/d 90) <span class="text-rose-400">*</span></label>
                                    <input type="number" step="any" id="edit_loc_lat" name="latitude" required min="-90" max="90"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white font-mono focus:outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label for="edit_loc_lng" class="block text-xs font-semibold text-slate-300 mb-1.5">Longitude (-180 s/d 180) <span class="text-rose-400">*</span></label>
                                    <input type="number" step="any" id="edit_loc_lng" name="longitude" required min="-180" max="180"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white font-mono focus:outline-none focus:border-indigo-500">
                                </div>
                            </div>
                        </div>

                        <!-- Fixed Footer -->
                        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-800 bg-slate-950/60">
                            <button type="button" onclick="closeEditLocationModal()"
                                class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition shadow-lg shadow-indigo-600/25">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function openCreateLocationModal() {
                const modal = document.getElementById('createLocationModal');
                modal.classList.remove('hidden');
                modal.scrollTop = 0;
                document.getElementById('create_loc_code').focus();
            }

            function closeCreateLocationModal() {
                const modal = document.getElementById('createLocationModal');
                modal.classList.add('hidden');
            }

            function openEditLocationModal(location) {
                document.getElementById('edit_loc_code').value = location.code;
                document.getElementById('edit_loc_name').value = location.name;
                document.getElementById('edit_loc_type').value = location.type;
                document.getElementById('edit_loc_city').value = location.city;
                document.getElementById('edit_loc_country').value = location.country;
                document.getElementById('edit_loc_address').value = location.address || '';
                document.getElementById('edit_loc_lat').value = location.latitude;
                document.getElementById('edit_loc_lng').value = location.longitude;

                // Update Form Action URL
                const updateUrl = "{{ url('/admin/locations') }}/" + location.id;
                document.getElementById('editLocationForm').action = updateUrl;

                const modal = document.getElementById('editLocationModal');
                modal.classList.remove('hidden');
                modal.scrollTop = 0;
            }

            function closeEditLocationModal() {
                const modal = document.getElementById('editLocationModal');
                modal.classList.add('hidden');
            }

            // Close on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeCreateLocationModal();
                    closeEditLocationModal();
                }
            });
        </script>
    @endif

</body>
</html>
