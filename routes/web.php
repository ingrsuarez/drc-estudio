<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\EntitlementController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\HomeDashboardController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', HomeDashboardController::class)->name('dashboard');

    Route::view('profile', 'profile')->name('profile');

    Route::get('/tableros/{dashboard}', [ClientDashboardController::class, 'show'])
        ->name('dashboards.show');

    Route::middleware(['role:super_admin|analyst'])->prefix('admin')->name('admin.')->group(function () {
        Route::resource('clients', ClientController::class)->except(['show', 'destroy']);

        Route::get('clients/{client}/entitlements', [EntitlementController::class, 'index'])
            ->name('entitlements.index');
        Route::post('clients/{client}/entitlements', [EntitlementController::class, 'store'])
            ->name('entitlements.store');
        Route::patch('entitlements/{entitlement}/toggle', [EntitlementController::class, 'toggle'])
            ->name('entitlements.toggle');
    });
});

require __DIR__.'/auth.php';
