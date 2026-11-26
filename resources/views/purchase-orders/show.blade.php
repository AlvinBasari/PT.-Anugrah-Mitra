@extends('layouts.app')

@section('title', $purchaseOrder->po_number)
@section('header', 'Detail & Persetujuan Purchase Order')

@section('content')
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5" x-data="{ showReject: false }">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div>
                <div class="text-xs text-slate-400">Nomor Purchase Order</div>
                <h2 class="text-xl font-bold font-mono text-slate-800">{{ $purchaseOrder->po_number }}</h2>
                <div class="text-xs text-slate-500 mt-1">
                    Supplier: <strong>{{ $purchaseOrder->supplier?->name }}</strong> · Diajukan oleh: {{ $purchaseOrder->requester?->name }}
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $purchaseOrder->status === 'approved' ? 'bg-indigo-100 text-indigo-700' : ($purchaseOrder->status === 'received' ? 'bg-emerald-100 text-emerald-700' : ($purchaseOrder->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700')) }}">
                    {{ $purchaseOrder->status }}
                </span>

                @if($purchaseOrder->status === 'pending' && auth()->user()->canApprovePo())
                    <form method="POST" action="{{ route('purchase-orders.approve', $purchaseOrder) }}">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                            Setujui (Approve)
                        </button>
                    </form>
                    <button type="button" @click="showReject = !showReject"
                            class="px-4 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                        Tolak (Reject)
                    </button>
                @endif

                @if($purchaseOrder->status === 'approved' && auth()->user()->hasRole(['admin', 'staff_gudang']))
                    <form method="POST" action="{{ route('purchase-orders.receive', $purchaseOrder) }}"
                          onsubmit="return confirm('Konfirmasi penerimaan seluruh barang dari PO ini? Stok akan otomatis bertambah.')">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                            Terima Barang (Goods Receipt)
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Form Penolakan --}}
        <div x-show="showReject" style="display: none;" class="p-4 rounded-xl bg-rose-50 border border-rose-200">
            <form method="POST" action="{{ route('purchase-orders.reject', $purchaseOrder) }}" class="space-y-3">
                @csrf
                <label class="block text-xs font-bold text-rose-800">Alasan Penolakan PO *</label>
                <textarea name="rejection_reason" required rows="2" class="w-full rounded-lg border border-rose-300 px-3 py-2 text-sm bg-white"></textarea>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold">Konfirmasi Penolakan</button>
            </form>
        </div>

        @if($purchaseOrder->rejection_reason)
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">
                <strong>Alasan Ditolak:</strong> {{ $purchaseOrder->rejection_reason }}
            </div>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
            <div><span class="text-slate-400 block">Tanggal Order</span><strong>{{ $purchaseOrder->order_date->format('d/m/Y') }}</strong></div>
            <div><span class="text-slate-400 block">Estimasi Tiba</span><strong>{{ $purchaseOrder->expected_date?->format('d/m/Y') ?? '-' }}</strong></div>
            <div><span class="text-slate-400 block">Disetujui Oleh</span><strong>{{ $purchaseOrder->approver?->name ?? '-' }}</strong></div>
            <div><span class="text-slate-400 block">Diterima Oleh</span><strong>{{ $purchaseOrder->receiver?->name ?? '-' }}</strong></div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Barang</th>
                        <th class="px-4 py-2.5 text-center">Rekomendasi EOQ</th>
                        <th class="px-4 py-2.5 text-right">Qty Pesan</th>
                        <th class="px-4 py-2.5 text-right">Harga Beli</th>
                        <th class="px-4 py-2.5 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($purchaseOrder->items as $row)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $row->item?->name }}</div>
                                <div class="text-xs text-slate-400">{{ $row->item?->code }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-center text-xs font-bold text-indigo-600">{{ $row->eoq_recommended ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-right font-bold">{{ number_format($row->quantity) }} {{ $row->item?->unit }}</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format($row->unit_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp {{ number_format($row->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 font-bold">
                    <tr>
                        <td colspan="4" class="px-4 py-3 text-right">Total Nilai PO:</td>
                        <td class="px-4 py-3 text-right text-indigo-700">Rp {{ number_format($purchaseOrder->total_amount, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
