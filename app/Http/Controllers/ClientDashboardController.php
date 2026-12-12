<?php

namespace App\Http\Controllers;

use App\Models\ClientDashboard;
use App\Services\CashFlowForecast;
use App\Services\DashboardMetricsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ClientDashboardController extends Controller
{
    public function show(Request $request, ClientDashboard $dashboard, DashboardMetricsService $metrics): View
    {
        $this->ensureVisible($request, $dashboard);

        return view('dashboards.show', [
            'dashboard' => $dashboard,
            'metrics' => $metrics->forDashboard($dashboard),
            'cash' => $this->cash($dashboard),
        ]);
    }

    public function pdf(Request $request, ClientDashboard $dashboard, DashboardMetricsService $metrics): Response
    {
        $this->ensureVisible($request, $dashboard);

        $document = Pdf::loadView('dashboards.pdf', [
            'dashboard' => $dashboard,
            'metrics' => $metrics->forDashboard($dashboard),
            'cash' => $this->cash($dashboard),
        ])->setPaper('a4');

        $name = Str::slug($dashboard->title);
        $name = $name !== '' ? $name : 'tablero';

        return $document->download($name.'.pdf');
    }

    /**
     * @return array{opening: float, shortfall: bool, weeks: list<array{week_start: string, expected_in: float, expected_out: float, balance: float}>}|null
     */
    private function cash(ClientDashboard $dashboard): ?array
    {
        if ($dashboard->definition->code !== 'caja') {
            return null;
        }

        return app(CashFlowForecast::class)->present($dashboard->client);
    }

    private function ensureVisible(Request $request, ClientDashboard $dashboard): void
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
    }
}
