@extends('layouts.app')

@section('title', 'Data Supplier')
@section('header', 'Master Supplier & Lead Time Pengiriman')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
        <h3 class="font-bold text-slate-800 mb-3">Tambah Supplier</h3>
        <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block font-medium mb-1">Kode Supplier *</label>
                <input type="text" name="code" required placeholder="SUP-005" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Nama Supplier *</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">PIC / Contact Person</label>
                <input type="text" name="contact_person" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-medium mb-1">Telepon</label>
                    <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium mb-1">Lead Time (Hari) *</label>
                    <input type="number" name="lead_time_days" value="3" min="1" max="90" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-medium mb-1">Email</label>
                <input type="email" name="email" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Alamat</label>
                <textarea name="address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">Simpan Supplier</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Supplier</th>
                        <th class="px-4 py-3 text-left">Kontak</th>
                        <th class="px-4 py-3 text-center">Lead Time</th>
                        <th class="px-4 py-3 text-center">SKU</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($suppliers as $supplier)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $supplier->name }}</div>
                                <div class="text-xs text-slate-400">{{ $supplier->code }} · {{ $supplier->address }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div>{{ $supplier->contact_person ?? '-' }}</div>
                                <div class="text-slate-400">{{ $supplier->phone }} · {{ $supplier->email }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700">
                                    {{ $supplier->lead_time_days }} hari
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $supplier->items_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" onsubmit="return confirm('Hapus supplier ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 font-semibold hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $suppliers->links() }}</div>
    </div>
</div>
@endsection
