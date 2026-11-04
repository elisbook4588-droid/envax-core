<?php

use App\Http\Controllers\Warehouse\CycleCountController;
use App\Http\Controllers\Warehouse\ProductController;
use App\Http\Controllers\Warehouse\StockMovementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — HOLAMIGO CORE (monolito modular)
|--------------------------------------------------------------------------
|
| Rutas agrupadas por dominio bajo /api/v1/{dominio}.
| Cada dominio es un bounded context; no comparten entidades mutables.
| La comunicación entre dominios se hace por contratos de hechos confirmados.
|
| Dominio Warehouse (WMS acotado) — Clase 5
*/

Route::prefix('api/v1/warehouse')->name('api.warehouse.')->group(function () {
    // Productos (SKU físico de WMS)
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{sku}', [ProductController::class, 'show'])->name('products.show');

    // Saldo de stock
    Route::get('/products/{product}/balance', [ProductController::class, 'balance'])->name('products.balance');

    // Movimientos de stock confirmados
    Route::post('/movements', [StockMovementController::class, 'store'])->name('movements.store');

    // Conteos cíclicos
    Route::post('/counts', [CycleCountController::class, 'store'])->name('counts.store');
    Route::get('/counts/pending', [CycleCountController::class, 'pending'])->name('counts.pending');
});
