<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Persediaan</title>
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
    </style>
</head>
<body>
    <div class="header">
        <h2>PT. ANUGRAH MITRA TEKNOLOGI</h2>
        <p>LAPORAN TRANSAKSI BARANG {{ $type ? strtoupper($type === 'in' ? 'MASUK' : 'KELUAR') : 'MASUK & KELUAR' }}</p>
        <p>Periode: {{ $startDate }} s/d {{ $endDate }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Faktur</th>
                <th class="center">Tipe</th>
                <th>Supplier / Tujuan</th>
                <th>Petugas</th>
                <th class="right">Total Qty</th>
                <th class="right">Total Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $trx)
                <tr>
                    <td>{{ $trx->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $trx->invoice_number }}</td>
                    <td class="center">{{ strtoupper($trx->type === 'in' ? 'MASUK' : 'KELUAR') }}</td>
                    <td>{{ $trx->type === 'in' ? ($trx->supplier?->name ?? '-') : ($trx->recipient ?? '-') }}</td>
                    <td>{{ $trx->user?->name }}</td>
                    <td class="right">{{ number_format($trx->total_quantity) }}</td>
                    <td class="right">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
