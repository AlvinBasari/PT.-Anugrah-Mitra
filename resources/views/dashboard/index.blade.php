@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard Analitik Persediaan')

@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-400">Total SKU / Jenis Barang</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-slate-800">{{ number_format($totalItems) }}</span>
                <span class="text-xs text-slate-500">{{ number_format($totalStockUnits) }} total unit</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-400">Total Valuasi Aset Gudang</div>
            <div class="mt-2 text-2xl font-bold text-indigo-700">
                Rp {{ number_format($totalInventoryValue, 0, ',', '.') }}
            </div>
            <div class="text-xs text-slate-500 mt-1">Berdasarkan harga beli saat ini</div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-400">Stok Kritis (≤ ROP / Min)</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold {{ $criticalItems->count() > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    {{ $criticalItems->count() }}
                </span>
                @if($criticalItems->count() > 0 && auth()->user()->hasRole(['admin', 'purchasing', 'staff_gudang']))
                    <a href="{{ route('purchase-orders.create', ['from_rop' => 1]) }}"
                       class="text-xs font-semibold text-indigo-600 hover:underline">
                        Buat PO EOQ &rarr;
                    </a>
                @endif
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-400">Purchase Order Aktif</div>
            <div class="mt-2 flex items-baseline gap-4">
                <div>
                    <span class="text-2xl font-bold text-amber-600">{{ $pendingPoCount }}</span>
                    <span class="text-xs text-slate-500">Pending</span>
                </div>
                <div>
                    <span class="text-2xl font-bold text-emerald-600">{{ $approvedPoCount }}</span>
                    <span class="text-xs text-slate-500">Siap Terima</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-bold text-slate-800">Tren Pergerakan Stok (6 Bulan Terakhir)</h2>
                    <p class="text-xs text-slate-500">Perbandingan total unit barang masuk vs barang keluar</p>
                </div>
                <a href="{{ route('reports.index') }}" class="text-xs text-indigo-600 font-medium hover:underline">Lihat Laporan</a>
            </div>
            <div class="h-64">
                <canvas id="movementChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-bold text-slate-800">Klasifikasi ABC (Pareto)</h2>
                    <p class="text-xs text-slate-500">Distribusi SKU berdasarkan nilai konsumsi</p>
                </div>
                <a href="{{ route('analysis.index') }}" class="text-xs text-indigo-600 font-medium hover:underline">Detail ABC</a>
            </div>
            <div class="h-52 flex items-center justify-center">
                <canvas id="abcChart"></canvas>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2 rounded-lg bg-rose-50 text-rose-700 font-semibold">Kelas A: {{ $abcCounts['A'] }}</div>
                <div class="p-2 rounded-lg bg-amber-50 text-amber-700 font-semibold">Kelas B: {{ $abcCounts['B'] }}</div>
                <div class="p-2 rounded-lg bg-slate-100 text-slate-700 font-semibold">Kelas C: {{ $abcCounts['C'] }}</div>
            </div>
        </div>
    </div>

    {{-- Critical ROP Table + Recent Transactions --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-slate-800">Peringatan Reorder Point (ROP)</h2>
                    <p class="text-xs text-slate-500">Barang yang perlu segera dipesan ulang dengan jumlah EOQ</p>
                </div>
                @if(auth()->user()->hasRole(['admin', 'purchasing', 'staff_gudang']))
                    <a href="{{ route('purchase-orders.create', ['from_rop' => 1]) }}"
                       class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                        + Auto PO dari ROP
                    </a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Barang</th>
                            <th class="px-4 py-2.5 text-center">ABC</th>
                            <th class="px-4 py-2.5 text-right">Stok</th>
                            <th class="px-4 py-2.5 text-right">ROP</th>
                            <th class="px-4 py-2.5 text-right">Rekom. EOQ</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($criticalItems as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-800">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $item->code }} · {{ $item->supplier?->name }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $item->abc_class === 'A' ? 'bg-rose-100 text-rose-700' : ($item->abc_class === 'B' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700') }}">
                                        {{ $item->abc_class ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-bold text-rose-600">{{ $item->current_stock }} {{ $item->unit }}</td>
                                <td class="px-4 py-2.5 text-right text-slate-600">{{ $item->effectiveThreshold() }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-indigo-700">{{ $item->eoq_qty ?: '-' }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    @if(auth()->user()->hasRole(['admin', 'purchasing', 'staff_gudang']))
                                        <a href="{{ route('purchase-orders.create', ['item_id' => $item->id]) }}"
                                           class="text-xs font-semibold text-indigo-600 hover:underline">Pesan</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-400">Semua stok berada di atas batas aman ROP.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-slate-800">Transaksi Terakhir</h2>
                    <p class="text-xs text-slate-500">Aktivitas barang masuk & keluar terbaru</p>
                </div>
                <a href="{{ route('transactions.index') }}" class="text-xs text-indigo-600 font-medium hover:underline">Semua Transaksi</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">No. Faktur</th>
                            <th class="px-4 py-2.5 text-center">Tipe</th>
                            <th class="px-4 py-2.5 text-right">Qty</th>
                            <th class="px-4 py-2.5 text-right">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentTransactions as $trx)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5">
                                    <a href="{{ route('transactions.show', $trx) }}" class="font-medium text-indigo-600 hover:underline">
                                        {{ $trx->invoice_number }}
                                    </a>
                                    <div class="text-xs text-slate-400">{{ $trx->user?->name }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $trx->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                                        {{ $trx->type === 'in' ? 'Masuk' : 'Keluar' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold">{{ number_format($trx->total_quantity) }}</td>
                                <td class="px-4 py-2.5 text-right text-slate-500 text-xs">{{ $trx->transaction_date->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const moveCtx = document.getElementById('movementChart');
    if (moveCtx && window.Chart) {
        new Chart(moveCtx, {
            type: 'bar',
            data: {
                labels: @json($months),
                datasets: [
                    {
                        label: 'Barang Masuk (Unit)',
                        data: @json($inboundSeries),
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Barang Keluar (Unit)',
                        data: @json($outboundSeries),
                        backgroundColor: 'rgba(99, 102, 241, 0.85)',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const abcCtx = document.getElementById('abcChart');
    if (abcCtx && window.Chart) {
        new Chart(abcCtx, {
            type: 'doughnut',
            data: {
                labels: ['Kelas A (Prioritas Tinggi)', 'Kelas B (Menengah)', 'Kelas C (Rendah)'],
                datasets: [{
                    data: [@json($abcCounts['A']), @json($abcCounts['B']), @json($abcCounts['C'])],
                    backgroundColor: ['#e11d48', '#f59e0b', '#64748b'],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                cutout: '65%'
            }
        });
    }
});
</script>
@endpush
