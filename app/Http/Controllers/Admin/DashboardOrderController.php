<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientDashboard;
use App\Services\DashboardLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardOrderController extends Controller
{
    public function __invoke(Request $request, Client $client, ClientDashboard $dashboard, DashboardLayout $layout): RedirectResponse
    {
        $tokens = $layout->tokens($dashboard);
        $data = $request->validate([
            'token' => ['required', 'string', Rule::in($tokens)],
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        $stored = $dashboard->layout ?? [];
        $stored['order'] = $layout->move($tokens, $data['token'], $data['direction']);
        $dashboard->update(['layout' => $stored]);

        return back()->with('status', 'Orden actualizado.');
    }
}
