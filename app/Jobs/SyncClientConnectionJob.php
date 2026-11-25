<?php

namespace App\Jobs;

use App\Connectors\ConnectorManager;
use App\Models\ClientConnection;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncClientConnectionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $connectionId) {}

    public function handle(ConnectorManager $connectors): void
    {
        $connection = ClientConnection::query()->findOrFail($this->connectionId);
        $connection->update(['status' => 'syncing', 'last_error' => null]);

        try {
            $connector = $connectors->make($connection->connector);
            $connector->testConnection($connection);

            // Fase 2+: pull por dominio y upsert al warehouse.
            foreach ($connector->capabilities() as $domain) {
                iterator_to_array($connector->pull(
                    $connection,
                    $domain,
                    now()->subDays(30),
                    now()
                ));
            }

            $connection->update([
                'status' => 'ok',
                'last_synced_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('Sync connection failed', [
                'connection_id' => $connection->id,
                'error' => $e->getMessage(),
            ]);

            $connection->update([
                'status' => 'error',
                'last_error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
