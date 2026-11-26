<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analisis ABC, EOQ, ROP & Safety Stock</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h2 { margin: 0; font-size: 14px; }
        .header p { margin: 2px 0 0; font-size: 9.5px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; }
        th { background: #f1f5f9; text-align: left; font-size: 8.5px; text-transform: uppercase; }
        .right { text-align: right; }
        .center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h2>PT. ANUGRAH MITRA TEKNOLOGI</h2>
        <p>LAPORAN ANALISIS PERSEDIAAN METODE ABC, EOQ, ROP & SAFETY STOCK</p>
        <p>Periode Histori: {{ $periodDays }} Hari · Total Nilai Konsumsi Tahunan: Rp {{ number_format($analysis['grand_total_value'], 0, ',', '.') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th class="center">ABC</th>
                <th class="right">Demand/Thn</th>
                <th class="right">Nilai Konsumsi</th>
                <th class="right">Kumulatif</th>
                <th class="right">EOQ</th>
                <th class="right">Frek/Thn</th>
                <th class="right">Safety Stock</th>
                <th class="right">ROP</th>
                <th class="right">Stok Kini</th>
            </tr>
        </thead>
        <tbody>
            @foreach($analysis['items'] as $row)
                <tr>
                    <td>{{ $row['item']->code }}</td>
                    <td>{{ $row['item']->name }}</td>
                    <td class="center"><strong>{{ $row['abc_class'] }}</strong></td>
                    <td class="right">{{ number_format($row['annual_demand']) }}</td>
                    <td class="right">Rp {{ number_format($row['annual_consumption_value'], 0, ',', '.') }}</td>
                    <td class="right">{{ $row['cumulative_percentage'] }}%</td>
                    <td class="right"><strong>{{ number_format($row['eoq']) }}</strong></td>
                    <td class="right">{{ $row['order_frequency'] }}x</td>
                    <td class="right">{{ number_format($row['safety_stock']) }}</td>
                    <td class="right"><strong>{{ number_format($row['rop']) }}</strong></td>
                    <td class="right">{{ number_format($row['item']->current_stock) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
