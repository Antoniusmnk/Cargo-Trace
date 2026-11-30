<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shipments & Cargo Tracking — Cagra</title>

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
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col relative selection:bg-sky-500 selection:text-white">

    <!-- Background Accents -->
    <div class="fixed inset-0 cargo-grid-pattern pointer-events-none"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[900px] h-[400px] bg-gradient-to-b from-sky-600/10 via-indigo-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <!-- Layout Wrapper Samping (Sidebar + Content) -->
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div id="cagra-main-wrapper" class="flex-1 flex flex-col min-w-0 transition-all duration-300 md:pl-64">
            @include('partials.topbar', ['pageTitle' => 'Data Shipments'])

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
                <div class="font-bold mb-1">Terdapat kesalahan pengisian data pengiriman:</div>
                <ul class="list-disc pl-5 space-y-1 text-slate-300">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-sky-400">Cargo Logistics Tracking &bull; Search & Filter Engine</span>
                <h1 class="text-2xl font-extrabold text-white mt-1">Daftar Pengiriman Kargo (Shipments)</h1>
                <p class="text-xs text-slate-400 mt-1">
                    @if(Auth::user()->isCustomer())
                        Monitoring real-time status seluruh pengiriman dan kontainer kargo milik Anda dengan filter multi-parameter.
                    @else
                        Manajemen dan visibilitas menyeluruh seluruh pergerakan kargo global dalam sistem platform Cagra.
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold px-3 py-1.5 rounded-full bg-slate-900 border border-slate-800 text-slate-300">
                    Total: {{ $shipments->total() }} Pengiriman
                </span>
                @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                    <button type="button" onclick="openCreateShipmentModal()"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold tracking-wide transition shadow-lg shadow-sky-600/25">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Buat Kargo Baru
                    </button>
                @endif
            </div>
        </div>

        @php
            $currentRoute = Auth::user()->isAdmin() 
                ? route('admin.shipments') 
                : (Auth::user()->isOperator() ? route('operator.shipments') : route('customer.shipments'));
            
            $hasActiveFilters = request()->filled('search') 
                || request()->filled('status') 
                || request()->filled('carrier_id') 
                || request()->filled('origin_id') 
                || request()->filled('destination_id') 
                || (request()->has('delayed') && request('delayed') !== '')
                || request()->filled('date_from') 
                || request()->filled('date_to') 
                || (request()->filled('sort_by') && request('sort_by') !== 'newest');
        @endphp

        <!-- Multi-Filter & Search Bar Card -->
        <div class="rounded-2xl bg-slate-900/90 border border-slate-800 p-5 shadow-xl backdrop-blur-md">
            <form method="GET" action="{{ $currentRoute }}" class="space-y-4">
                
                <!-- Row 1: Search, Status, Carrier, Sort By -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    
                    <!-- Search Input -->
                    <div class="relative">
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Pencarian Kata Kunci</label>
                        <div class="relative">
                            <input type="text" 
                                   name="search" 
                                   value="{{ request('search') }}" 
                                   placeholder="Resi, Komoditas, Customer..." 
                                   class="w-full pl-9 pr-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>

                    <!-- Status Filter -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Status Kargo</label>
                        <select name="status" class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <option value="">Semua Status</option>
                            <option value="CREATED" {{ request('status') === 'CREATED' ? 'selected' : '' }}>CREATED</option>
                            <option value="BOOKED" {{ request('status') === 'BOOKED' ? 'selected' : '' }}>BOOKED</option>
                            <option value="PICKED_UP" {{ request('status') === 'PICKED_UP' ? 'selected' : '' }}>PICKED UP</option>
                            <option value="IN_TRANSIT" {{ request('status') === 'IN_TRANSIT' ? 'selected' : '' }}>IN TRANSIT</option>
                            <option value="DELIVERED" {{ request('status') === 'DELIVERED' ? 'selected' : '' }}>DELIVERED</option>
                        </select>
                    </div>

                    <!-- Carrier Filter -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Operator Pelayaran</label>
                        <select name="carrier_id" class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <option value="">Semua Carrier</option>
                            @foreach($carriers as $carrier)
                                <option value="{{ $carrier->id }}" {{ request('carrier_id') == $carrier->id ? 'selected' : '' }}>
                                    {{ $carrier->name }} ({{ $carrier->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Sorting -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Urutkan Berdasarkan</label>
                        <select name="sort_by" class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <option value="newest" {{ request('sort_by') === 'newest' || !request('sort_by') ? 'selected' : '' }}>Terbaru (Created At)</option>
                            <option value="sla_urgent" {{ request('sort_by') === 'sla_urgent' ? 'selected' : '' }}>SLA Paling Mendesak (ETA)</option>
                            <option value="weight_desc" {{ request('sort_by') === 'weight_desc' ? 'selected' : '' }}>Bobot Terberat (Weight)</option>
                            <option value="oldest" {{ request('sort_by') === 'oldest' ? 'selected' : '' }}>Terlama (Created At)</option>
                        </select>
                    </div>

                </div>

                <!-- Row 2: Origin, Destination, Delay Status, Date Range & Action Buttons -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 pt-1">
                    
                    <!-- Origin Port -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Pelabuhan Asal</label>
                        <select name="origin_id" class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <option value="">Semua Asal</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ request('origin_id') == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->name }} ({{ $loc->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Destination Port -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Pelabuhan Tujuan</label>
                        <select name="destination_id" class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <option value="">Semua Tujuan</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ request('destination_id') == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->name }} ({{ $loc->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Delay Status Filter -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Status Jadwal</label>
                        <select name="delayed" class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                            <option value="">Semua Jadwal</option>
                            <option value="0" {{ request('delayed') === '0' ? 'selected' : '' }}>Tepat Waktu (On Time)</option>
                            <option value="1" {{ request('delayed') === '1' ? 'selected' : '' }}>Terlambat (Delayed)</option>
                        </select>
                    </div>

                    <!-- Date From -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Berangkat Dari</label>
                        <input type="date" 
                               name="date_from" 
                               value="{{ request('date_from') }}" 
                               class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                    </div>

                    <!-- Date To -->
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Berangkat Sampai</label>
                        <input type="date" 
                               name="date_to" 
                               value="{{ request('date_to') }}" 
                               class="w-full px-3 py-2 bg-slate-950/80 border border-slate-700/80 rounded-xl text-xs text-white focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition">
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-end gap-2">
                        <button type="submit" 
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-white bg-sky-600 hover:bg-sky-500 shadow-md shadow-sky-600/20 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Filter</span>
                        </button>
                        @if($hasActiveFilters)
                            <a href="{{ $currentRoute }}" 
                               class="inline-flex items-center justify-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800 hover:bg-slate-700 hover:text-white border border-slate-700 transition"
                               title="Reset seluruh filter">
                                Reset
                            </a>
                        @endif
                    </div>

                </div>

            </form>

            <!-- Active Filters Summary Line -->
            <div class="mt-4 pt-3 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="text-slate-400 font-medium">
                    Menampilkan <span class="font-bold text-white">{{ $shipments->firstItem() ?? 0 }}</span> - <span class="font-bold text-white">{{ $shipments->lastItem() ?? 0 }}</span> dari total <span class="font-bold text-sky-400">{{ $shipments->total() }}</span> kargo
                </div>

                @if($hasActiveFilters)
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-slate-500">Filter Aktif:</span>
                        @if(request('search'))
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-sky-500/10 text-sky-300 border border-sky-500/30">
                                Cari: "{{ request('search') }}"
                            </span>
                        @endif
                        @if(request('status'))
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/30">
                                Status: {{ request('status') }}
                            </span>
                        @endif
                        @if(request('carrier_id'))
                            @php $activeCarrier = $carriers->firstWhere('id', request('carrier_id')); @endphp
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-purple-500/10 text-purple-300 border border-purple-500/30">
                                Carrier: {{ $activeCarrier?->name ?? request('carrier_id') }}
                            </span>
                        @endif
                        @if(request('delayed') !== null && request('delayed') !== '')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-500/10 text-amber-300 border border-amber-500/30">
                                Jadwal: {{ request('delayed') === '1' ? 'Terlambat' : 'Tepat Waktu' }}
                            </span>
                        @endif
                        @if(request('date_from') || request('date_to'))
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-teal-500/10 text-teal-300 border border-teal-500/30">
                                Tanggal: {{ request('date_from') ?: 'Awal' }} s/d {{ request('date_to') ?: 'Akhir' }}
                            </span>
                        @endif
                        @if(request('sort_by') && request('sort_by') !== 'newest')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                Sort: {{ request('sort_by') }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- Table Card -->
        <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-950/80 border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[11px] font-semibold">
                        <tr>
                            <th scope="col" class="py-3 px-3">No. Resi</th>
                            <th scope="col" class="py-3 px-3">{{ Auth::user()->isCustomer() ? 'Carrier' : 'Customer & Carrier' }}</th>
                            <th scope="col" class="py-3 px-3">Rute & Muatan</th>
                            <th scope="col" class="py-3 px-3">Waktu & Jadwal</th>
                            <th scope="col" class="py-3 px-3">Status</th>
                            <th scope="col" class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 font-normal">
                        @forelse ($shipments as $shipment)
                            @php
                                $statusBadgeClass = match($shipment->current_status) {
                                    'CREATED' => 'bg-slate-500/10 text-slate-300 border-slate-500/30',
                                    'BOOKED' => 'bg-sky-500/10 text-sky-300 border-sky-500/30',
                                    'PICKED_UP' => 'bg-indigo-500/10 text-indigo-300 border-indigo-500/30',
                                    'IN_TRANSIT' => 'bg-amber-500/10 text-amber-300 border-amber-500/30',
                                    'CUSTOMS_HOLD' => 'bg-rose-500/10 text-rose-300 border-rose-500/30',
                                    'DELIVERED' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
                                    default => 'bg-red-500/10 text-red-300 border-red-500/30',
                                };
                            @endphp
                            <tr class="hover:bg-slate-800/40 transition">
                                <!-- Kolom 1: No. Resi -->
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-2 h-2 rounded-full bg-sky-400"></div>
                                        <a href="{{ route('shipments.tracking.show', $shipment) }}" 
                                           class="font-mono font-bold text-sky-400 hover:text-sky-300 hover:underline text-xs tracking-wider transition"
                                           title="Buka Pelacakan & Timeline">
                                            {{ $shipment->shipment_number }}
                                        </a>
                                    </div>
                                    <span class="text-[10px] text-slate-500 ml-3.5 block">{{ $shipment->items->count() }} Manifest</span>
                                </td>

                                <!-- Kolom 2: Customer & Carrier -->
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if(!Auth::user()->isCustomer())
                                        <div class="font-semibold text-slate-200 truncate max-w-[170px]" title="{{ $shipment->customer?->name ?? 'N/A' }}">
                                            {{ $shipment->customer?->name ?? 'N/A' }}
                                        </div>
                                        <div class="text-[11px] text-slate-400 flex items-center gap-1.5 mt-0.5">
                                            <span class="font-mono font-bold text-sky-400 bg-sky-950/60 px-1 py-0.2 rounded border border-sky-800/40 text-[9px]">
                                                {{ $shipment->carrier?->code ?? '-' }}
                                            </span>
                                            <span class="truncate max-w-[130px]">{{ $shipment->carrier?->name ?? '-' }}</span>
                                        </div>
                                    @else
                                        <div class="font-semibold text-slate-200">{{ $shipment->carrier?->name ?? '-' }}</div>
                                        <span class="inline-block text-[10px] font-mono font-bold text-sky-400 bg-sky-950/60 px-1.5 py-0.5 rounded border border-sky-800/40 mt-0.5">
                                            {{ $shipment->carrier?->code ?? '-' }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Kolom 3: Rute & Muatan -->
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-1 text-xs font-semibold text-slate-200 whitespace-nowrap">
                                        <span>{{ $shipment->origin?->city ?? 'Origin' }}</span>
                                        <span class="text-sky-400">&rarr;</span>
                                        <span>{{ $shipment->destination?->city ?? 'Dest' }}</span>
                                        <span class="text-[10px] font-mono text-slate-500 font-normal">({{ $shipment->origin?->code }}&bull;{{ $shipment->destination?->code }})</span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5 truncate max-w-[190px]" title="{{ $shipment->cargo_type }}">
                                        {{ $shipment->cargo_type }} &bull; <span class="text-slate-500">{{ number_format($shipment->total_weight_kg) }} kg</span>
                                    </div>
                                </td>

                                <!-- Kolom 4: Waktu & Jadwal -->
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="text-xs text-slate-300">
                                        <span class="text-slate-500">ETA:</span> 
                                        <span class="{{ $shipment->is_delayed ? 'text-amber-400 font-semibold' : 'text-slate-200' }}">
                                            {{ \Carbon\Carbon::parse($shipment->estimated_arrival ?? $shipment->expected_arrival)->format('d M Y') }}
                                        </span>
                                        <span class="text-[10px] text-slate-500 ml-1">({{ \Carbon\Carbon::parse($shipment->expected_departure)->format('d M') }})</span>
                                    </div>
                                    <div class="mt-1">
                                        @if($shipment->is_delayed)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $shipment->delay_badge_color }}">
                                                Delayed (+{{ $shipment->delay_hours }}h) [{{ $shipment->delay_severity }}]
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold border bg-emerald-500/10 text-emerald-400 border-emerald-500/30">
                                                <svg class="w-2.5 h-2.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                On Schedule
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Kolom 5: Status -->
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $statusBadgeClass }}">
                                        {{ $shipment->current_status }}
                                    </span>
                                </td>

                                <!-- Kolom 6: Aksi -->
                                <td class="py-3 px-3 whitespace-nowrap text-right">
                                    <a href="{{ route('shipments.tracking.show', $shipment) }}" 
                                       class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-semibold text-sky-400 bg-sky-500/10 hover:bg-sky-500/20 border border-sky-500/30 transition">
                                        Lacak
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 px-4 text-center text-slate-400">
                                    <div class="max-w-xs mx-auto">
                                        <svg class="w-8 h-8 text-slate-600 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                        </svg>
                                        <p class="font-medium">Tidak ada data kargo yang ditemukan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($shipments->hasPages())
                <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                    {{ $shipments->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </main>

            <!-- Footer -->
            <footer class="relative z-10 border-t border-slate-800/80 py-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} Cagra Platform &bull; Global Logistics Visibility
            </footer>
        </div>
    </div>

    <!-- Modal: Buat Kargo / Shipment Baru -->
    @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
        <div id="createShipmentModal" 
             class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-950/80 p-3 sm:p-6 transition-opacity"
             onclick="if(event.target === this) closeCreateShipmentModal()">
            
            <div class="min-h-full flex items-start justify-center py-6 sm:py-10">
                <div class="relative w-full max-w-2xl rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl overflow-hidden"
                     onclick="event.stopPropagation()">
                    
                    <!-- Modal Header (Alami di posisi paling atas kartu, dijamin tidak terpotong) -->
                    <div class="flex items-center justify-between border-b border-slate-800 px-6 py-4 bg-slate-950/50">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-sky-500/10 text-sky-400 border border-sky-500/20">Operational Dispatch</span>
                                <span class="text-xs text-slate-500 font-mono">Resi Otomatis</span>
                            </div>
                            <h3 class="text-lg font-bold text-white mt-1">Buat Pengiriman Kargo Baru</h3>
                            <p class="text-xs text-slate-400">Daftarkan muatan kargo baru dan tentukan rute pelabuhan serta manifest barang.</p>
                        </div>
                        <button type="button" onclick="closeCreateShipmentModal()" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    @php
                        $storeRoute = Auth::user()->isAdmin() ? route('admin.shipments.store') : route('operator.shipments.store');
                    @endphp

                    <form method="POST" action="{{ $storeRoute }}">
                        @csrf

                        <div class="p-6 space-y-6">
                            <!-- Bagian 1: Rute & Mitra Pengiriman -->
                            <div class="space-y-3">
                                <div class="text-xs font-bold uppercase tracking-wider text-sky-400 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                                    1. Rute & Mitra Logistik
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="create_customer_id" class="block text-xs font-semibold text-slate-300 mb-1.5">Customer Pemilik Kargo <span class="text-rose-400">*</span></label>
                                        <select id="create_customer_id" name="customer_id" required
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                            <option value="">-- Pilih Customer --</option>
                                            @foreach($customers as $c)
                                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->email }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="create_carrier_id" class="block text-xs font-semibold text-slate-300 mb-1.5">Operator Kapal / Carrier <span class="text-rose-400">*</span></label>
                                        <select id="create_carrier_id" name="carrier_id" required
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                            <option value="">-- Pilih Operator Aktif --</option>
                                            @foreach($carriers as $cr)
                                                <option value="{{ $cr->id }}">{{ $cr->name }} ({{ $cr->code }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="create_origin_id" class="block text-xs font-semibold text-slate-300 mb-1.5">Pelabuhan Asal (Origin) <span class="text-rose-400">*</span></label>
                                        <select id="create_origin_id" name="origin_id" required
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                            <option value="">-- Pilih Pelabuhan Asal --</option>
                                            @foreach($locations as $loc)
                                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }} - {{ $loc->city }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="create_destination_id" class="block text-xs font-semibold text-slate-300 mb-1.5">Pelabuhan Tujuan (Destination) <span class="text-rose-400">*</span></label>
                                        <select id="create_destination_id" name="destination_id" required
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                            <option value="">-- Pilih Pelabuhan Tujuan --</option>
                                            @foreach($locations as $loc)
                                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }} - {{ $loc->city }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label for="create_cargo_type" class="block text-xs font-semibold text-slate-300 mb-1.5">Kategori Muatan (Cargo Type) <span class="text-rose-400">*</span></label>
                                    <input type="text" id="create_cargo_type" name="cargo_type" required maxlength="255" placeholder="Contoh: Electronics, Consumer Goods, Automotive Parts"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-sky-500">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="create_departure" class="block text-xs font-semibold text-slate-300 mb-1.5">Jadwal Keberangkatan (ETD) <span class="text-rose-400">*</span></label>
                                        <input type="datetime-local" id="create_departure" name="expected_departure" required
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                    </div>

                                    <div>
                                        <label for="create_arrival" class="block text-xs font-semibold text-slate-300 mb-1.5">Estimasi Tiba (ETA) <span class="text-rose-400">*</span></label>
                                        <input type="datetime-local" id="create_arrival" name="expected_arrival" required
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                    </div>
                                </div>

                                <div>
                                    <label for="create_notes" class="block text-xs font-semibold text-slate-300 mb-1.5">Catatan Operasional (Opsional)</label>
                                    <textarea id="create_notes" name="notes" rows="2" placeholder="Instruksi penanganan khusus atau nomor referensi internal..."
                                        class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-sky-500"></textarea>
                                </div>
                            </div>

                            <!-- Bagian 2: Manifest Barang Kargo -->
                            <div class="space-y-3 pt-3 border-t border-slate-800">
                                <div class="text-xs font-bold uppercase tracking-wider text-sky-400 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                                    2. Manifest Barang Kargo (Cargo Item)
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-2">
                                        <label for="create_item_name" class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Barang / Deskripsi Muatan <span class="text-rose-400">*</span></label>
                                        <input type="text" id="create_item_name" name="item_name" required maxlength="255" placeholder="Contoh: Server Hardware & Network Switches"
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-sky-500">
                                    </div>

                                    <div>
                                        <label for="create_package_type" class="block text-xs font-semibold text-slate-300 mb-1.5">Tipe Kemasan <span class="text-rose-400">*</span></label>
                                        <input type="text" id="create_package_type" name="package_type" required maxlength="100" placeholder="Pallet, Box, Crate, Drum"
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-sky-500">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label for="create_quantity" class="block text-xs font-semibold text-slate-300 mb-1.5">Jumlah Koli / Unit <span class="text-rose-400">*</span></label>
                                        <input type="number" id="create_quantity" name="quantity" required min="1" value="1"
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                    </div>

                                    <div>
                                        <label for="create_weight" class="block text-xs font-semibold text-slate-300 mb-1.5">Berat Kargo (kg) <span class="text-rose-400">*</span></label>
                                        <input type="number" step="any" id="create_weight" name="weight_kg" required min="0" placeholder="Contoh: 1250.00"
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                    </div>

                                    <div>
                                        <label for="create_volume" class="block text-xs font-semibold text-slate-300 mb-1.5">Volume (CBM) <span class="text-rose-400">*</span></label>
                                        <input type="number" step="any" id="create_volume" name="volume_cbm" required min="0" placeholder="Contoh: 4.50"
                                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-sky-500">
                                    </div>
                                </div>

                                <div>
                                    <label for="create_hs_code" class="block text-xs font-semibold text-slate-300 mb-1.5">Kode HS Bea Cukai (Opsional)</label>
                                    <input type="text" id="create_hs_code" name="hs_code" maxlength="50" placeholder="Contoh: 8471.50"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-sky-500 font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- Modal Footer -->
                        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-800 bg-slate-950/60">
                            <button type="button" onclick="closeCreateShipmentModal()"
                                class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition shadow-lg shadow-sky-600/25">
                                Terbitkan Kargo Baru
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function openCreateShipmentModal() {
                // Set default departure to now and arrival to 7 days from now
                const now = new Date();
                const depString = now.toISOString().slice(0, 16);
                
                const sevenDaysLater = new Date(now.getTime() + (7 * 24 * 60 * 60 * 1000));
                const arrString = sevenDaysLater.toISOString().slice(0, 16);

                const depInput = document.getElementById('create_departure');
                const arrInput = document.getElementById('create_arrival');

                if (depInput && !depInput.value) depInput.value = depString;
                if (arrInput && !arrInput.value) arrInput.value = arrString;

                const modal = document.getElementById('createShipmentModal');
                modal.classList.remove('hidden');
                modal.scrollTop = 0;
            }

            function closeCreateShipmentModal() {
                const modal = document.getElementById('createShipmentModal');
                modal.classList.add('hidden');
            }

            // Close on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeCreateShipmentModal();
                }
            });
        </script>
    @endif

</body>
</html>
