@extends('layouts.app')

@section('title', 'Stock Opname')
@section('header', 'Stock Opname (Audit Stok Fisik vs Sistem)')

@section('content')
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
        <div class="text-sm text-slate-600">Pencocokan stok fisik gudang dengan stok tercatat di sistem.</div>
        @if(auth()->user()->hasRole(['admin', 'staff_gudang']))
            <a href="{{ route('stock-opnames.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                + Mulai Stock Opname
            </a>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">No. Opname</th>
                    <th class="px-4 py-3 text-left">Tanggal</th>
                    <th class="px-4 py-3 text-left">Petugas</th>
                    <th class="px-4 py-3 text-center">Jml SKU</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($opnames as $op)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-indigo-700">
                            <a href="{{ route('stock-opnames.show', $op) }}" class="hover:underline">{{ $op->opname_number }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $op->opname_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-xs">{{ $op->user?->name }}</td>
                        <td class="px-4 py-3 text-center font-semibold">{{ $op->items_count }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $op->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $op->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('stock-opnames.show', $op) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data Stock Opname.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-slate-100">{{ $opnames->links() }}</div>
    </div>
@endsection
