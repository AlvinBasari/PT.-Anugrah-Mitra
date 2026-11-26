<?php

namespace Tests\Unit;

use App\Services\InventoryAnalysisService;
use Tests\TestCase;

class InventoryAnalysisServiceTest extends TestCase
{
    public function test_eoq_rop_and_safety_stock_formulas_are_mathematically_accurate(): void
    {
        $service = new InventoryAnalysisService();

        // Kasus uji manual:
        // D = 365 unit/tahun -> avg_daily = 1.0 unit/hari
        // S = Rp 100.000/order
        // Harga beli = Rp 1.000.000, Biaya simpan = 10% -> H = Rp 100.000/unit/tahun
        // EOQ = sqrt((2 * 365 * 100000) / 100000) = sqrt(730) = 27.018 -> ceil = 28 unit
        // Lead Time (L) = 5 hari, max_daily = 3 unit/hari
        // Safety Stock (SS) = ceil((3 - 1) * 5) = 10 unit
        // ROP = ceil((1 * 5) + 10) = 15 unit
        $metrics = $service->calculateItemMetrics(
            annualDemand: 365,
            orderingCost: 100000,
            purchasePrice: 1000000,
            holdingCostPercent: 10,
            leadTimeDays: 5,
            maxDailyDemand: 3
        );

        $this->assertEquals(1.0, $metrics['avg_daily_demand']);
        $this->assertEquals(100000.0, $metrics['holding_cost_per_unit']);
        $this->assertEquals(28, $metrics['eoq']);
        $this->assertEquals(10, $metrics['safety_stock']);
        $this->assertEquals(15, $metrics['rop']);
        $this->assertGreaterThan(0, $metrics['total_inventory_cost']);
    }

    public function test_zero_demand_returns_safe_zero_metrics(): void
    {
        $service = new InventoryAnalysisService();

        $metrics = $service->calculateItemMetrics(
            annualDemand: 0,
            orderingCost: 50000,
            purchasePrice: 500000,
            holdingCostPercent: 10,
            leadTimeDays: 3,
            maxDailyDemand: 0
        );

        $this->assertEquals(0, $metrics['eoq']);
        $this->assertEquals(0, $metrics['safety_stock']);
        $this->assertEquals(0, $metrics['rop']);
    }
}
