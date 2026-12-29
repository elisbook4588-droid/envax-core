<?php

use App\Http\Controllers\Core\OrganizationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('cash', fn () => Inertia::render('cash/index'))->name('cash.index');
        Route::get('products', fn () => Inertia::render('products/index'))->name('products.index');
        Route::get('pos', fn () => Inertia::render('sales/pos'))->name('pos.index');
        Route::get('orders', fn () => Inertia::render('module-overview', ['moduleKey' => 'orders']))->name('orders.index');
        Route::get('inventory', fn () => Inertia::render('module-overview', ['moduleKey' => 'inventory']))->name('inventory.index');
        Route::get('purchases', fn () => Inertia::render('module-overview', ['moduleKey' => 'purchases']))->name('purchases.index');
        Route::get('suppliers', fn () => Inertia::render('module-overview', ['moduleKey' => 'suppliers']))->name('suppliers.index');
        Route::get('expenses', fn () => Inertia::render('module-overview', ['moduleKey' => 'expenses']))->name('expenses.index');
        Route::get('credit', fn () => Inertia::render('module-overview', ['moduleKey' => 'credit']))->name('credit.index');
        Route::get('returns', fn () => Inertia::render('module-overview', ['moduleKey' => 'returns']))->name('returns.index');
        Route::get('customers', fn () => Inertia::render('module-overview', ['moduleKey' => 'customers']))->name('customers.index');
        Route::get('conversations', fn () => Inertia::render('module-overview', ['moduleKey' => 'conversations']))->name('conversations.index');
        Route::get('reports', fn () => Inertia::render('module-overview', ['moduleKey' => 'reports']))->name('reports.index');
        Route::get('users', fn () => Inertia::render('module-overview', ['moduleKey' => 'users']))->name('users.index');
        Route::get('settings', fn () => Inertia::render('module-overview', ['moduleKey' => 'settings']))->name('workspace-settings.index');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');

    // Core — rutas de prueba de autorización (Clase 4)
    Route::get('core/organizations/{organization}', [OrganizationController::class, 'show'])
        ->name('core.organizations.show');
});

require __DIR__.'/settings.php';
