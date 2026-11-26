@extends('layouts.app')

@section('title', 'Buat Purchase Order')
@section('header', 'Pengajuan Purchase Order (Berbasis Rekomendasi EOQ)')

@section('content')
@php
    $catalogJson = $items->map(fn($i) => [
        'id' => $i->id,
        'code' => $i->code,
        'name' => $i->name,
        'purchase_price' => (float) $i->purchase_price,
        'eoq_qty' => $i->eoq_qty,
        'current_stock' => $i->current_stock,
        'reorder_point' => $i->reorder_point,
    ])->values();
@endphp

<div x-data="poForm({{ $catalogJson->toJson() }}, {{ json_encode($prefillItems) }})" class="space-y-5">
    <form method="POST" action="{{ route('purchase-orders.store') }}" class="space-y-5">
        @csrf
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
                <label class="block font-medium text-slate-700 mb-1">Supplier *</label>
                <select name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Supplier --</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" @selected($prefillSupplierId == $sup->id)>
                            {{ $sup->name }} (Lead Time: {{ $sup->lead_time_days }} hari)
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Tanggal Order *</label>
                <input type="date" name="order_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Estimasi Tiba</label>
                <input type="date" name="expected_date" value="{{ now()->addDays(4)->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="md:col-span-3">
                <label class="block font-medium text-slate-700 mb-1">Catatan Pengajuan</label>
                <input type="text" name="notes" placeholder="Contoh: Pengadaan ulang berdasarkan rekomendasi EOQ/ROP" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 text-sm">Item Pengadaan</h3>
                <button type="button" @click="addRow()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">+ Tambah Item</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Barang</th>
                            <th class="px-4 py-2.5 text-center w-28">Rekom. EOQ</th>
                            <th class="px-4 py-2.5 text-right w-28">Qty Pesan</th>
                            <th class="px-4 py-2.5 text-right w-40">Harga Beli (Rp)</th>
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
                                            <option :value="item.id" x-text="`${item.code} - ${item.name} (Stok: ${item.current_stock})`"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-4 py-2.5 text-center font-bold text-indigo-600" x-text="row.eoq_recommended || '-'"></td>
                                <td class="px-4 py-2.5">
                                    <input type="number" :name="`items[${idx}][quantity]`" x-model.number="row.quantity" min="1" required
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-right">
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="number" :name="`items[${idx}][unit_price]`" x-model.number="row.unit_price" min="0" required
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-right">
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold" x-text="formatRp(row.quantity * row.unit_price)"></td>
                                <td class="px-4 py-2.5 text-center">
                                    <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" class="text-rose-600 text-xs font-bold">Hapus</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot class="bg-slate-50 font-bold">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right">Total Estimasi PO:</td>
                            <td class="px-4 py-3 text-right text-indigo-700" x-text="formatRp(grandTotal())"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('purchase-orders.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-600 text-sm">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow">
                Ajukan Purchase Order
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function poForm(catalog, prefill) {
    const initialRows = prefill && prefill.length > 0
        ? prefill.map(p => ({ item_id: String(p.item_id), quantity: p.quantity, unit_price: p.unit_price, eoq_recommended: p.eoq_recommended }))
        : [{ item_id: '', quantity: 1, unit_price: 0, eoq_recommended: null }];

    return {
        catalog,
        rows: initialRows,
        addRow() {
            this.rows.push({ item_id: '', quantity: 1, unit_price: 0, eoq_recommended: null });
        },
        removeRow(idx) {
            this.rows.splice(idx, 1);
        },
        onItemChange(idx) {
            const item = this.catalog.find(i => String(i.id) === String(this.rows[idx].item_id));
            if (item) {
                this.rows[idx].unit_price = item.purchase_price;
                this.rows[idx].eoq_recommended = item.eoq_qty;
                if (item.eoq_qty > 0) this.rows[idx].quantity = item.eoq_qty;
            }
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
