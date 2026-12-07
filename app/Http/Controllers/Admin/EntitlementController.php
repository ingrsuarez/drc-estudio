<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Services\DashboardLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EntitlementController extends Controller
{
    public function index(Client $client, DashboardLayout $layout): View
    {
        $client->load(['dashboards.definition', 'entitlements.dashboard.definition']);
        $definitions = DashboardDefinition::query()->orderBy('name')->get();

        return view('admin.entitlements.index', [
            'client' => $client,
            'definitions' => $definitions,
            'layout' => $layout,
        ]);
    }

    public function store(Request $request, Client $client, DashboardLayout $layout): RedirectResponse
    {
        $data = $this->validateDashboard($request, $client, $layout);

        $definition = DashboardDefinition::query()->findOrFail($data['dashboard_definition_id']);

        $dashboard = $client->dashboards()->create([
            'dashboard_definition_id' => $definition->id,
            'title' => $data['title'],
            'layout' => $layout->compose($definition->code, $data),
            'is_active' => true,
        ]);

        ClientDashboardEntitlement::query()->create([
            'client_id' => $client->id,
            'client_dashboard_id' => $dashboard->id,
            'is_active' => true,
            'starts_on' => now()->toDateString(),
        ]);

        return redirect()
            ->route('admin.entitlements.index', $client)
            ->with('status', 'Tablero creado.');
    }

    public function edit(Client $client, ClientDashboard $dashboard, DashboardLayout $layout): View
    {
        $dashboard->load('definition');

        return view('admin.dashboards.edit', [
            'client' => $client,
            'dashboard' => $dashboard,
            'layout' => $layout,
            'widgets' => $layout->widgetsFor($dashboard->definition->code),
        ]);
    }

    public function update(Request $request, Client $client, ClientDashboard $dashboard, DashboardLayout $layout): RedirectResponse
    {
        $dashboard->load('definition');
        $data = $this->validateDashboard($request, $client, $layout, $dashboard);

        $dashboard->update([
            'title' => $data['title'],
            'layout' => $layout->compose($dashboard->definition->code, $data, $dashboard->layout),
        ]);

        return redirect()
            ->route('admin.entitlements.index', $client)
            ->with('status', 'Tablero actualizado.');
    }

    public function toggle(ClientDashboardEntitlement $entitlement): RedirectResponse
    {
        $entitlement->update(['is_active' => ! $entitlement->is_active]);

        return back()->with('status', 'Entitlement actualizado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDashboard(Request $request, Client $client, DashboardLayout $layout, ?ClientDashboard $dashboard = null): array
    {
        $definitionId = $dashboard?->dashboard_definition_id ?? $request->input('dashboard_definition_id');
        $code = DashboardDefinition::query()->find($definitionId)?->code;

        $rules = [
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('client_dashboards', 'title')
                    ->where('client_id', $client->id)
                    ->ignore($dashboard?->id),
            ],
            'period_preset' => ['required', Rule::in(array_keys(DashboardLayout::PRESETS))],
            'period_from' => ['nullable', 'required_if:period_preset,custom', 'date'],
            'period_to' => ['nullable', 'required_if:period_preset,custom', 'date', 'after_or_equal:period_from'],
            'widgets' => ['required', 'array', 'min:1'],
            'widgets.*' => ['string', Rule::in(array_keys($layout->widgetsFor($code)))],
        ];

        if ($dashboard === null) {
            $rules['dashboard_definition_id'] = ['required', 'exists:dashboard_definitions,id'];
        }

        return $request->validate($rules);
    }
}
