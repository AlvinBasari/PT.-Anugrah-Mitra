<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockTransactionItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryAnalysisService
{
    /**
     * Hitung EOQ, Safety Stock, ROP, dan Klasifikasi ABC untuk seluruh barang.
     *
     * Rumus:
     * - EOQ = sqrt((2 * D * S) / H)
     *   D = Permintaan tahunan (unit/tahun)
     *   S = Biaya pemesanan per order (Rp)
     *   H = Biaya penyimpanan per unit per tahun (purchase_price * holding_cost_percent / 100)
     * - Safety Stock (SS) = ceil((d_max - d_avg) * L)
     * - Reorder Point (ROP) = ceil((d_avg * L) + SS)
     * - ABC = Klasifikasi Pareto berdasarkan Nilai Konsumsi Tahunan (D * harga_beli):
     *   Kelas A <= 80%, Kelas B <= 95%, Kelas C > 95%
     */
    public function analyzeAll(int $periodDays = 365, bool $persist = false): array
    {
        $periodDays = max(30, min(365, $periodDays));
        $startDate = Carbon::now()->subDays($periodDays)->startOfDay();

        $items = Item::with(['category', 'supplier'])->get();

        // Total permintaan keluar per barang dalam periode analisis
        $outboundTotals = StockTransactionItem::query()
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_items.stock_transaction_id')
            ->where('stock_transactions.type', 'out')
            ->where('stock_transactions.transaction_date', '>=', $startDate->toDateString())
            ->select(
                'stock_transaction_items.item_id',
                DB::raw('SUM(stock_transaction_items.quantity) as total_qty')
            )
            ->groupBy('stock_transaction_items.item_id')
            ->pluck('total_qty', 'item_id');

        // Permintaan harian maksimum per barang dalam periode analisis
        $dailySums = StockTransactionItem::query()
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_items.stock_transaction_id')
            ->where('stock_transactions.type', 'out')
            ->where('stock_transactions.transaction_date', '>=', $startDate->toDateString())
            ->select(
                'stock_transaction_items.item_id',
                'stock_transactions.transaction_date',
                DB::raw('SUM(stock_transaction_items.quantity) as daily_qty')
            )
            ->groupBy('stock_transaction_items.item_id', 'stock_transactions.transaction_date')
            ->get();

        $maxDailyByItem = $dailySums
            ->groupBy('item_id')
            ->map(fn (Collection $rows) => (float) $rows->max('daily_qty'));

        $results = [];

        foreach ($items as $item) {
            $periodDemand = (float) ($outboundTotals[$item->id] ?? 0);
            $annualDemand = $periodDays < 365
                ? ($periodDemand * (365 / $periodDays))
                : $periodDemand;

            $leadTime = $item->effectiveLeadTime();
            $maxDaily = (float) ($maxDailyByItem[$item->id] ?? 0);

            $metrics = $this->calculateItemMetrics(
                annualDemand: $annualDemand,
                orderingCost: (float) $item->ordering_cost,
                purchasePrice: (float) $item->purchase_price,
                holdingCostPercent: (float) $item->holding_cost_percent,
                leadTimeDays: $leadTime,
                maxDailyDemand: $maxDaily
            );

            $annualConsumptionValue = $annualDemand * (float) $item->purchase_price;

            $results[] = [
                'item' => $item,
                'period_demand' => (int) round($periodDemand),
                'annual_demand' => (int) round($annualDemand),
                'annual_consumption_value' => round($annualConsumptionValue, 2),
                'avg_daily_demand' => $metrics['avg_daily_demand'],
                'max_daily_demand' => $metrics['max_daily_demand'],
                'holding_cost_per_unit' => $metrics['holding_cost_per_unit'],
                'eoq' => $metrics['eoq'],
                'order_frequency' => $metrics['order_frequency'],
                'order_cycle_days' => $metrics['order_cycle_days'],
                'total_inventory_cost' => $metrics['total_inventory_cost'],
                'safety_stock' => $metrics['safety_stock'],
                'rop' => $metrics['rop'],
                'lead_time_days' => $leadTime,
                'needs_reorder' => $item->current_stock <= max($metrics['rop'], $item->min_stock),
            ];
        }

        // Urutkan menurun berdasarkan Nilai Konsumsi Tahunan untuk Klasifikasi ABC
        usort($results, fn (array $a, array $b) => $b['annual_consumption_value'] <=> $a['annual_consumption_value']);

        $grandTotalValue = array_sum(array_column($results, 'annual_consumption_value'));
        $cumulativeValue = 0.0;

        $summary = [
            'A' => ['count' => 0, 'value' => 0.0, 'percentage' => 0.0],
            'B' => ['count' => 0, 'value' => 0.0, 'percentage' => 0.0],
            'C' => ['count' => 0, 'value' => 0.0, 'percentage' => 0.0],
        ];

        foreach ($results as $idx => &$row) {
            $valueShare = $grandTotalValue > 0
                ? ($row['annual_consumption_value'] / $grandTotalValue) * 100
                : 0.0;

            $cumulativeValue += $row['annual_consumption_value'];
            $cumulativePercent = $grandTotalValue > 0
                ? ($cumulativeValue / $grandTotalValue) * 100
                : 100.0;

            if ($row['annual_consumption_value'] <= 0) {
                $abcClass = 'C';
            } elseif ($cumulativePercent <= 80.0 || $idx === 0) {
                $abcClass = 'A';
            } elseif ($cumulativePercent <= 95.0) {
                $abcClass = 'B';
            } else {
                $abcClass = 'C';
            }

            $row['value_percentage'] = round($valueShare, 2);
            $row['cumulative_percentage'] = round($cumulativePercent, 2);
            $row['abc_class'] = $abcClass;

            $summary[$abcClass]['count']++;
            $summary[$abcClass]['value'] += $row['annual_consumption_value'];

            if ($persist) {
                $row['item']->update([
                    'abc_class' => $abcClass,
                    'eoq_qty' => $row['eoq'],
                    'safety_stock' => $row['safety_stock'],
                    'reorder_point' => $row['rop'],
                ]);
            }
        }
        unset($row);

        foreach (['A', 'B', 'C'] as $cls) {
            $summary[$cls]['value'] = round($summary[$cls]['value'], 2);
            $summary[$cls]['percentage'] = $grandTotalValue > 0
                ? round(($summary[$cls]['value'] / $grandTotalValue) * 100, 2)
                : 0.0;
        }

        return [
            'period_days' => $periodDays,
            'grand_total_value' => round($grandTotalValue, 2),
            'summary' => $summary,
            'items' => $results,
        ];
    }

    /**
     * Perhitungan murni EOQ, Safety Stock, dan ROP untuk 1 barang (mudah diuji di Unit Test).
     */
    public function calculateItemMetrics(
        float $annualDemand,
        float $orderingCost,
        float $purchasePrice,
        float $holdingCostPercent,
        int $leadTimeDays,
        float $maxDailyDemand = 0.0
    ): array {
        $avgDailyDemand = $annualDemand / 365;
        $holdingCostPerUnit = $purchasePrice * ($holdingCostPercent / 100);

        if ($annualDemand <= 0 || $orderingCost <= 0 || $holdingCostPerUnit <= 0) {
            return [
                'avg_daily_demand' => round($avgDailyDemand, 2),
                'max_daily_demand' => round($maxDailyDemand, 2),
                'holding_cost_per_unit' => round($holdingCostPerUnit, 2),
                'eoq' => 0,
                'order_frequency' => 0.0,
                'order_cycle_days' => 0,
                'total_inventory_cost' => 0.0,
                'safety_stock' => 0,
                'rop' => 0,
            ];
        }

        $eoqExact = sqrt((2 * $annualDemand * $orderingCost) / $holdingCostPerUnit);
        $eoq = max(1, (int) ceil($eoqExact));

        $orderFrequency = $annualDemand / $eoq;
        $orderCycleDays = $orderFrequency > 0 ? (int) round(365 / $orderFrequency) : 0;

        $totalInventoryCost = (($annualDemand / $eoq) * $orderingCost) + (($eoq / 2) * $holdingCostPerUnit);

        // Safety Stock = (d_max - d_avg) * Lead Time
        $effectiveMaxDaily = $maxDailyDemand > $avgDailyDemand
            ? $maxDailyDemand
            : ($avgDailyDemand * 1.25);

        $safetyStock = (int) ceil(max(0, ($effectiveMaxDaily - $avgDailyDemand) * $leadTimeDays));
        $rop = (int) ceil(($avgDailyDemand * $leadTimeDays) + $safetyStock);

        return [
            'avg_daily_demand' => round($avgDailyDemand, 2),
            'max_daily_demand' => round($effectiveMaxDaily, 2),
            'holding_cost_per_unit' => round($holdingCostPerUnit, 2),
            'eoq' => $eoq,
            'order_frequency' => round($orderFrequency, 2),
            'order_cycle_days' => $orderCycleDays,
            'total_inventory_cost' => round($totalInventoryCost, 2),
            'safety_stock' => $safetyStock,
            'rop' => $rop,
        ];
    }
}
