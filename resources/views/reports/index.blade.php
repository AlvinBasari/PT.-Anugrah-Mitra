@extends('layouts.app')

@section('title', 'Laporan')
@section('header', 'Pusat Laporan & Export (PDF / Excel)')

@section('content')
    {{-- Quick Export Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-slate-800">Laporan Stok Persediaan</h3>
                <p class="text-xs text-slate-500 mt-1">Rekap seluruh master barang, valuasi aset, kelas ABC, ROP & EOQ.</p>
            </div>
            <div class="mt-4 flex gap-2">
                <a href="{{ route('reports.stock-pdf') }}" class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Export PDF</a>
                <a href="{{ route('reports.stock-excel') }}" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Export Excel (CSV)</a>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-slate-800">Laporan Analisis ABC & EOQ/ROP</h3>
                <p class="text-xs text-slate-500 mt-1">Dokumen resmi hasil perhitungan metode ilmiah persediaan (siap lampiran skripsi).</p>
            </div>
            <div class="mt-4">
                <a href="{{ route('reports.analysis-pdf', ['period' => 180]) }}" class="inline-block px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                    Export PDF Analisis
                </a>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-slate-800">Laporan Transaksi Periode</h3>
                <p class="text-xs text-slate-500 mt-1">Rekap barang masuk & keluar sesuai filter tanggal di bawah.</p>
            </div>
            <div class="mt-4">
                <a href="{{ route('reports.transactions-pdf', ['start_date' => $startDate, 'end_date' => $endDate, 'type' => $type]) }}"
                   class="inline-block px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                    Export PDF Transaksi
                </a>
            </div>
        </div>
    </div>

    {{-- Filter Transaksi --}}
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-3 text-sm">
            <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-lg border border-slate-300 px-3 py-2">
            <span class="text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-lg border border-slate-300 px-3 py-2">
            <select name="type" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Masuk & Keluar</option>
                <option value="in" @selected($type === 'in')>Barang Masuk</option>
                <option value="out" @selected($type === 'out')>Barang Keluar</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Tampilkan</button>
        </form>
    </div>

    {{-- Summary Metrics --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-400">Total Unit Masuk</div>
            <div class="text-xl font-bold text-emerald-600">{{ number_format($summary['total_in_qty']) }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-400">Total Unit Keluar</div>
            <div class="text-xl font-bold text-orange-600">{{ number_format($summary['total_out_qty']) }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-400">Nilai Barang Masuk</div>
            <div class="text-lg font-bold text-slate-800">Rp {{ number_format($summary['total_in_amount'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-xs text-slate-400">Nilai Barang Keluar</div>
            <div class="text-lg font-bold text-slate-800">Rp {{ number_format($summary['total_out_amount'], 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">No. Faktur</th>
                        <th class="px-4 py-3 text-center">Tipe</th>
                        <th class="px-4 py-3 text-left">Supplier / Tujuan</th>
                        <th class="px-4 py-3 text-right">Qty</th>
                        <th class="px-4 py-3 text-right">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $trx)
                        <tr>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ $trx->transaction_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 font-mono font-semibold text-indigo-700">
                                <a href="{{ route('transactions.show', $trx) }}">{{ $trx->invoice_number }}</a>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $trx->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                                    {{ strtoupper($trx->type === 'in' ? 'Masuk' : 'Keluar') }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $trx->type === 'in' ? ($trx->supplier?->name ?? '-') : ($trx->recipient ?? '-') }}</td>
                            <td class="px-4 py-2.5 text-right font-bold">{{ number_format($trx->total_quantity) }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Tidak ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
