<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\User;
use Illuminate\Support\Collection;

class AgentAccess
{
    /** @var list<string> */
    public const PERMISSIONS = [
        'clients.manage',
        'users.manage',
        'connections.manage',
        'entitlements.manage',
        'dashboards.configure',
        'dashboard.financiero.view',
        'dashboard.impuestos.view',
        'dashboard.caja.view',
    ];

    /** @var array<string, string> */
    public const LABELS = [
        'clients.manage' => 'Clientes',
        'users.manage' => 'Usuarios',
        'connections.manage' => 'Conexiones',
        'entitlements.manage' => 'Entitlements',
        'dashboards.configure' => 'Configurar tableros',
        'dashboard.financiero.view' => 'Ver financiero',
        'dashboard.impuestos.view' => 'Ver impuestos',
        'dashboard.caja.view' => 'Ver caja',
    ];

    /**
     * @return Collection<int, Client>
     */
    public function clients(User $user): Collection
    {
        if ($user->isClientUser()) {
            return Client::query()
                ->whereKey($user->client_id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get();
        }

        if (! $this->canListClients($user)) {
            return collect();
        }

        return Client::query()->where('status', 'active')->orderBy('name')->get();
    }

    public function canListClients(User $user): bool
    {
        foreach (self::PERMISSIONS as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Collection<int, ClientDashboard>
     */
    public function dashboards(User $user, Client $client): Collection
    {
        $this->visibleClient($user, $client);

        return ClientDashboard::query()
            ->where('client_id', $client->id)
            ->where('is_active', true)
            ->whereHas('entitlement', fn ($query) => $query->where('is_active', true))
            ->with('definition')
            ->orderBy('title')
            ->get()
            ->filter(fn (ClientDashboard $dashboard) => $user->can($dashboard->definition->permission_name))
            ->values();
    }

    public function authorizeDashboard(User $user, ClientDashboard $dashboard): void
    {
        $dashboard->loadMissing(['definition', 'entitlement', 'client']);

        if ($dashboard->client === null || $dashboard->client->status !== 'active') {
            abort(404);
        }

        if ($user->isClientUser() && $user->client_id !== $dashboard->client_id) {
            abort(403);
        }

        if ($user->isStudioUser() && ! $this->canListClients($user)) {
            abort(403);
        }

        if (! $dashboard->is_active || ! $dashboard->entitlement?->isCurrentlyActive()) {
            abort(403);
        }

        if (! $user->can($dashboard->definition->permission_name)) {
            abort(403);
        }
    }

    public function visibleClient(User $user, Client $client): void
    {
        if ($client->status !== 'active' || ! $this->clients($user)->contains('id', $client->id)) {
            abort(404);
        }
    }
}
