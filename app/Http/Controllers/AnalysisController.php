<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\InventoryAnalysisService;
use Illuminate\Http\Request;

class AnalysisController extends Controller
{
    public function index(Request $request, InventoryAnalysisService $service)
    {
        $periodDays = $request->integer('period', 180);
        if (! in_array($periodDays, [90, 180, 365], true)) {
            $periodDays = 180;
        }

        $analysis = $service->analyzeAll($periodDays, false);

        return view('analysis.index', compact('analysis', 'periodDays'));
    }

    public function recalculate(Request $request, InventoryAnalysisService $service)
    {
        $periodDays = $request->integer('period', 180);
        if (! in_array($periodDays, [90, 180, 365], true)) {
            $periodDays = 180;
        }

        $service->analyzeAll($periodDays, true);

        ActivityLog::record(
            'recalculated',
            'InventoryAnalysis',
            "Menjalankan sinkronisasi Analisis ABC, EOQ, ROP, dan Safety Stock (periode {$periodDays} hari)."
        );

        return redirect()
            ->route('analysis.index', ['period' => $periodDays])
            ->with('success', "Klasifikasi ABC, EOQ, ROP, dan Safety Stock (periode {$periodDays} hari) berhasil disinkronkan ke master barang.");
    }
}
