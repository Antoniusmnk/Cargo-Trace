<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Master Data Carriers — Cagra</title>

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
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[900px] h-[400px] bg-gradient-to-b from-purple-600/10 via-indigo-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Layout Wrapper Samping (Sidebar + Content) -->
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div id="cagra-main-wrapper" class="flex-1 flex flex-col min-w-0 transition-all duration-300 md:pl-64">
            @include('partials.topbar', ['pageTitle' => 'Master Data Carriers'])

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
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-400">Master Data Engine</span>
                        <h1 class="text-2xl font-extrabold text-white mt-1">Daftar Operator Pelayaran (Carriers)</h1>
                        <p class="text-xs text-slate-400 mt-1">Operator logistik laut, udara, & darat yang terintegrasi pada jaringan pelacakan kargo.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-semibold px-3 py-1.5 rounded-full bg-slate-900 border border-slate-800 text-slate-300">
                            Total: {{ count($carriers) }} Operator
                        </span>
                        @if(Auth::user()->isAdmin())
                            <button type="button" onclick="openCreateCarrierModal()"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold tracking-wide transition shadow-lg shadow-purple-600/25">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Tambah Operator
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
                                    <th scope="col" class="py-3.5 px-4">Kode</th>
                                    <th scope="col" class="py-3.5 px-4">Nama Operator</th>
                                    <th scope="col" class="py-3.5 px-4">Email Kontak</th>
                                    <th scope="col" class="py-3.5 px-4">Nomor Telepon</th>
                                    <th scope="col" class="py-3.5 px-4">Status</th>
                                    @if(Auth::user()->isAdmin())
                                        <th scope="col" class="py-3.5 px-4 text-right">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/80 font-normal">
                                @forelse($carriers as $carrier)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="py-3 px-4 font-mono font-bold text-white">{{ $carrier->code }}</td>
                                        <td class="py-3 px-4 font-semibold text-slate-200">
                                            {{ $carrier->name }}
                                            @if(isset($carrier->shipments_count) && $carrier->shipments_count > 0)
                                                <span class="block text-[10px] text-slate-500 font-normal mt-0.5">{{ $carrier->shipments_count }} kargo aktif</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-slate-400">{{ $carrier->contact_email ?? '-' }}</td>
                                        <td class="py-3 px-4 text-slate-400">{{ $carrier->phone ?? '-' }}</td>
                                        <td class="py-3 px-4">
                                            @if($carrier->status === 'active')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                                    ACTIVE
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-800 text-slate-400 border border-slate-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                                    INACTIVE
                                                </span>
                                            @endif
                                        </td>
                                        @if(Auth::user()->isAdmin())
                                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <!-- Toggle Status Form -->
                                                    <form method="POST" action="{{ route('admin.carriers.toggle-status', $carrier) }}" class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" 
                                                            title="{{ $carrier->status === 'active' ? 'Nonaktifkan Operator (sembunyikan dari kargo baru)' : 'Aktifkan Kembali Operator' }}"
                                                            class="p-1.5 rounded-lg border text-xs font-medium transition {{ $carrier->status === 'active' ? 'bg-slate-800/80 border-slate-700 text-slate-300 hover:text-amber-400 hover:border-amber-500/50' : 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400 hover:bg-emerald-500/20' }}">
                                                            @if($carrier->status === 'active')
                                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                            @else
                                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                            @endif
                                                        </button>
                                                    </form>

                                                    <!-- Edit Button -->
                                                    <button type="button" title="Edit Data Operator"
                                                        onclick="openEditCarrierModal({{ json_encode($carrier) }})"
                                                        class="p-1.5 rounded-lg bg-slate-800/80 border border-slate-700 text-slate-300 hover:text-purple-400 hover:border-purple-500/50 text-xs font-medium transition">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                        </svg>
                                                    </button>

                                                    <!-- Delete Form -->
                                                    <form method="POST" action="{{ route('admin.carriers.destroy', $carrier) }}" class="inline"
                                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus operator {{ $carrier->name }}? Penghapusan hanya berhasil bila operator belum memiliki riwayat kargo.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus Operator"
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
                                            Belum ada data carrier yang terdaftar.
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
                &copy; {{ date('Y') }} Cagra Platform &bull; Master Data Management
            </footer>
        </div>
    </div>

    <!-- Modal 1: Tambah Operator Baru -->
    @if(Auth::user()->isAdmin())
        <div id="createCarrierModal" 
             class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/80 p-3 sm:p-6 transition-opacity"
             onclick="if(event.target === this) closeCreateCarrierModal()">
            <div class="min-h-full flex items-start justify-center py-6 sm:py-10">
                <div class="relative w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl overflow-hidden"
                     onclick="event.stopPropagation()">
                    
                    <!-- Fixed Header -->
                    <div class="flex items-center justify-between border-b border-slate-800 px-6 py-4 bg-slate-950/50">
                        <div>
                            <h3 class="text-lg font-bold text-white">Tambah Operator Baru</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Daftarkan operator kapal, pesawat, atau kargo darat baru ke dalam sistem.</p>
                        </div>
                        <button type="button" onclick="closeCreateCarrierModal()" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.carriers.store') }}">
                        @csrf
                        
                        <div class="p-6 space-y-4">
                            <div>
                                <label for="create_code" class="block text-xs font-semibold text-slate-300 mb-1.5">Kode Operator (Unik) <span class="text-rose-400">*</span></label>
                                <input type="text" id="create_code" name="code" required maxlength="50" placeholder="Contoh: EVERGREEN, MAEU, ONE"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500 font-mono uppercase">
                            </div>

                            <div>
                                <label for="create_name" class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Operator / Maskapai <span class="text-rose-400">*</span></label>
                                <input type="text" id="create_name" name="name" required maxlength="255" placeholder="Contoh: Evergreen Marine Corporation"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="create_email" class="block text-xs font-semibold text-slate-300 mb-1.5">Email Kontak</label>
                                    <input type="email" id="create_email" name="contact_email" placeholder="ops@evergreen.com"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500">
                                </div>
                                <div>
                                    <label for="create_phone" class="block text-xs font-semibold text-slate-300 mb-1.5">Nomor Telepon</label>
                                    <input type="text" id="create_phone" name="phone" placeholder="+62-21-5550199"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500">
                                </div>
                            </div>

                            <div>
                                <label for="create_status" class="block text-xs font-semibold text-slate-300 mb-1.5">Status Awal</label>
                                <select id="create_status" name="status"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-purple-500">
                                    <option value="active" selected>ACTIVE (Aktif & dapat dipilih untuk kargo)</option>
                                    <option value="inactive">INACTIVE (Nonaktif sementara)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Fixed Footer -->
                        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-800 bg-slate-950/60">
                            <button type="button" onclick="closeCreateCarrierModal()"
                                class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold transition shadow-lg shadow-purple-600/25">
                                Simpan Operator
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal 2: Edit Operator -->
        <div id="editCarrierModal" 
             class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/80 p-3 sm:p-6 transition-opacity"
             onclick="if(event.target === this) closeEditCarrierModal()">
            <div class="min-h-full flex items-start justify-center py-6 sm:py-10">
                <div class="relative w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl overflow-hidden"
                     onclick="event.stopPropagation()">
                    
                    <!-- Fixed Header -->
                    <div class="flex items-center justify-between border-b border-slate-800 px-6 py-4 bg-slate-950/50">
                        <div>
                            <h3 class="text-lg font-bold text-white">Edit Data Operator</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Perbarui informasi kontak atau status operasional operator.</p>
                        </div>
                        <button type="button" onclick="closeEditCarrierModal()" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form id="editCarrierForm" method="POST" action="">
                        @csrf
                        @method('PUT')
                        
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-400 mb-1.5">Kode Operator (Permanen)</label>
                                <input type="text" id="edit_code" disabled
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/60 border border-slate-800/80 text-xs text-slate-400 font-mono cursor-not-allowed">
                            </div>

                            <div>
                                <label for="edit_name" class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Operator / Maskapai <span class="text-rose-400">*</span></label>
                                <input type="text" id="edit_name" name="name" required maxlength="255"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_email" class="block text-xs font-semibold text-slate-300 mb-1.5">Email Kontak</label>
                                    <input type="email" id="edit_email" name="contact_email"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500">
                                </div>
                                <div>
                                    <label for="edit_phone" class="block text-xs font-semibold text-slate-300 mb-1.5">Nomor Telepon</label>
                                    <input type="text" id="edit_phone" name="phone"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-purple-500">
                                </div>
                            </div>

                            <div>
                                <label for="edit_status" class="block text-xs font-semibold text-slate-300 mb-1.5">Status Operasional</label>
                                <select id="edit_status" name="status" required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-purple-500">
                                    <option value="active">ACTIVE (Aktif)</option>
                                    <option value="inactive">INACTIVE (Nonaktif)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Fixed Footer -->
                        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-800 bg-slate-950/60">
                            <button type="button" onclick="closeEditCarrierModal()"
                                class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold transition shadow-lg shadow-purple-600/25">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function openCreateCarrierModal() {
                const modal = document.getElementById('createCarrierModal');
                modal.classList.remove('hidden');
                modal.scrollTop = 0;
                document.getElementById('create_code').focus();
            }

            function closeCreateCarrierModal() {
                const modal = document.getElementById('createCarrierModal');
                modal.classList.add('hidden');
            }

            function openEditCarrierModal(carrier) {
                document.getElementById('edit_code').value = carrier.code;
                document.getElementById('edit_name').value = carrier.name;
                document.getElementById('edit_email').value = carrier.contact_email || '';
                document.getElementById('edit_phone').value = carrier.phone || '';
                document.getElementById('edit_status').value = carrier.status;

                // Update Form Action URL
                const updateUrl = "{{ url('/admin/carriers') }}/" + carrier.id;
                document.getElementById('editCarrierForm').action = updateUrl;

                const modal = document.getElementById('editCarrierModal');
                modal.classList.remove('hidden');
                modal.scrollTop = 0;
            }

            function closeEditCarrierModal() {
                const modal = document.getElementById('editCarrierModal');
                modal.classList.add('hidden');
            }

            // Close on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeCreateCarrierModal();
                    closeEditCarrierModal();
                }
            });
        </script>
    @endif

</body>
</html>
