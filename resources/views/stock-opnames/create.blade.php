@extends('layouts.app')

@section('title', 'Input Stock Opname')
@section('header', 'Form Stock Opname Gudang')

@section('content')
    <form method="POST" action="{{ route('stock-opnames.store') }}" class="space-y-5">
        @csrf
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block font-medium mb-1">Tanggal Opname *</label>
                <input type="date" name="opname_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Catatan Audit</label>
                <input type="text" name="notes" placeholder="Contoh: Stock Opname bulanan seluruh rak" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h3 class="font-bold text-slate-800 text-sm">Input Jumlah Stok Fisik Aktual</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Barang</th>
                            <th class="px-4 py-2.5 text-center w-28">Stok Sistem</th>
                            <th class="px-4 py-2.5 text-right w-32">Stok Fisik *</th>
                            <th class="px-4 py-2.5 text-left">Keterangan Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($items as $idx => $item)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <input type="hidden" name="items[{{ $idx }}][item_id]" value="{{ $item->id }}">
                                    <div class="font-semibold text-slate-800">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $item->code }} · Rak: {{ $item->location ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-center font-bold text-slate-600">{{ $item->current_stock }} {{ $item->unit }}</td>
                                <td class="px-4 py-2.5">
                                    <input type="number" name="items[{{ $idx }}][physical_stock]" value="{{ $item->current_stock }}" min="0" required
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-right font-semibold">
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="text" name="items[{{ $idx }}][notes]" placeholder="Opsional (mis. barang rusak/hilang)"
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('stock-opnames.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-600 text-sm">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow">
                Simpan Draft Stock Opname
            </button>
        </div>
    </form>
@endsection
