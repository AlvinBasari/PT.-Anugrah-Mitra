<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Persediaan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .header h2 { margin: 0; font-size: 15px; }
        .header p { margin: 2px 0 0; font-size: 10px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; }
        th { background: #f1f5f9; text-align: left; font-size: 9px; text-transform: uppercase; }
        .right { text-align: right; }
        .center { text-align: center; }
        .sign { width: 100%; margin-top: 28px; border: 0; }
        .sign td { border: 0; text-align: center; width: 33%; }
    </style>
</head>
<body>
    <div class="header">
        <h2>PT. ANUGRAH MITRA TEKNOLOGI</h2>
        <p>LAPORAN STOK PERSEDIAAN BARANG & KLASIFIKASI ABC / EOQ / ROP</p>
        <p>Dicetak pada: {{ now()->format('d F Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Supplier</th>
                <th class="center">ABC</th>
                <th class="right">Stok</th>
                <th class="right">ROP</th>
                <th class="right">EOQ</th>
                <th class="right">Harga Beli</th>
                <th class="right">Valuasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                <tr>
                    <td>{{ $item->code }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->category?->name }}</td>
                    <td>{{ $item->supplier?->name }}</td>
                    <td class="center"><strong>{{ $item->abc_class ?? '-' }}</strong></td>
                    <td class="right">{{ number_format($item->current_stock) }} {{ $item->unit }}</td>
                    <td class="right">{{ number_format($item->reorder_point) }}</td>
                    <td class="right">{{ number_format($item->eoq_qty) }}</td>
                    <td class="right">Rp {{ number_format($item->purchase_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($item->inventoryValue(), 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="9" class="right">Total Valuasi Aset Persediaan</th>
                <th class="right">Rp {{ number_format($totalValue, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <table class="sign">
        <tr>
            <td>Mengetahui,<br>Manager Operasional<br><br><br><br>( _______________________ )</td>
            <td></td>
            <td>Dibuat Oleh,<br>Admin Gudang<br><br><br><br>( {{ auth()->user()->name ?? 'Administrator' }} )</td>
        </tr>
    </table>
</body>
</html>
