<?php

use App\Http\Controllers\Api\AgentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:sanctum', 'agent.active'])->group(function () {
    Route::get('me', [AgentController::class, 'me'])->name('api.agents.me');
    Route::get('clients', [AgentController::class, 'clients'])->name('api.agents.clients');
    Route::get('clients/{client}/dashboards', [AgentController::class, 'dashboards'])->name('api.agents.clients.dashboards');
    Route::get('dashboards/{dashboard}', [AgentController::class, 'dashboard'])->name('api.agents.dashboards.show');
});
