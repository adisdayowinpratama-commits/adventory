<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseTransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->name('home');

Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    /*
    |----------------------------------------------------------------------
    | Administrator & Petugas Gudang
    |----------------------------------------------------------------------
    | Petugas hanya melihat master data (barang & kategori), mencatat
    | transaksi, dan memantau persediaan.
    */
    Route::resource('products', ProductController::class)->only(['index']);
    Route::resource('categories', CategoryController::class)->only(['index']);

    Route::resource('stock-ins', StockInController::class)->only(['index', 'store']);
    Route::resource('stock-outs', StockOutController::class)->only(['index', 'store']);
    Route::resource('stock-opnames', StockOpnameController::class)->only(['index', 'store']);

    Route::get('transfers', [WarehouseTransferController::class, 'index'])->name('transfers.index');
    Route::post('transfers', [WarehouseTransferController::class, 'store'])->name('transfers.store');

    Route::get('inventory/report', [InventoryController::class, 'report'])->name('inventory.report');
    Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');

    /*
    |----------------------------------------------------------------------
    | Khusus Administrator (kelola master data)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        Route::resource('products', ProductController::class)->only(['store', 'update', 'destroy']);
        Route::resource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
        Route::resource('suppliers', SupplierController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('warehouses', WarehouseController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});

require __DIR__.'/settings.php';
