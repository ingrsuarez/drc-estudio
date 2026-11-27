<?php

namespace App\Http\Controllers\Admin;

use App\Connectors\ConnectorManager;
use App\Http\Controllers\Controller;
use App\Jobs\SyncClientConnectionJob;
use App\Models\Client;
use App\Models\ClientConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ConnectionController extends Controller
{
    public function index(Client $client): View
    {
        $connections = $client->connections()->orderBy('name')->get();

        return view('admin.connections.index', compact('client', 'connections'));
    }

    public function create(Client $client, ConnectorManager $connectors): View
    {
        return view('admin.connections.create', [
            'client' => $client,
            'connectors' => $connectors->keys(),
        ]);
    }

    public function store(Request $request, Client $client, ConnectorManager $connectors): RedirectResponse
    {
        $data = $this->validateConnection($request, $client, $connectors);

        $client->connections()->create([
            'connector' => $data['connector'],
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
            'config' => $this->configFrom($data, []),
            'status' => 'idle',
        ]);

        return redirect()
            ->route('admin.connections.index', $client)
            ->with('status', 'Conexión creada.');
    }

    public function edit(Client $client, ClientConnection $connection, ConnectorManager $connectors): View
    {
        $this->connectionFor($client, $connection);

        return view('admin.connections.edit', [
            'client' => $client,
            'connection' => $connection,
            'connectors' => $connectors->keys(),
        ]);
    }

    public function update(Request $request, Client $client, ClientConnection $connection, ConnectorManager $connectors): RedirectResponse
    {
        $this->connectionFor($client, $connection);

        $data = $this->validateConnection($request, $client, $connectors, $connection);

        $connection->update([
            'connector' => $data['connector'],
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
            'config' => $this->configFrom($data, $connection->config ?? []),
        ]);

        return redirect()
            ->route('admin.connections.index', $client)
            ->with('status', 'Conexión actualizada.');
    }

    public function test(Client $client, ClientConnection $connection, ConnectorManager $connectors): RedirectResponse
    {
        $this->connectionFor($client, $connection);

        try {
            $ok = $connectors->make($connection->connector)->testConnection($connection);

            if (! $ok) {
                throw new \RuntimeException('La conexión no respondió.');
            }

            $connection->update([
                'status' => 'ok',
                'last_error' => null,
            ]);

            return redirect()
                ->route('admin.connections.index', $client)
                ->with('status', 'La conexión responde.');
        } catch (Throwable $e) {
            $connection->update([
                'status' => 'error',
                'last_error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('admin.connections.index', $client)
                ->with('error', $e->getMessage());
        }
    }

    public function sync(Client $client, ClientConnection $connection): RedirectResponse
    {
        $this->connectionFor($client, $connection);

        if (! $connection->is_active) {
            return redirect()
                ->route('admin.connections.index', $client)
                ->with('error', 'La conexión está inactiva.');
        }

        SyncClientConnectionJob::dispatch($connection->id);

        return redirect()
            ->route('admin.connections.index', $client)
            ->with('status', 'Sincronización encolada.');
    }

    private function connectionFor(Client $client, ClientConnection $connection): void
    {
        if ($connection->client_id !== $client->id) {
            abort(404);
        }
    }

    /**
     * @return array{name: string, connector: string, base_url: string|null, api_key: string|null}
     */
    private function validateConnection(Request $request, Client $client, ConnectorManager $connectors, ?ClientConnection $connection = null): array
    {
        $creating = $connection === null;

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('client_connections', 'name')
                    ->where(fn ($query) => $query
                        ->where('client_id', $client->id)
                        ->where('connector', $request->input('connector')))
                    ->ignore($connection?->id),
            ],
            'connector' => ['required', 'string', Rule::in($connectors->keys())],
            'base_url' => ['required_if:connector,labit', 'nullable', 'url', 'max:255'],
            'api_key' => [$creating ? 'required_if:connector,labit' : 'nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * @param  array{name: string, connector: string, base_url?: string|null, api_key?: string|null}  $data
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function configFrom(array $data, array $existing): array
    {
        if ($data['connector'] !== 'labit') {
            return $existing;
        }

        $config = $existing;
        $config['base_url'] = rtrim((string) ($data['base_url'] ?? ''), '/');

        if (filled($data['api_key'] ?? null)) {
            $config['api_key'] = $data['api_key'];
        }

        return $config;
    }
}
