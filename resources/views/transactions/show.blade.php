@extends('layouts.app')

@section('title', $transaction->invoice_number)
@section('header', 'Detail Faktur Transaksi')

@section('content')
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div>
                <div class="text-xs text-slate-400">Nomor Faktur</div>
                <h2 class="text-xl font-bold font-mono text-slate-800">{{ $transaction->invoice_number }}</h2>
                <div class="text-xs text-slate-500 mt-1">
                    Tanggal: {{ $transaction->transaction_date->format('d F Y') }} · Petugas: {{ $transaction->user?->name }}
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $transaction->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                    {{ $transaction->type === 'in' ? 'BARANG MASUK' : 'BARANG KELUAR' }}
                </span>
                <button onclick="window.print()" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">
                    Cetak Faktur
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @if($transaction->type === 'in')
                <div><span class="text-slate-400 block text-xs">Supplier</span><strong>{{ $transaction->supplier?->name ?? '-' }}</strong></div>
                <div><span class="text-slate-400 block text-xs">Referensi PO</span><strong>{{ $transaction->purchaseOrder?->po_number ?? '-' }}</strong></div>
            @else
                <div><span class="text-slate-400 block text-xs">Penerima / Tujuan</span><strong>{{ $transaction->recipient ?? '-' }}</strong></div>
            @endif
            <div><span class="text-slate-400 block text-xs">Catatan</span><span>{{ $transaction->notes ?? '-' }}</span></div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Kode & Barang</th>
                        <th class="px-4 py-2.5 text-right">Qty</th>
                        <th class="px-4 py-2.5 text-right">Harga Satuan</th>
                        <th class="px-4 py-2.5 text-right">Subtotal</th>
                        <th class="px-4 py-2.5 text-center">Perubahan Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($transaction->items as $row)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $row->item?->name }}</div>
                                <div class="text-xs text-slate-400">{{ $row->item?->code }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right font-bold">{{ number_format($row->quantity) }} {{ $row->item?->unit }}</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format($row->unit_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp {{ number_format($row->subtotal, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-center text-xs font-mono text-slate-500">
                                {{ $row->stock_before }} &rarr; <strong>{{ $row->stock_after }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 font-bold">
                    <tr>
                        <td class="px-4 py-3 text-right">Total</td>
                        <td class="px-4 py-3 text-right">{{ number_format($transaction->total_quantity) }}</td>
                        <td></td>
                        <td class="px-4 py-3 text-right text-indigo-700">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
