@extends('layouts.app')

@section('title', $type === 'in' ? 'Barang Masuk' : ($type === 'out' ? 'Barang Keluar' : 'Semua Transaksi'))
@section('header', $type === 'in' ? 'Transaksi Barang Masuk (Multi-Item)' : ($type === 'out' ? 'Transaksi Barang Keluar (Multi-Item)' : 'Riwayat Transaksi Stok'))

@section('content')
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('transactions.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
            @if($type)
                <input type="hidden" name="type" value="{{ $type }}">
            @endif
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no faktur / tujuan..."
                   class="px-3 py-2 rounded-lg border border-slate-300 w-52">
            <input type="date" name="start_date" value="{{ request('start_date') }}" class="px-3 py-2 rounded-lg border border-slate-300">
            <span class="text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ request('end_date') }}" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white font-medium">Filter</button>
        </form>

        @if(auth()->user()->hasRole(['admin', 'staff_gudang', 'purchasing']))
            <div class="flex items-center gap-2">
                <a href="{{ route('transactions.create', ['type' => 'in']) }}"
                   class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                    + Input Barang Masuk
                </a>
                <a href="{{ route('transactions.create', ['type' => 'out']) }}"
                   class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                    + Input Barang Keluar
                </a>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">No. Faktur</th>
                        <th class="px-4 py-3 text-center">Tipe</th>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Supplier / Tujuan</th>
                        <th class="px-4 py-3 text-center">Jml SKU</th>
                        <th class="px-4 py-3 text-right">Total Qty</th>
                        <th class="px-4 py-3 text-right">Total Nilai</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $trx)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('transactions.show', $trx) }}" class="font-mono font-bold text-indigo-700 hover:underline">
                                    {{ $trx->invoice_number }}
                                </a>
                                @if($trx->purchaseOrder)
                                    <div class="text-[11px] text-emerald-600">Ref: {{ $trx->purchaseOrder->po_number }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $trx->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                                    {{ $trx->type === 'in' ? 'MASUK' : 'KELUAR' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $trx->transaction_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">
                                {{ $trx->type === 'in' ? ($trx->supplier?->name ?? '-') : ($trx->recipient ?? '-') }}
                                <div class="text-slate-400">Oleh: {{ $trx->user?->name }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-medium">{{ $trx->items_count }}</td>
                            <td class="px-4 py-3 text-right font-bold">{{ number_format($trx->total_quantity) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('transactions.show', $trx) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $transactions->links() }}</div>
    </div>
@endsection
