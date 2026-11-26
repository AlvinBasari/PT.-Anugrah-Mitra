@extends('layouts.app')

@section('title', $type === 'in' ? 'Input Barang Masuk' : 'Input Barang Keluar')
@section('header', $type === 'in' ? 'Form Transaksi Barang Masuk (Multi-Item + QR Scan)' : 'Form Transaksi Barang Keluar (Multi-Item + QR Scan)')

@section('content')
@php
    $catalogJson = $items->map(fn($i) => [
        'id' => $i->id,
        'code' => $i->code,
        'name' => $i->name,
        'unit' => $i->unit,
        'current_stock' => $i->current_stock,
        'purchase_price' => (float) $i->purchase_price,
        'selling_price' => (float) $i->selling_price,
    ])->values();
@endphp

<div x-data="transactionForm({{ $catalogJson->toJson() }}, '{{ $type }}')" class="space-y-5">
    <form method="POST" action="{{ route('transactions.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
                <label class="block font-medium text-slate-700 mb-1">Tanggal Transaksi *</label>
                <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            @if($type === 'in')
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Supplier</label>
                    <select name="supplier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Tujuan / Penerima *</label>
                    <input type="text" name="recipient" required placeholder="Contoh: Divisi Proyek / PT. Klien"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            @endif

            <div>
                <label class="block font-medium text-slate-700 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Keterangan tambahan..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
        </div>

        {{-- QR / Barcode Quick Scan Bar --}}
        <div class="bg-indigo-50 border border-indigo-200 p-4 rounded-xl flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 flex-1 min-w-[240px]">
                <input type="text" x-model="scanInput" @keydown.enter.prevent="lookupCode(scanInput)"
                       placeholder="Scan QR/Barcode atau ketik kode barang (mis. BRG-0001) lalu Enter..."
                       class="flex-1 rounded-lg border border-indigo-300 bg-white px-3 py-2 text-sm">
                <button type="button" @click="lookupCode(scanInput)"
                        class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold">
                    Tambah Kode
                </button>
            </div>
            <button type="button" @click="toggleCamera()"
                    class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                <span x-text="cameraOpen ? 'Tutup Kamera QR' : 'Scan QR via Kamera'"></span>
            </button>
        </div>

        <div x-show="scanMessage" x-text="scanMessage" class="text-xs font-semibold text-indigo-700 px-1"></div>

        <div x-show="cameraOpen" style="display: none;" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm max-w-md mx-auto">
            <div id="qr-reader" class="w-full"></div>
        </div>

        {{-- Multi-Item Table --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 text-sm">Daftar Barang dalam Faktur</h3>
                <button type="button" @click="addRow()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">
                    + Tambah Baris
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Barang</th>
                            <th class="px-4 py-2.5 text-center w-28">Stok Kini</th>
                            <th class="px-4 py-2.5 text-right w-28">Qty</th>
                            <th class="px-4 py-2.5 text-right w-40">Harga Satuan (Rp)</th>
                            <th class="px-4 py-2.5 text-right w-40">Subtotal</th>
                            <th class="px-4 py-2.5 w-16"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td class="px-4 py-2.5">
                                    <select :name="`items[${idx}][item_id]`" x-model="row.item_id" @change="onItemChange(idx)" required
                                            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                        <option value="">-- Pilih Barang --</option>
                                        <template x-for="item in catalog" :key="item.id">
                                            <option :value="item.id" x-text="`${item.code} - ${item.name}`"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-4 py-2.5 text-center text-xs font-semibold text-slate-600" x-text="row.current_stock !== null ? `${row.current_stock} ${row.unit}` : '-'"></td>
                                <td class="px-4 py-2.5">
                                    <input type="number" :name="`items[${idx}][quantity]`" x-model.number="row.quantity" min="1" required
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm">
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="number" :name="`items[${idx}][unit_price]`" x-model.number="row.unit_price" min="0" required
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm">
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-700" x-text="formatRp(row.quantity * row.unit_price)"></td>
                                <td class="px-4 py-2.5 text-center">
                                    <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" class="text-rose-600 text-xs font-bold hover:underline">Hapus</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot class="bg-slate-50 font-bold text-slate-800">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right">Total Nilai Transaksi:</td>
                            <td class="px-4 py-3 text-right text-indigo-700" x-text="formatRp(grandTotal())"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('transactions.index', ['type' => $type]) }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-600 text-sm font-medium">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow">
                Simpan Transaksi
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function transactionForm(catalog, type) {
    return {
        catalog,
        type,
        scanInput: '',
        scanMessage: '',
        cameraOpen: false,
        qrScanner: null,
        rows: [{ item_id: '', quantity: 1, unit_price: 0, current_stock: null, unit: '' }],
        addRow() {
            this.rows.push({ item_id: '', quantity: 1, unit_price: 0, current_stock: null, unit: '' });
        },
        removeRow(idx) {
            this.rows.splice(idx, 1);
        },
        onItemChange(idx) {
            const item = this.catalog.find(i => String(i.id) === String(this.rows[idx].item_id));
            if (item) {
                this.rows[idx].unit_price = this.type === 'in' ? item.purchase_price : item.selling_price;
                this.rows[idx].current_stock = item.current_stock;
                this.rows[idx].unit = item.unit;
            }
        },
        lookupCode(code) {
            const trimmed = (code || '').trim().toUpperCase();
            if (!trimmed) return;
            const item = this.catalog.find(i => i.code.toUpperCase() === trimmed);
            if (!item) {
                this.scanMessage = `Kode ${trimmed} tidak ditemukan di master barang.`;
                return;
            }
            const existing = this.rows.find(r => String(r.item_id) === String(item.id));
            if (existing) {
                existing.quantity += 1;
            } else {
                const emptyIdx = this.rows.findIndex(r => !r.item_id);
                const newRow = {
                    item_id: String(item.id),
                    quantity: 1,
                    unit_price: this.type === 'in' ? item.purchase_price : item.selling_price,
                    current_stock: item.current_stock,
                    unit: item.unit,
                };
                if (emptyIdx >= 0) this.rows[emptyIdx] = newRow;
                else this.rows.push(newRow);
            }
            this.scanMessage = `Berhasil menambahkan ${item.code} - ${item.name}`;
            this.scanInput = '';
        },
        async toggleCamera() {
            if (this.cameraOpen) {
                if (this.qrScanner) {
                    await this.qrScanner.stop().catch(() => {});
                    this.qrScanner = null;
                }
                this.cameraOpen = false;
                return;
            }
            this.cameraOpen = true;
            this.$nextTick(async () => {
                if (!window.Html5Qrcode) return;
                this.qrScanner = new window.Html5Qrcode('qr-reader');
                try {
                    await this.qrScanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: 220 },
                        (decodedText) => {
                            this.lookupCode(decodedText);
                        }
                    );
                } catch (e) {
                    this.scanMessage = 'Kamera tidak tersedia atau izin ditolak. Gunakan input kode manual.';
                    this.cameraOpen = false;
                }
            });
        },
        grandTotal() {
            return this.rows.reduce((sum, r) => sum + ((Number(r.quantity) || 0) * (Number(r.unit_price) || 0)), 0);
        },
        formatRp(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(val || 0);
        }
    };
}
</script>
@endpush
