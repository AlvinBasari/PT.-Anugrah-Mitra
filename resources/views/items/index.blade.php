@extends('layouts.app')

@section('title', 'Data Barang')
@section('header', 'Master Data Barang & Parameter EOQ/ROP')

@section('content')
<div x-data="{ showCreate: false, editItem: null }">
    {{-- Filter & Action Bar --}}
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3 mb-5">
        <form method="GET" action="{{ route('items.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / nama / rak..."
                   class="px-3 py-2 rounded-lg border border-slate-300 text-sm w-56">
            <select name="category_id" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="abc_class" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">Semua Kelas ABC</option>
                <option value="A" @selected(request('abc_class') === 'A')>Kelas A</option>
                <option value="B" @selected(request('abc_class') === 'B')>Kelas B</option>
                <option value="C" @selected(request('abc_class') === 'C')>Kelas C</option>
            </select>
            <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">Semua Status</option>
                <option value="kritis" @selected(request('status') === 'kritis')>Stok Kritis (≤ ROP)</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Filter</button>
        </form>

        @if(auth()->user()->canManageMaster())
            <button @click="showCreate = true"
                    class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm">
                + Tambah Barang
            </button>
        @endif
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode & Nama Barang</th>
                        <th class="px-4 py-3 text-left">Kategori / Supplier</th>
                        <th class="px-4 py-3 text-center">ABC</th>
                        <th class="px-4 py-3 text-right">Stok</th>
                        <th class="px-4 py-3 text-right">ROP / EOQ</th>
                        <th class="px-4 py-3 text-right">Harga Beli</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        @php $status = $item->stockStatus(); @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('items.show', $item) }}" class="font-semibold text-indigo-700 hover:underline">
                                    {{ $item->name }}
                                </a>
                                <div class="text-xs text-slate-400">{{ $item->code }} · Rak: {{ $item->location ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-medium text-slate-700">{{ $item->category?->name }}</div>
                                <div class="text-slate-400">{{ $item->supplier?->name }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $item->abc_class === 'A' ? 'bg-rose-100 text-rose-700' : ($item->abc_class === 'B' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $item->abc_class ?? '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold {{ $status !== 'aman' ? 'text-rose-600' : 'text-slate-800' }}">
                                {{ number_format($item->current_stock) }} {{ $item->unit }}
                            </td>
                            <td class="px-4 py-3 text-right text-xs">
                                <div>ROP: <strong>{{ $item->reorder_point }}</strong></div>
                                <div class="text-indigo-600">EOQ: <strong>{{ $item->eoq_qty }}</strong></div>
                            </td>
                            <td class="px-4 py-3 text-right text-xs">
                                Rp {{ number_format($item->purchase_price, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $status === 'aman' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ strtoupper($status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 text-xs whitespace-nowrap">
                                <a href="{{ route('items.show', $item) }}" class="text-indigo-600 font-semibold hover:underline">Detail & QR</a>
                                @if(auth()->user()->canManageMaster())
                                    <button type="button" @click="editItem = {{ $item->toJson() }}" class="text-amber-600 font-semibold hover:underline">Edit</button>
                                    <form method="POST" action="{{ route('items.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus barang ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 font-semibold hover:underline">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">Belum ada data barang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $items->links() }}</div>
    </div>

    {{-- Modal Tambah Barang --}}
    <div x-show="showCreate" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.away="showCreate = false" class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Tambah Data Barang</h3>
            <form method="POST" action="{{ route('items.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                @csrf
                <div>
                    <label class="block font-medium mb-1">Kode Barang *</label>
                    <input type="text" name="code" required placeholder="BRG-0013" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Nama Barang *</label>
                    <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Kategori *</label>
                    <select name="category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium mb-1">Supplier *</label>
                    <select name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }} (LT {{ $sup->lead_time_days }}h)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium mb-1">Satuan *</label>
                    <input type="text" name="unit" value="unit" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Lokasi Rak</label>
                    <input type="text" name="location" placeholder="Rak A-05" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Harga Beli (Rp) *</label>
                    <input type="number" name="purchase_price" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Harga Jual (Rp) *</label>
                    <input type="number" name="selling_price" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Stok Awal *</label>
                    <input type="number" name="initial_stock" value="0" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Minimal Stok *</label>
                    <input type="number" name="min_stock" value="5" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Biaya Pesan / Order (S) *</label>
                    <input type="number" name="ordering_cost" value="50000" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Biaya Simpan (% / Tahun) *</label>
                    <input type="number" step="0.1" name="holding_cost_percent" value="10" min="0.1" max="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Barang --}}
    <div x-show="editItem !== null" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.away="editItem = null" class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6" x-if="editItem">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Edit Data Barang</h3>
            <form method="POST" :action="'/items/' + (editItem ? editItem.id : '')" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                @csrf @method('PUT')
                <div>
                    <label class="block font-medium mb-1">Kode Barang *</label>
                    <input type="text" name="code" :value="editItem?.code" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Nama Barang *</label>
                    <input type="text" name="name" :value="editItem?.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Kategori *</label>
                    <select name="category_id" :value="editItem?.category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium mb-1">Supplier *</label>
                    <select name="supplier_id" :value="editItem?.supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium mb-1">Satuan *</label>
                    <input type="text" name="unit" :value="editItem?.unit" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Lokasi Rak</label>
                    <input type="text" name="location" :value="editItem?.location" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Harga Beli (Rp) *</label>
                    <input type="number" name="purchase_price" :value="editItem?.purchase_price" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Harga Jual (Rp) *</label>
                    <input type="number" name="selling_price" :value="editItem?.selling_price" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Minimal Stok *</label>
                    <input type="number" name="min_stock" :value="editItem?.min_stock" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Biaya Pesan (S) *</label>
                    <input type="number" name="ordering_cost" :value="editItem?.ordering_cost" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Biaya Simpan (% / Tahun) *</label>
                    <input type="number" step="0.1" name="holding_cost_percent" :value="editItem?.holding_cost_percent" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Override Lead Time (Hari)</label>
                    <input type="number" name="lead_time_days" :value="editItem?.lead_time_days" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <button type="button" @click="editItem = null" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
