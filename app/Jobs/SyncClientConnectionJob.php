<?php

namespace App\Jobs;

use App\Connectors\ConnectorManager;
use App\Models\ClientConnection;
use App\Services\WarehouseWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SyncClientConnectionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $connectionId) {}

    public function handle(ConnectorManager $connectors, WarehouseWriter $warehouse): void
    {
        $connection = ClientConnection::query()->findOrFail($this->connectionId);

        if (! $connection->is_active) {
            return;
        }

        $connection->update(['status' => 'syncing', 'last_error' => null]);

        try {
            $connector = $connectors->make($connection->connector);

            if ($connector->testConnection($connection) !== true) {
                throw new RuntimeException('La prueba de conexión no pasó.');
            }

            $from = now()->subDays(30);
            $to = now();
            $batches = [];

            foreach ($connector->capabilities() as $domain) {
                $batches[$domain] = iterator_to_array($connector->pull($connection, $domain, $from, $to));
            }

            DB::transaction(function () use ($warehouse, $connection, $batches) {
                foreach ($batches as $domain => $rows) {
                    $warehouse->upsert($connection, $domain, $rows);
                }
            });

            $connection->update([
                'status' => 'ok',
                'last_synced_at' => now(),
                'last_error' => null,
            ]);
        } catch (Throwable $e) {
            $message = $this->safeMessage($e, $connection);

            Log::error('Sync connection failed', [
                'connection_id' => $connection->id,
                'error' => $message,
            ]);

            $connection->update([
                'status' => 'error',
                'last_error' => $message,
            ]);

            throw $e;
        }
    }

    private function safeMessage(Throwable $e, ClientConnection $connection): string
    {
        $message = $e->getMessage();
        $secrets = [
            (string) ($connection->config['api_key'] ?? ''),
            (string) ($connection->config['password'] ?? ''),
        ];

        foreach ($connection->config['queries'] ?? [] as $sql) {
            if (is_string($sql)) {
                $secrets[] = $sql;
            }
        }

        foreach ($secrets as $secret) {
            if ($secret !== '') {
                $message = str_replace($secret, '[redacted]', $message);
            }
        }

        return $message;
    }
}
