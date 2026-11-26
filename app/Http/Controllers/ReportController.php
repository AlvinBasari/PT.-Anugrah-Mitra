<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Services\InventoryAnalysisService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->string('start_date')->toString() ?: now()->startOfMonth()->toDateString();
        $endDate = $request->string('end_date')->toString() ?: now()->toDateString();
        $type = $request->string('type')->toString();

        $transactionsQuery = StockTransaction::with(['user', 'supplier', 'items.item'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->latest('transaction_date')
            ->latest('id');

        if (in_array($type, ['in', 'out'], true)) {
            $transactionsQuery->where('type', $type);
        }

        $transactions = $transactionsQuery->get();
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        $summary = [
            'total_in_qty' => $transactions->where('type', 'in')->sum('total_quantity'),
            'total_out_qty' => $transactions->where('type', 'out')->sum('total_quantity'),
            'total_in_amount' => $transactions->where('type', 'in')->sum('total_amount'),
            'total_out_amount' => $transactions->where('type', 'out')->sum('total_amount'),
        ];

        return view('reports.index', compact('transactions', 'startDate', 'endDate', 'type', 'summary', 'categories', 'suppliers'));
    }

    public function stockPdf(Request $request)
    {
        $query = Item::with(['category', 'supplier'])->orderBy('abc_class')->orderBy('code');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('abc_class')) {
            $query->where('abc_class', $request->string('abc_class')->toString());
        }

        $items = $query->get();
        $totalValue = $items->sum(fn (Item $item) => $item->inventoryValue());

        $pdf = Pdf::loadView('reports.pdf-stock', compact('items', 'totalValue'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-stok-persediaan-' . now()->format('Ymd') . '.pdf');
    }

    public function transactionsPdf(Request $request)
    {
        $startDate = $request->string('start_date')->toString() ?: now()->startOfMonth()->toDateString();
        $endDate = $request->string('end_date')->toString() ?: now()->toDateString();
        $type = $request->string('type')->toString();

        $query = StockTransaction::with(['user', 'supplier', 'items.item'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->orderBy('transaction_date');

        if (in_array($type, ['in', 'out'], true)) {
            $query->where('type', $type);
        }

        $transactions = $query->get();

        $pdf = Pdf::loadView('reports.pdf-transactions', compact('transactions', 'startDate', 'endDate', 'type'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("laporan-transaksi-{$startDate}-sd-{$endDate}.pdf");
    }

    public function analysisPdf(Request $request, InventoryAnalysisService $service)
    {
        $periodDays = $request->integer('period', 180);
        $analysis = $service->analyzeAll($periodDays, false);

        $pdf = Pdf::loadView('reports.pdf-analysis', compact('analysis', 'periodDays'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-analisis-abc-eoq-rop-' . now()->format('Ymd') . '.pdf');
    }

    public function stockExcel()
    {
        $items = Item::with(['category', 'supplier'])->orderBy('code')->get();
        $filename = 'laporan-stok-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar dibuka rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Barang',
                'Nama Barang',
                'Kategori',
                'Supplier',
                'Lokasi',
                'Stok Saat Ini',
                'Satuan',
                'Harga Beli',
                'Valuasi Stok',
                'Kelas ABC',
                'EOQ (Unit)',
                'Safety Stock',
                'ROP',
                'Status',
            ]);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item->code,
                    $item->name,
                    $item->category?->name,
                    $item->supplier?->name,
                    $item->location ?? '-',
                    $item->current_stock,
                    $item->unit,
                    $item->purchase_price,
                    $item->inventoryValue(),
                    $item->abc_class ?? '-',
                    $item->eoq_qty,
                    $item->safety_stock,
                    $item->reorder_point,
                    strtoupper($item->stockStatus()),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
