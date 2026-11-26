<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label QR — {{ $item->code }}</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; padding: 24px; background: #f8fafc; }
        .label { width: 320px; background: #fff; border: 2px solid #0f172a; border-radius: 10px; padding: 16px; text-align: center; }
        .company { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; }
        .qr { width: 180px; height: 180px; margin: 10px auto; }
        .qr svg { width: 100%; height: 100%; }
        .code { font-family: monospace; font-size: 18px; font-weight: bold; margin-top: 4px; }
        .name { font-size: 13px; font-weight: bold; margin-top: 6px; color: #0f172a; }
        .meta { font-size: 11px; color: #475569; margin-top: 4px; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div>
        <div class="label">
            <div class="company">PT. Anugrah Mitra Teknologi</div>
            <div class="qr">{!! $qrSvg !!}</div>
            <div class="code">{{ $item->code }}</div>
            <div class="name">{{ $item->name }}</div>
            <div class="meta">Rak: {{ $item->location ?? '-' }} · Kelas ABC: {{ $item->abc_class ?? '-' }} · ROP: {{ $item->reorder_point }}</div>
        </div>
        <div class="no-print" style="text-align:center; margin-top: 16px;">
            <button onclick="window.print()" style="padding: 8px 18px; background: #4f46e5; color: #fff; border: 0; border-radius: 6px; cursor: pointer;">
                Cetak Label
            </button>
        </div>
    </div>
</body>
</html>
