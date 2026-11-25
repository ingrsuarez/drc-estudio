<?php

namespace App\Http\Controllers;

use App\Models\ClientDashboard;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ClientDashboardController extends Controller
{
    public function show(Request $request, ClientDashboard $dashboard, DashboardMetricsService $metrics): View
    {
        $user = $request->user();
        $dashboard->load(['definition', 'entitlement', 'client']);

        if ($user->isClientUser() && $user->client_id !== $dashboard->client_id) {
            throw new AccessDeniedHttpException('No tenés acceso a este tablero.');
        }

        if (! $dashboard->is_active || ! $dashboard->entitlement?->isCurrentlyActive()) {
            throw new AccessDeniedHttpException('El tablero no está contratado o está inactivo.');
        }

        $permission = $dashboard->definition->permission_name;
        if (! $user->can($permission)) {
            throw new AccessDeniedHttpException('Tu rol no incluye este tablero.');
        }

        $data = $metrics->forDashboard($dashboard);

        return view('dashboards.show', [
            'dashboard' => $dashboard,
            'metrics' => $data,
        ]);
    }
}
