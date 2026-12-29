<?php

use App\Http\Controllers\Warehouse\CycleCountController;
use App\Http\Controllers\Warehouse\ProductController;
use App\Http\Controllers\Warehouse\StockMovementController;
use App\Http\Controllers\Cash\CashSessionController;
use App\Http\Controllers\Cash\CashExpenseController;
use App\Http\Controllers\Orders\OrderController;
use App\Http\Controllers\Crm\CustomerController;
use App\Http\Controllers\Core\ApiSessionController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Pricing\ProductPriceQuoteController;
use App\Http\Controllers\Purchases\PurchaseController;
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

// Browser POS uses the existing Laravel session; retain cookie and CSRF middleware.
Route::middleware('web')->group(function (): void {

Route::get('v1/session', [ApiSessionController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('api.session.show');

Route::post('v1/sales', [SaleController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('api.sales.store');
Route::get('v1/sales/{sale}/receipt', [SaleController::class, 'show'])
    ->whereNumber('sale')->middleware(['auth', 'verified'])->name('api.sales.receipt');

Route::get('v1/pricing/products/{sku}/quote', [ProductPriceQuoteController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('api.pricing.products.quote');

Route::prefix('v1/warehouse')->name('api.warehouse.')->middleware(['auth', 'verified'])->group(function () {
    // Todos los endpoints Warehouse derivan organización y sede del usuario autenticado.
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{sku}', [ProductController::class, 'show'])->name('products.show');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::put('/products/{sku}/commercial-profile', [ProductController::class, 'updateCommercialProfile'])->name('products.profile.update');
    Route::get('/products/{product}/balance', [ProductController::class, 'balance'])->name('products.balance');
    Route::post('/movements', [StockMovementController::class, 'store'])->name('movements.store');

    // Conteos cíclicos: el contexto se deriva del usuario autenticado.
    Route::post('/counts', [CycleCountController::class, 'store'])->name('counts.store');
    Route::get('/counts/pending', [CycleCountController::class, 'pending'])->name('counts.pending');
    Route::post('/counts/{count}/approve', [CycleCountController::class, 'approve'])->whereNumber('count')->name('counts.approve');
    Route::post('/counts/{count}/recount', [CycleCountController::class, 'recount'])->whereNumber('count')->name('counts.recount');
});

Route::prefix('v1/cash')->name('api.cash.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/sessions', [CashSessionController::class, 'index'])->name('sessions.index');
    Route::get('/sessions/current', [CashSessionController::class, 'current'])->name('sessions.current');
    Route::get('/sessions/{session}', [CashSessionController::class, 'show'])->whereNumber('session')->name('sessions.show');
    Route::post('/sessions/open', [CashSessionController::class, 'open'])->name('sessions.open');
    Route::post('/sessions/{session}/handoff', [CashSessionController::class, 'handoff'])->whereNumber('session')->name('sessions.handoff');
    Route::post('/sessions/{session}/movements', [CashSessionController::class, 'movement'])->whereNumber('session')->name('sessions.movements.store');
    Route::post('/movements/{movement}/reverse', [CashSessionController::class, 'reverseMovement'])->whereNumber('movement')->name('movements.reverse');
    Route::post('/sessions/{session}/count', [CashSessionController::class, 'count'])->whereNumber('session')->name('sessions.counts.store');
    Route::post('/counts/{count}/approve', [CashSessionController::class, 'approve'])->whereNumber('count')->name('counts.approve');
    Route::post('/sessions/{session}/expenses', [CashExpenseController::class, 'store'])->whereNumber('session')->name('expenses.store');
    Route::post('/expenses/{expense}/approve', [CashExpenseController::class, 'approve'])->whereNumber('expense')->name('expenses.approve');
    Route::get('/expenses/{expense}/support', [CashExpenseController::class, 'support'])->whereNumber('expense')->name('expenses.support');
});

Route::prefix('v1/orders')->name('api.orders.')->middleware(['auth', 'verified'])->group(function () {
    Route::post('/', [OrderController::class, 'store'])->name('store');
    Route::post('/{order}/confirm', [OrderController::class, 'confirm'])->whereNumber('order')->name('confirm');
    Route::post('/{order}/release', [OrderController::class, 'release'])->whereNumber('order')->name('release');
    Route::post('/{order}/fulfill', [OrderController::class, 'fulfill'])->whereNumber('order')->name('fulfill');
    Route::post('/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('cancel');
    Route::post('/{order}/payment-result', [OrderController::class, 'paymentResult'])->whereNumber('order')->name('payment-result');
});

Route::prefix('v1/purchases')->name('api.purchases.')->middleware(['auth', 'verified'])->group(function () {
    Route::post('/', [PurchaseController::class, 'store'])->name('store');
    Route::post('/{purchase}/receive', [PurchaseController::class, 'receive'])->whereNumber('purchase')->name('receive');
});

Route::prefix('v1/crm')->name('api.crm.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/customers/{customerNumber}', [CustomerController::class, 'show'])->name('customers.show');
});

});
