@extends('layouts.app')

@section('title', 'Analisis ABC & EOQ/ROP')
@section('header', 'Analisis Persediaan: Metode ABC, EOQ, ROP & Safety Stock')

@section('content')
    {{-- Control Bar --}}
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('analysis.index') }}" class="flex items-center gap-3">
            <label class="text-sm font-medium text-slate-700">Periode Histori Permintaan:</label>
            <select name="period" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="90" @selected($periodDays === 90)>90 Hari (3 Bulan)</option>
                <option value="180" @selected($periodDays === 180)>180 Hari (6 Bulan)</option>
                <option value="365" @selected($periodDays === 365)>365 Hari (1 Tahun)</option>
            </select>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.analysis-pdf', ['period' => $periodDays]) }}"
               class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                Export PDF Analisis
            </a>
            @if(auth()->user()->hasRole(['admin', 'manager', 'purchasing']))
                <form method="POST" action="{{ route('analysis.recalculate') }}">
                    @csrf
                    <input type="hidden" name="period" value="{{ $periodDays }}">
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
                        Sinkronkan Hasil ABC & EOQ/ROP ke Master Barang
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Summary ABC Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach(['A' => ['label' => 'Kelas A (Prioritas Tinggi · ≤ 80%)', 'bg' => 'border-rose-200 bg-rose-50/50', 'badge' => 'bg-rose-600 text-white'], 'B' => ['label' => 'Kelas B (Menengah · 80–95%)', 'bg' => 'border-amber-200 bg-amber-50/50', 'badge' => 'bg-amber-500 text-white'], 'C' => ['label' => 'Kelas C (Rendah · > 95%)', 'bg' => 'border-slate-200 bg-slate-50', 'badge' => 'bg-slate-600 text-white']] as $cls => $meta)
            <div class="p-5 rounded-xl border {{ $meta['bg'] }} shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $meta['badge'] }}">Kelas {{ $cls }}</span>
                    <span class="text-sm font-bold text-slate-700">{{ $analysis['summary'][$cls]['count'] }} SKU</span>
                </div>
                <div class="mt-3 text-lg font-bold text-slate-800">
                    Rp {{ number_format($analysis['summary'][$cls]['value'], 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    Kontribusi Nilai Konsumsi: <strong>{{ $analysis['summary'][$cls]['percentage'] }}%</strong> · {{ $meta['label'] }}
                </div>
            </div>
        @endforeach
    </div>

    {{-- Formula Reference (untuk Presentasi Sidang Skripsi) --}}
    <div class="bg-indigo-950 text-indigo-100 p-5 rounded-xl shadow-sm">
        <h3 class="text-sm font-bold text-white mb-2">Formulasi Matematis yang Diterapkan Sistem</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
            <div class="p-3 rounded-lg bg-white/10">
                <div class="font-bold text-indigo-300 mb-1">1. Analisis ABC (Pareto)</div>
                <div>Nilai Konsumsi = D × Harga Beli. Urutkan menurun, hitung % Kumulatif: A (≤80%), B (80–95%), C (&gt;95%).</div>
            </div>
            <div class="p-3 rounded-lg bg-white/10">
                <div class="font-bold text-indigo-300 mb-1">2. EOQ (Economic Order Qty)</div>
                <div>EOQ = √((2 × D × S) / H), dengan S = biaya pesan/order dan H = % biaya simpan × harga beli.</div>
            </div>
            <div class="p-3 rounded-lg bg-white/10">
                <div class="font-bold text-indigo-300 mb-1">3. Safety Stock (SS)</div>
                <div>SS = (Permintaan Harian Maks − Rata-rata Harian) × Lead Time (L).</div>
            </div>
            <div class="p-3 rounded-lg bg-white/10">
                <div class="font-bold text-indigo-300 mb-1">4. Reorder Point (ROP)</div>
                <div>ROP = (Rata-rata Harian × Lead Time) + Safety Stock. Jika Stok ≤ ROP → Rekomendasi PO.</div>
            </div>
        </div>
    </div>

    {{-- Pareto Chart --}}
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h2 class="font-bold text-slate-800 mb-1">Grafik Kurva Pareto Analisis ABC</h2>
        <p class="text-xs text-slate-500 mb-4">Nilai konsumsi tahunan per barang (Batang) & Persentase Kumulatif (Garis)</p>
        <div class="h-72">
            <canvas id="paretoChart"></canvas>
        </div>
    </div>

    {{-- Full Breakdown Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-bold text-slate-800">Tabel Hasil Perhitungan ABC, EOQ, Safety Stock & ROP</h2>
            <p class="text-xs text-slate-500">Total Nilai Konsumsi Tahunan: <strong>Rp {{ number_format($analysis['grand_total_value'], 0, ',', '.') }}</strong></p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-3 text-left">Kode & Barang</th>
                        <th class="px-3 py-3 text-center">ABC</th>
                        <th class="px-3 py-3 text-right">Demand/Thn (D)</th>
                        <th class="px-3 py-3 text-right">Nilai Konsumsi</th>
                        <th class="px-3 py-3 text-right">Kumulatif</th>
                        <th class="px-3 py-3 text-right">EOQ (Unit)</th>
                        <th class="px-3 py-3 text-right">Frek/Thn</th>
                        <th class="px-3 py-3 text-right">Safety Stock</th>
                        <th class="px-3 py-3 text-right">ROP</th>
                        <th class="px-3 py-3 text-right">Stok Kini</th>
                        <th class="px-3 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($analysis['items'] as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2.5">
                                <a href="{{ route('items.show', $row['item']) }}" class="font-semibold text-indigo-700 hover:underline">
                                    {{ $row['item']->name }}
                                </a>
                                <div class="text-[11px] text-slate-400">{{ $row['item']->code }} · LT: {{ $row['lead_time_days'] }} hari</div>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded-full font-bold {{ $row['abc_class'] === 'A' ? 'bg-rose-100 text-rose-700' : ($row['abc_class'] === 'B' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $row['abc_class'] }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right font-medium">{{ number_format($row['annual_demand']) }}</td>
                            <td class="px-3 py-2.5 text-right">Rp {{ number_format($row['annual_consumption_value'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold">{{ $row['cumulative_percentage'] }}%</td>
                            <td class="px-3 py-2.5 text-right font-bold text-indigo-700">{{ number_format($row['eoq']) }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $row['order_frequency'] }}x</td>
                            <td class="px-3 py-2.5 text-right">{{ number_format($row['safety_stock']) }}</td>
                            <td class="px-3 py-2.5 text-right font-bold text-slate-800">{{ number_format($row['rop']) }}</td>
                            <td class="px-3 py-2.5 text-right font-bold {{ $row['needs_reorder'] ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ number_format($row['item']->current_stock) }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['needs_reorder'])
                                    <a href="{{ route('purchase-orders.create', ['item_id' => $row['item']->id]) }}"
                                       class="inline-block px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold">
                                        Pesan EOQ
                                    </a>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('paretoChart');
    if (!ctx || !window.Chart) return;

    const labels = @json(collect($analysis['items'])->map(fn($r) => $r['item']->code)->values());
    const values = @json(collect($analysis['items'])->map(fn($r) => $r['annual_consumption_value'])->values());
    const cumulatives = @json(collect($analysis['items'])->map(fn($r) => $r['cumulative_percentage'])->values());

    new Chart(ctx, {
        data: {
            labels,
            datasets: [
                {
                    type: 'bar',
                    label: 'Nilai Konsumsi Tahunan (Rp)',
                    data: values,
                    backgroundColor: 'rgba(79, 70, 229, 0.75)',
                    borderRadius: 6,
                    yAxisID: 'y',
                },
                {
                    type: 'line',
                    label: 'Persentase Kumulatif (%)',
                    data: cumulatives,
                    borderColor: '#e11d48',
                    backgroundColor: '#e11d48',
                    tension: 0.25,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, position: 'left' },
                y1: { beginAtZero: true, max: 100, position: 'right', grid: { drawOnChartArea: false } }
            }
        }
    });
});
</script>
@endpush
