<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Dashboard Analitik
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Master Data
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/lookup', [ItemController::class, 'lookupByCode'])->name('items.lookup');
    Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');
    Route::get('/items/{item}/qr-label', [ItemController::class, 'qrLabel'])->name('items.qr-label');

    Route::middleware('role:admin,staff_gudang,purchasing')->group(function () {
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // Transaksi Multi-Item (Barang Masuk & Keluar)
    Route::get('/transactions', [StockTransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [StockTransactionController::class, 'create'])
        ->middleware('role:admin,staff_gudang,purchasing')
        ->name('transactions.create');
    Route::post('/transactions', [StockTransactionController::class, 'store'])
        ->middleware('role:admin,staff_gudang,purchasing')
        ->name('transactions.store');
    Route::get('/transactions/{transaction}', [StockTransactionController::class, 'show'])->name('transactions.show');

    // Purchase Order & Approval Workflow
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])
        ->middleware('role:admin,purchasing,staff_gudang')
        ->name('purchase-orders.create');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])
        ->middleware('role:admin,purchasing,staff_gudang')
        ->name('purchase-orders.store');
    Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::post('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])
        ->middleware('role:admin,manager')
        ->name('purchase-orders.approve');
    Route::post('/purchase-orders/{purchaseOrder}/reject', [PurchaseOrderController::class, 'reject'])
        ->middleware('role:admin,manager')
        ->name('purchase-orders.reject');
    Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])
        ->middleware('role:admin,staff_gudang')
        ->name('purchase-orders.receive');

    // Stock Opname (Audit Stok Fisik)
    Route::get('/stock-opnames', [StockOpnameController::class, 'index'])->name('stock-opnames.index');
    Route::get('/stock-opnames/create', [StockOpnameController::class, 'create'])
        ->middleware('role:admin,staff_gudang')
        ->name('stock-opnames.create');
    Route::post('/stock-opnames', [StockOpnameController::class, 'store'])
        ->middleware('role:admin,staff_gudang')
        ->name('stock-opnames.store');
    Route::get('/stock-opnames/{stockOpname}', [StockOpnameController::class, 'show'])->name('stock-opnames.show');
    Route::post('/stock-opnames/{stockOpname}/complete', [StockOpnameController::class, 'complete'])
        ->middleware('role:admin,manager')
        ->name('stock-opnames.complete');

    // Analisis Ilmiah: ABC + EOQ + ROP + Safety Stock
    Route::get('/analysis', [AnalysisController::class, 'index'])->name('analysis.index');
    Route::post('/analysis/recalculate', [AnalysisController::class, 'recalculate'])
        ->middleware('role:admin,manager,purchasing')
        ->name('analysis.recalculate');

    // Laporan & Export PDF/Excel
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/stock-pdf', [ReportController::class, 'stockPdf'])->name('reports.stock-pdf');
    Route::get('/reports/transactions-pdf', [ReportController::class, 'transactionsPdf'])->name('reports.transactions-pdf');
    Route::get('/reports/analysis-pdf', [ReportController::class, 'analysisPdf'])->name('reports.analysis-pdf');
    Route::get('/reports/stock-excel', [ReportController::class, 'stockExcel'])->name('reports.stock-excel');

    // Manajemen User (Admin) & Audit Trail (Admin & Manager)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->middleware('role:admin,manager')
        ->name('activity-logs.index');
});
