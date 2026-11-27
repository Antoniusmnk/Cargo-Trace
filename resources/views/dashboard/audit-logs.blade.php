<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Audit Logs & Security Trail — CargoTrace</title>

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

    <!-- Top Navigation -->
    <nav class="relative z-20 border-b border-slate-800/80 bg-slate-900/80 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand & Nav Links -->
                <div class="flex items-center gap-6">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-tr from-purple-600 to-indigo-500 flex items-center justify-center shadow-md shadow-purple-500/20">
                            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.5 0 2.5 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1" />
                                <path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.15" />
                                <path d="M12 10V4" />
                                <path d="m8 7 4-3 4 3" />
                                <rect x="7" y="11" width="4" height="3" rx="0.5" />
                                <rect x="13" y="11" width="4" height="3" rx="0.5" />
                            </svg>
                        </div>
                        <span class="text-lg font-extrabold tracking-tight text-white">Cargo<span class="text-purple-400">Trace</span></span>
                    </a>

                    <div class="hidden md:flex items-center gap-2 text-xs font-semibold">
                        <a href="{{ route('admin.dashboard') }}" 
                           class="px-3 py-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            &larr; Kembali ke Dashboard
                        </a>
                        <a href="{{ route('admin.shipments') }}" 
                           class="px-3 py-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            Data Shipments
                        </a>
                        <a href="{{ route('exceptions.index') }}" 
                           class="px-3 py-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            Exception Center
                        </a>
                        <span class="px-3 py-1.5 rounded-lg bg-purple-500/10 text-purple-300 border border-purple-500/30">
                            Audit Logs
                        </span>
                    </div>
                </div>

                <!-- User Profile & Logout -->
                <div class="flex items-center gap-3">
                    @include('partials.notification-bell')

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-purple-500/10 text-purple-300 border border-purple-500/30">
                        Admin Area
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
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 text-xs font-bold text-purple-400 bg-purple-500/10 border border-purple-500/20 px-3 py-1 rounded-full mb-2">
                    <span class="w-2 h-2 rounded-full bg-purple-400"></span>
                    PLATFORM COMPLIANCE & GOVERNANCE
                </div>
                <h1 class="text-2xl font-extrabold text-white tracking-tight">Audit Logs & Security Trail</h1>
                <p class="text-xs text-slate-400 mt-1 max-w-3xl">
                    Pencatatan jejak audit sistem: aktor, tipe aksi domain, entitas terkait, perubahan data (old vs new values), IP address, dan timestamp kejadian secara transparan.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold px-3.5 py-1.5 rounded-full bg-slate-900 border border-slate-800 text-slate-300">
                    Total: {{ $auditLogs->total() }} Log Entries
                </span>
            </div>
        </div>

        <!-- Table Card -->
        <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl backdrop-blur-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[11px] font-semibold">
                        <tr>
                            <th scope="col" class="py-3.5 px-4">Waktu Kejadian</th>
                            <th scope="col" class="py-3.5 px-4">Aktor (Pengguna)</th>
                            <th scope="col" class="py-3.5 px-4">Aksi Domain</th>
                            <th scope="col" class="py-3.5 px-4">Entitas Target</th>
                            <th scope="col" class="py-3.5 px-4">Rincian Perubahan Nilai (Old &rarr; New)</th>
                            <th scope="col" class="py-3.5 px-4 text-right">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 font-normal">
                        @forelse ($auditLogs as $log)
                            @php
                                $actionBadgeClass = match($log->action) {
                                    'STATUS_TRANSITION' => 'bg-sky-500/10 text-sky-300 border-sky-500/30',
                                    'EXCEPTION_REPORTED' => 'bg-rose-500/10 text-rose-300 border-rose-500/30',
                                    'EXCEPTION_RESOLVED' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
                                    'SHIPMENT_CREATED' => 'bg-purple-500/10 text-purple-300 border-purple-500/30',
                                    default => 'bg-slate-700/30 text-slate-300 border-slate-700/50',
                                };
                            @endphp
                            <tr class="hover:bg-slate-800/40 transition">
                                <!-- Time -->
                                <td class="py-3.5 px-4 whitespace-nowrap text-slate-400 font-mono text-[11px]">
                                    {{ $log->created_at->format('d M Y H:i:s') }}
                                </td>

                                <!-- Actor -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($log->user)
                                        <div class="font-semibold text-slate-200">{{ $log->user->name }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $log->user->email }} ({{ strtoupper($log->user->role) }})</div>
                                    @else
                                        <div class="font-semibold text-slate-500">System / Automated</div>
                                    @endif
                                </td>

                                <!-- Action -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $actionBadgeClass }}">
                                        {{ $log->action }}
                                    </span>
                                </td>

                                <!-- Entity -->
                                <td class="py-3.5 px-4 whitespace-nowrap font-mono">
                                    <span class="text-white font-semibold">{{ $log->entity_type }}</span>
                                    <span class="text-purple-400">#{{ $log->entity_id }}</span>
                                </td>

                                <!-- Values -->
                                <td class="py-3.5 px-4 max-w-md">
                                    <div class="space-y-1">
                                        @if(!empty($log->old_values))
                                            <div class="text-[10px] font-mono bg-rose-950/20 text-rose-300 p-1.5 rounded border border-rose-900/30 overflow-x-auto">
                                                <span class="font-bold text-rose-400 block uppercase text-[9px]">Nilai Sebelumnya (Old):</span>
                                                <code>{{ json_encode($log->old_values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code>
                                            </div>
                                        @endif
                                        @if(!empty($log->new_values))
                                            <div class="text-[10px] font-mono bg-emerald-950/20 text-emerald-300 p-1.5 rounded border border-emerald-900/30 overflow-x-auto">
                                                <span class="font-bold text-emerald-400 block uppercase text-[9px]">Nilai Baru (New):</span>
                                                <code>{{ json_encode($log->new_values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code>
                                            </div>
                                        @endif
                                        @if(empty($log->old_values) && empty($log->new_values))
                                            <span class="text-slate-500 text-[11px]">-</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- IP -->
                                <td class="py-3.5 px-4 whitespace-nowrap text-right font-mono text-slate-400 text-[11px]">
                                    {{ $log->ip_address ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 px-4 text-center text-slate-400">
                                    <div class="max-w-xs mx-auto">
                                        <svg class="w-8 h-8 text-slate-600 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <p class="font-medium text-slate-300">Belum ada rekaman jejak audit.</p>
                                        <p class="text-xs text-slate-500 mt-1">Audit log akan tercatat otomatis saat terjadi transisi status atau pelaporan exception.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($auditLogs->hasPages())
                <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    </main>

    <!-- Footer -->
    <footer class="relative z-10 border-t border-slate-900 bg-slate-950/80 py-4 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} CargoTrace Global Logistics Platform &bull; Security & Governance</p>
            <div class="flex items-center gap-4 text-slate-400">
                <span>Milestone P13.3: Audit Trail & In-App Notifications</span>
            </div>
        </div>
    </footer>

</body>
</html>
