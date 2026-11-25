<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EntitlementController extends Controller
{
    public function index(Client $client): View
    {
        $client->load(['dashboards.definition', 'entitlements.dashboard.definition']);
        $definitions = DashboardDefinition::orderBy('name')->get();

        return view('admin.entitlements.index', compact('client', 'definitions'));
    }

    public function store(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'dashboard_definition_id' => ['required', 'exists:dashboard_definitions,id'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $definition = DashboardDefinition::findOrFail($data['dashboard_definition_id']);

        $dashboard = ClientDashboard::updateOrCreate(
            [
                'client_id' => $client->id,
                'dashboard_definition_id' => $definition->id,
            ],
            [
                'title' => $data['title'] ?: ($definition->name.' — '.$client->name),
                'is_active' => true,
            ]
        );

        ClientDashboardEntitlement::updateOrCreate(
            [
                'client_id' => $client->id,
                'client_dashboard_id' => $dashboard->id,
            ],
            [
                'is_active' => true,
                'starts_on' => now()->toDateString(),
            ]
        );

        return back()->with('status', 'Tablero asignado al cliente.');
    }

    public function toggle(ClientDashboardEntitlement $entitlement): RedirectResponse
    {
        $entitlement->update(['is_active' => ! $entitlement->is_active]);

        return back()->with('status', 'Entitlement actualizado.');
    }
}
