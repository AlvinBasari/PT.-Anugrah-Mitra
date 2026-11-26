@extends('layouts.app')

@section('title', 'Purchase Order')
@section('header', 'Purchase Order (PO) & Approval Pengadaan')

@section('content')
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('purchase-orders.index') }}" class="flex items-center gap-2 text-sm">
            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Semua Status</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending (Menunggu Approval)</option>
                <option value="approved" @selected(request('status') === 'approved')>Approved (Siap Diterima)</option>
                <option value="received" @selected(request('status') === 'received')>Received (Selesai)</option>
                <option value="rejected" @selected(request('status') === 'rejected')>Rejected (Ditolak)</option>
            </select>
        </form>

        @if(auth()->user()->hasRole(['admin', 'purchasing', 'staff_gudang']))
            <div class="flex flex-wrap items-center gap-2">
                @if($ropAlertCount > 0)
                    <a href="{{ route('purchase-orders.create', ['from_rop' => 1]) }}"
                       class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                        + Auto PO dari {{ $ropAlertCount }} Barang Kritis (EOQ)
                    </a>
                @endif
                <a href="{{ route('purchase-orders.create') }}"
                   class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                    + Buat PO Manual
                </a>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">No. PO</th>
                        <th class="px-4 py-3 text-left">Supplier</th>
                        <th class="px-4 py-3 text-left">Tgl Order / Estimasi</th>
                        <th class="px-4 py-3 text-center">Jml SKU</th>
                        <th class="px-4 py-3 text-right">Total Nilai</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($purchaseOrders as $po)
                        @php
                            $badge = match($po->status) {
                                'pending' => 'bg-amber-100 text-amber-700',
                                'approved' => 'bg-indigo-100 text-indigo-700',
                                'received' => 'bg-emerald-100 text-emerald-700',
                                'rejected' => 'bg-rose-100 text-rose-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('purchase-orders.show', $po) }}" class="font-mono font-bold text-indigo-700 hover:underline">
                                    {{ $po->po_number }}
                                </a>
                                <div class="text-xs text-slate-400">Diajukan: {{ $po->requester?->name }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-700">{{ $po->supplier?->name }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>{{ $po->order_date->format('d/m/Y') }}</div>
                                <div class="text-slate-400">Est: {{ $po->expected_date?->format('d/m/Y') ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">{{ $po->items_count }}</td>
                            <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $badge }}">{{ $po->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('purchase-orders.show', $po) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Detail / Proses</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada Purchase Order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $purchaseOrders->links() }}</div>
    </div>
@endsection
