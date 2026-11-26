<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalItems = Item::count();
        $totalStockUnits = (int) Item::sum('current_stock');
        $totalInventoryValue = (float) Item::select(DB::raw('SUM(current_stock * purchase_price) as total'))->value('total');

        $criticalItems = Item::with(['category', 'supplier'])
            ->where(function ($q) {
                $q->whereColumn('current_stock', '<=', 'reorder_point')
                    ->orWhereColumn('current_stock', '<=', 'min_stock');
            })
            ->orderBy('abc_class')
            ->orderBy('current_stock')
            ->get();

        $pendingPoCount = PurchaseOrder::where('status', 'pending')->count();
        $approvedPoCount = PurchaseOrder::where('status', 'approved')->count();

        // Data grafik 6 bulan terakhir (Barang Masuk vs Keluar)
        $months = [];
        $inboundSeries = [];
        $outboundSeries = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $months[] = $date->translatedFormat('M Y');

            $inboundSeries[] = (int) StockTransaction::where('type', 'in')
                ->whereYear('transaction_date', $date->year)
                ->whereMonth('transaction_date', $date->month)
                ->sum('total_quantity');

            $outboundSeries[] = (int) StockTransaction::where('type', 'out')
                ->whereYear('transaction_date', $date->year)
                ->whereMonth('transaction_date', $date->month)
                ->sum('total_quantity');
        }

        // Distribusi Kelas ABC
        $abcCounts = [
            'A' => Item::where('abc_class', 'A')->count(),
            'B' => Item::where('abc_class', 'B')->count(),
            'C' => Item::where('abc_class', 'C')->count(),
        ];

        $recentTransactions = StockTransaction::with(['user', 'supplier'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(8)
            ->get();

        return view('dashboard.index', compact(
            'totalItems',
            'totalStockUnits',
            'totalInventoryValue',
            'criticalItems',
            'pendingPoCount',
            'approvedPoCount',
            'months',
            'inboundSeries',
            'outboundSeries',
            'abcCounts',
            'recentTransactions'
        ));
    }
}
