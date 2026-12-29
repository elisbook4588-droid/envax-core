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
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');

    // Core — rutas de prueba de autorización (Clase 4)
    Route::get('core/organizations/{organization}', [OrganizationController::class, 'show'])
        ->name('core.organizations.show');
});

require __DIR__.'/settings.php';
