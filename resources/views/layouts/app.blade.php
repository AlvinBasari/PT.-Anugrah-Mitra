<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Sistem Persediaan PT. Anugrah Mitra Teknologi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased" x-data="{ sidebarOpen: false, notifOpen: false }">
    <div class="min-h-screen flex">
        {{-- Mobile Backdrop --}}
        <div x-show="sidebarOpen" @click="sidebarOpen = false" x-transition.opacity
             class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" style="display: none;"></div>

        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-200 flex flex-col transition-transform duration-200 ease-in-out shrink-0">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-indigo-500 text-white flex items-center justify-center font-bold text-lg shadow">
                    AM
                </div>
                <div class="leading-tight">
                    <div class="font-bold text-white text-sm">PT. Anugrah Mitra</div>
                    <div class="text-[11px] text-indigo-300">Inventory ABC & EOQ/ROP</div>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Dashboard</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Metode Ilmiah
                </div>
                <a href="{{ route('analysis.index') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-lg {{ request()->routeIs('analysis.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Analisis ABC & EOQ/ROP</span>
                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300">Skripsi</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Master Data
                </div>
                <a href="{{ route('items.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('items.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Data Barang & QR</span>
                </a>
                @if(auth()->user()->canManageMaster())
                    <a href="{{ route('categories.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('categories.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Kategori Barang</span>
                    </a>
                    <a href="{{ route('suppliers.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('suppliers.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Data Supplier</span>
                    </a>
                @endif

                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Operasional Gudang
                </div>
                <a href="{{ route('transactions.index', ['type' => 'in']) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('transactions.*') && request('type') === 'in' ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Barang Masuk</span>
                </a>
                <a href="{{ route('transactions.index', ['type' => 'out']) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('transactions.*') && request('type') === 'out' ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Barang Keluar</span>
                </a>
                <a href="{{ route('purchase-orders.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('purchase-orders.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Purchase Order (PO)</span>
                </a>
                <a href="{{ route('stock-opnames.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('stock-opnames.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Stock Opname</span>
                </a>

                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Laporan & Kontrol
                </div>
                <a href="{{ route('reports.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>Laporan PDF & Excel</span>
                </a>
                @if(auth()->user()->hasRole(['admin', 'manager']))
                    <a href="{{ route('activity-logs.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('activity-logs.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Audit Trail / Log</span>
                    </a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('users.*') ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Manajemen User</span>
                    </a>
                @endif
            </nav>

            <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
                <div class="font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                <div class="text-indigo-300 mb-2">{{ auth()->user()->roleLabel() }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-1.5 px-3 rounded-md bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white transition text-center">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200 px-4 lg:px-8 py-3.5 flex items-center justify-between sticky top-0 z-20">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="text-lg font-bold text-slate-800">@yield('header', 'Dashboard')</h1>
                </div>

                <div class="flex items-center gap-4">
                    {{-- Notifications Bell --}}
                    @php
                        $unreadNotifs = auth()->user()->unreadNotifications()->take(6)->get();
                        $unreadCount = auth()->user()->unreadNotifications()->count();
                    @endphp
                    <div class="relative">
                        <button @click="notifOpen = !notifOpen" class="relative p-2 rounded-lg hover:bg-slate-100 text-slate-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if($unreadCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 bg-rose-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div x-show="notifOpen" @click.away="notifOpen = false" x-transition style="display: none;"
                             class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-slate-200 overflow-hidden z-50">
                            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-700">Notifikasi Stok Kritis (ROP)</span>
                                @if($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] text-indigo-600 hover:underline">Tandai dibaca</button>
                                    </form>
                                @endif
                            </div>
                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                @forelse($unreadNotifs as $notif)
                                    <div class="p-3 text-xs hover:bg-slate-50">
                                        <p class="text-slate-700">{{ $notif->data['message'] ?? 'Peringatan stok' }}</p>
                                        <span class="text-[10px] text-slate-400">{{ $notif->created_at->diffForHumans() }}</span>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-xs text-slate-400">Tidak ada notifikasi baru.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-8 space-y-6">
                @if(session('success'))
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                        <div class="font-semibold mb-1">Terdapat kesalahan input:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
