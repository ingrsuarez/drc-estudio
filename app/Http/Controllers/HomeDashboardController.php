<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientDashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->hasRole('agent') && $user->isStudioUser()) {
            return view('dashboard', [
                'mode' => 'agent',
            ]);
        }

        if ($user->isStudioUser()) {
            return view('dashboard', [
                'clientsCount' => Client::count(),
                'dashboardsCount' => ClientDashboard::count(),
                'mode' => 'studio',
            ]);
        }

        $dashboards = ClientDashboard::query()
            ->where('client_id', $user->client_id)
            ->where('is_active', true)
            ->whereHas('entitlement', fn ($q) => $q->where('is_active', true))
            ->with('definition')
            ->get()
            ->filter(fn (ClientDashboard $d) => $user->can($d->definition->permission_name));

        return view('dashboard', [
            'mode' => 'client',
            'dashboards' => $dashboards,
            'client' => $user->client,
        ]);
    }
}
