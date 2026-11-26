@extends('layouts.app')

@section('title', $stockOpname->opname_number)
@section('header', 'Berita Acara Stock Opname')

@section('content')
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div>
                <div class="text-xs text-slate-400">Nomor Berita Acara</div>
                <h2 class="text-xl font-bold font-mono text-slate-800">{{ $stockOpname->opname_number }}</h2>
                <div class="text-xs text-slate-500 mt-1">
                    Tanggal: {{ $stockOpname->opname_date->format('d F Y') }} · Petugas: {{ $stockOpname->user?->name }}
                    @if($stockOpname->approver) · Disahkan: {{ $stockOpname->approver->name }} @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $stockOpname->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                    {{ $stockOpname->status }}
                </span>

                @if($stockOpname->status === 'draft' && auth()->user()->hasRole(['admin', 'manager']))
                    <form method="POST" action="{{ route('stock-opnames.complete', $stockOpname) }}"
                          onsubmit="return confirm('Selesaikan Stock Opname ini? Stok sistem akan disesuaikan ke stok fisik.')">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                            Sahkan & Sesuaikan Stok Sistem
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Barang</th>
                        <th class="px-4 py-2.5 text-right">Stok Sistem</th>
                        <th class="px-4 py-2.5 text-right">Stok Fisik</th>
                        <th class="px-4 py-2.5 text-right">Selisih</th>
                        <th class="px-4 py-2.5 text-left">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($stockOpname->items as $row)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $row->item?->name }}</div>
                                <div class="text-xs text-slate-400">{{ $row->item?->code }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right">{{ number_format($row->system_stock) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold">{{ number_format($row->physical_stock) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold {{ $row->difference < 0 ? 'text-rose-600' : ($row->difference > 0 ? 'text-emerald-600' : 'text-slate-500') }}">
                                {{ $row->difference > 0 ? '+' : '' }}{{ $row->difference }}
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ $row->notes ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
