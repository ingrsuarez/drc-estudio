<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientDashboard;
use App\Services\AgentAccess;
use App\Services\DashboardLayout;
use App\Services\DashboardMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'client_id' => $user->client_id,
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values(),
        ]);
    }

    public function clients(Request $request, AgentAccess $access): JsonResponse
    {
        return response()->json([
            'data' => $access->clients($request->user())->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'slug' => $client->slug,
            ])->values(),
        ]);
    }

    public function dashboards(Request $request, Client $client, AgentAccess $access): JsonResponse
    {
        return response()->json([
            'data' => $access->dashboards($request->user(), $client)->map(fn (ClientDashboard $dashboard) => [
                'id' => $dashboard->id,
                'title' => $dashboard->title,
                'type' => $dashboard->definition->code,
            ])->values(),
        ]);
    }

    public function dashboard(Request $request, ClientDashboard $dashboard, AgentAccess $access, DashboardMetricsService $metrics, DashboardLayout $layout): JsonResponse
    {
        $access->authorizeDashboard($request->user(), $dashboard);
        $payload = $metrics->forDashboard($dashboard);

        return response()->json([
            'id' => $dashboard->id,
            'title' => $dashboard->title,
            'client_id' => $dashboard->client_id,
            'type' => $dashboard->definition->code,
            'period' => $payload['period'] ?? null,
            'filters' => $payload['filters'] ?? [],
            'widgets' => $payload['widgets'] ?? [],
            'charts' => $payload['charts'] ?? [],
            'order' => $layout->tokens($dashboard),
        ]);
    }
}
