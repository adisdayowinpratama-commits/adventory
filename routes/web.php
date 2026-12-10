<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;

Route::resource('stock-outs', StockOutController::class)
    ->only(['index', 'store']);
    
Route::resource('stock-ins', StockInController::class)
    ->only(['index', 'store']);

Route::resource('suppliers', SupplierController::class)
    ->only(['index', 'store', 'update', 'destroy']);

Route::resource('categories', CategoryController::class)
    ->only(['index', 'store', 'update', 'destroy']);

Route::resource('products', ProductController::class)
    ->only(['index', 'store', 'update', 'destroy']);

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->name('dashboard');

Route::get('/', function () {
    return redirect()->route('dashboard');
})->name('home');

require __DIR__.'/settings.php';
