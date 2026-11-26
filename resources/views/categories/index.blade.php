@extends('layouts.app')

@section('title', 'Kategori Barang')
@section('header', 'Master Kategori Barang')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
        <h3 class="font-bold text-slate-800 mb-3">Tambah Kategori</h3>
        <form method="POST" action="{{ route('categories.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block font-medium mb-1">Kode Kategori *</label>
                <input type="text" name="code" required placeholder="KAT-ACC" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Nama Kategori *</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Deskripsi</label>
                <textarea name="description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">Simpan Kategori</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Kode</th>
                    <th class="px-4 py-3 text-left">Nama Kategori</th>
                    <th class="px-4 py-3 text-center">Jumlah Barang</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($categories as $category)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-bold text-indigo-600">{{ $category->code }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-800">{{ $category->name }}</div>
                            <div class="text-xs text-slate-400">{{ $category->description }}</div>
                        </td>
                        <td class="px-4 py-3 text-center font-semibold">{{ $category->items_count }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 font-semibold hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-slate-100">{{ $categories->links() }}</div>
    </div>
</div>
@endsection
