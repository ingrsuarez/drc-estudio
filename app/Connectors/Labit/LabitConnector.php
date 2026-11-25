<?php

namespace App\Connectors\Labit;

use App\Connectors\Contracts\ErpConnector;
use App\Models\ClientConnection;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LabitConnector implements ErpConnector
{
    public function key(): string
    {
        return 'labit';
    }

    public function capabilities(): array
    {
        return ['invoices', 'collections', 'payments', 'bank_movements'];
    }

    public function testConnection(ClientConnection $connection): bool
    {
        $config = $connection->config ?? [];
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $apiKey = (string) ($config['api_key'] ?? '');

        if ($baseUrl === '' || $apiKey === '') {
            throw new RuntimeException('Labit requiere base_url y api_key.');
        }

        $response = Http::withHeaders(['X-API-Key' => $apiKey])
            ->timeout(20)
            ->get($baseUrl.'/api/v1/health');

        if ($response->successful()) {
            return true;
        }

        // Endpoint health puede no existir aún; 401/403 indica que llegó al API.
        if (in_array($response->status(), [401, 403, 404], true)) {
            return $response->status() === 404;
        }

        throw new RuntimeException('Labit respondió HTTP '.$response->status());
    }

    public function pull(ClientConnection $connection, string $domain, CarbonInterface $from, CarbonInterface $to): iterable
    {
        // Fase 2: mapear endpoints financieros de Labit al warehouse.
        return [];
    }
}
