@extends('layouts.app')

@section('title', $item->name)
@section('header', 'Detail Barang & Kartu Stok')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="text-xs font-mono text-indigo-600 font-bold">{{ $item->code }}</span>
                    <h2 class="text-xl font-bold text-slate-800">{{ $item->name }}</h2>
                    <p class="text-xs text-slate-500">{{ $item->category?->name }} · Supplier: {{ $item->supplier?->name }} · Rak: {{ $item->location ?? '-' }}</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $item->abc_class === 'A' ? 'bg-rose-100 text-rose-700' : ($item->abc_class === 'B' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700') }}">
                    Kelas ABC: {{ $item->abc_class ?? '-' }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                    <div class="text-[11px] text-slate-400">Stok Saat Ini</div>
                    <div class="text-lg font-bold text-slate-800">{{ number_format($item->current_stock) }} {{ $item->unit }}</div>
                </div>
                <div class="p-3 rounded-lg bg-indigo-50 border border-indigo-100">
                    <div class="text-[11px] text-indigo-500">EOQ Optimal</div>
                    <div class="text-lg font-bold text-indigo-700">{{ number_format($item->eoq_qty) }} {{ $item->unit }}</div>
                </div>
                <div class="p-3 rounded-lg bg-amber-50 border border-amber-100">
                    <div class="text-[11px] text-amber-600">Reorder Point (ROP)</div>
                    <div class="text-lg font-bold text-amber-700">{{ number_format($item->reorder_point) }} {{ $item->unit }}</div>
                </div>
                <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-100">
                    <div class="text-[11px] text-emerald-600">Safety Stock</div>
                    <div class="text-lg font-bold text-emerald-700">{{ number_format($item->safety_stock) }} {{ $item->unit }}</div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs pt-2 border-t border-slate-100">
                <div><span class="text-slate-400">Harga Beli:</span> <strong>Rp {{ number_format($item->purchase_price, 0, ',', '.') }}</strong></div>
                <div><span class="text-slate-400">Harga Jual:</span> <strong>Rp {{ number_format($item->selling_price, 0, ',', '.') }}</strong></div>
                <div><span class="text-slate-400">Valuasi Stok:</span> <strong>Rp {{ number_format($item->inventoryValue(), 0, ',', '.') }}</strong></div>
                <div><span class="text-slate-400">Biaya Pesan (S):</span> <strong>Rp {{ number_format($item->ordering_cost, 0, ',', '.') }}</strong></div>
                <div><span class="text-slate-400">Biaya Simpan (H):</span> <strong>{{ $item->holding_cost_percent }}% / tahun</strong></div>
                <div><span class="text-slate-400">Lead Time:</span> <strong>{{ $item->effectiveLeadTime() }} hari</strong></div>
            </div>
        </div>

        {{-- QR Code Card --}}
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col items-center justify-between text-center">
            <div>
                <h3 class="font-bold text-slate-800 text-sm mb-1">QR Code Label Gudang</h3>
                <p class="text-xs text-slate-400 mb-3">Scan kode ini pada menu Transaksi / Opname</p>
            </div>
            <div class="w-44 h-44 p-2 border border-slate-200 rounded-xl bg-white flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                {!! $qrSvg !!}
            </div>
            <div class="mt-3 font-mono text-sm font-bold text-slate-700">{{ $item->code }}</div>
            <a href="{{ route('items.qr-label', $item) }}" target="_blank"
               class="mt-3 w-full py-2 px-4 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                Cetak Label QR
            </a>
        </div>
    </div>

    {{-- Kartu Stok / Movement History --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-800">Riwayat Pergerakan Stok (Kartu Stok)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Tanggal</th>
                        <th class="px-4 py-2.5 text-left">No. Faktur</th>
                        <th class="px-4 py-2.5 text-center">Tipe</th>
                        <th class="px-4 py-2.5 text-right">Qty</th>
                        <th class="px-4 py-2.5 text-right">Stok Sebelum</th>
                        <th class="px-4 py-2.5 text-right">Stok Sesudah</th>
                        <th class="px-4 py-2.5 text-left">Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($movements as $mv)
                        <tr>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ $mv->transaction?->transaction_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 font-medium">
                                <a href="{{ route('transactions.show', $mv->transaction) }}" class="text-indigo-600 hover:underline">
                                    {{ $mv->transaction?->invoice_number }}
                                </a>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $mv->transaction?->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                                    {{ $mv->transaction?->type === 'in' ? 'Masuk' : 'Keluar' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right font-bold">{{ $mv->quantity }}</td>
                            <td class="px-4 py-2.5 text-right text-slate-500">{{ $mv->stock_before }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ $mv->stock_after }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $mv->transaction?->user?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Belum ada riwayat pergerakan stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
