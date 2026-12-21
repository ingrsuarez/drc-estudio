<?php

use App\Http\Controllers\Admin\AgentController;
use App\Http\Controllers\Admin\BankReconciliationController;
use App\Http\Controllers\Admin\CashFlowController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ClientImportController;
use App\Http\Controllers\Admin\ClientUserController;
use App\Http\Controllers\Admin\ClientWarehouseController;
use App\Http\Controllers\Admin\ConnectionController;
use App\Http\Controllers\Admin\DashboardChartController;
use App\Http\Controllers\Admin\DashboardOrderController;
use App\Http\Controllers\Admin\EntitlementController;
use App\Http\Controllers\Admin\TaxDueController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\HomeDashboardController;
use App\Http\Controllers\TaxDueCalendarController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', HomeDashboardController::class)->name('dashboard');

    Route::view('profile', 'profile')->name('profile');

    Route::get('/vencimientos', [TaxDueCalendarController::class, 'index'])
        ->name('tax-dues.index');

    Route::get('/tableros/{dashboard}', [ClientDashboardController::class, 'show'])
        ->name('dashboards.show');
    Route::get('/tableros/{dashboard}/pdf', [ClientDashboardController::class, 'pdf'])
        ->name('dashboards.pdf');

    Route::middleware(['role:super_admin|analyst'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('vencimientos', [TaxDueController::class, 'index'])->name('tax-dues.index');
        Route::post('vencimientos', [TaxDueController::class, 'store'])->name('tax-dues.store');
        Route::delete('vencimientos/{taxDue}', [TaxDueController::class, 'destroy'])->name('tax-dues.destroy');

        Route::resource('clients', ClientController::class)->except(['show', 'destroy']);

        Route::get('clients/{client}/warehouse', ClientWarehouseController::class)
            ->name('clients.warehouse');

        Route::get('clients/{client}/imports', [ClientImportController::class, 'index'])
            ->name('clients.imports');
        Route::post('clients/{client}/imports', [ClientImportController::class, 'store'])
            ->name('clients.imports.store');

        Route::get('clients/{client}/reconciliation', [BankReconciliationController::class, 'index'])
            ->name('clients.reconciliation');
        Route::post('clients/{client}/reconciliation', [BankReconciliationController::class, 'store'])
            ->name('clients.reconciliation.store');
        Route::delete('clients/{client}/reconciliation/{reconciliation}', [BankReconciliationController::class, 'destroy'])
            ->name('clients.reconciliation.destroy')
            ->scopeBindings();

        Route::get('clients/{client}/users', [ClientUserController::class, 'index'])
            ->name('clients.users.index');
        Route::post('clients/{client}/users', [ClientUserController::class, 'store'])
            ->name('clients.users.store');

        Route::get('clients/{client}/entitlements', [EntitlementController::class, 'index'])
            ->name('entitlements.index');
        Route::post('clients/{client}/entitlements', [EntitlementController::class, 'store'])
            ->name('entitlements.store');
        Route::patch('entitlements/{entitlement}/toggle', [EntitlementController::class, 'toggle'])
            ->name('entitlements.toggle');

        Route::scopeBindings()->group(function () {
            Route::get('clients/{client}/dashboards/{dashboard}/edit', [EntitlementController::class, 'edit'])
                ->name('dashboards.edit');
            Route::put('clients/{client}/dashboards/{dashboard}', [EntitlementController::class, 'update'])
                ->name('dashboards.update');
            Route::post('clients/{client}/dashboards/{dashboard}/charts', [DashboardChartController::class, 'store'])
                ->name('dashboards.charts.store');
            Route::put('clients/{client}/dashboards/{dashboard}/charts/{chart}', [DashboardChartController::class, 'update'])
                ->name('dashboards.charts.update');
            Route::delete('clients/{client}/dashboards/{dashboard}/charts/{chart}', [DashboardChartController::class, 'destroy'])
                ->name('dashboards.charts.destroy');
            Route::post('clients/{client}/dashboards/{dashboard}/order', DashboardOrderController::class)
                ->name('dashboards.order');
            Route::put('clients/{client}/dashboards/{dashboard}/cash', [CashFlowController::class, 'update'])
                ->name('dashboards.cash');
        });

        Route::middleware('role:super_admin')->group(function () {
            Route::get('agents', [AgentController::class, 'index'])->name('agents.index');
            Route::post('agents', [AgentController::class, 'store'])->name('agents.store');
            Route::post('agents/{agent}/token', [AgentController::class, 'token'])->name('agents.token');
        });

        Route::middleware(['permission:connections.manage'])->scopeBindings()->group(function () {
            Route::get('clients/{client}/connections', [ConnectionController::class, 'index'])
                ->name('connections.index');
            Route::get('clients/{client}/connections/create', [ConnectionController::class, 'create'])
                ->name('connections.create');
            Route::post('clients/{client}/connections', [ConnectionController::class, 'store'])
                ->name('connections.store');
            Route::get('clients/{client}/connections/{connection}/edit', [ConnectionController::class, 'edit'])
                ->name('connections.edit');
            Route::put('clients/{client}/connections/{connection}', [ConnectionController::class, 'update'])
                ->name('connections.update');
            Route::post('clients/{client}/connections/{connection}/test', [ConnectionController::class, 'test'])
                ->name('connections.test');
            Route::post('clients/{client}/connections/{connection}/sync', [ConnectionController::class, 'sync'])
                ->name('connections.sync');
        });
    });
});

require __DIR__.'/auth.php';
