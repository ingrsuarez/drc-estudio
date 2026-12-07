<?php

namespace App\Connectors\Labit;

use App\Connectors\Contracts\ErpConnector;
use App\Models\ClientConnection;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LabitConnector implements ErpConnector
{
    private const PAGE_LIMIT = 20;

    /** @var array<string, string> */
    private const PATHS = [
        'invoices' => '/api/v1/finance/invoices',
        'collections' => '/api/v1/finance/collections',
        'payments' => '/api/v1/finance/payments',
        'bank_movements' => '/api/v1/finance/bank-movements',
    ];

    /** @var array<string, string> */
    private const DATE_FIELDS = [
        'invoices' => 'issued_on',
        'collections' => 'collected_on',
        'payments' => 'paid_on',
        'bank_movements' => 'moved_on',
    ];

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
        $path = self::PATHS[$domain] ?? null;

        if ($path === null) {
            throw new RuntimeException('Labit no sincroniza el dominio '.$domain.'.');
        }

        $config = $connection->config ?? [];
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $apiKey = (string) ($config['api_key'] ?? '');

        if ($baseUrl === '' || $apiKey === '') {
            throw new RuntimeException('Labit requiere base_url y api_key.');
        }

        $url = $baseUrl.$path.'?'.http_build_query([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);

        for ($page = 1; $page <= self::PAGE_LIMIT; $page++) {
            $response = Http::withHeaders(['X-API-Key' => $apiKey])
                ->timeout(20)
                ->acceptJson()
                ->get($url);

            $body = $this->pageBody($response, $path);

            foreach ($body['data'] as $row) {
                yield $this->mapRow($domain, $path, $row);
            }

            $next = $body['meta']['next'] ?? null;

            if ($next === null || $next === '') {
                return;
            }

            if (! is_string($next) || ! $this->isAbsoluteUrl($next)) {
                throw new RuntimeException('Labit '.$path.' devolvió un next que no es URL absoluta.');
            }

            if ($page === self::PAGE_LIMIT) {
                throw new RuntimeException('Labit '.$path.' superó 20 páginas.');
            }

            $url = $next;
        }
    }

    /**
     * @return array{data: list<mixed>, meta: array<string, mixed>}
     */
    private function pageBody(Response $response, string $path): array
    {
        if (! $response->successful()) {
            throw new RuntimeException('Labit '.$path.' respondió HTTP '.$response->status().'.');
        }

        $json = $response->json();

        if (! is_array($json) || ! isset($json['data']) || ! is_array($json['data'])) {
            throw new RuntimeException('Labit '.$path.' respondió JSON inválido.');
        }

        $meta = $json['meta'] ?? [];

        if (! is_array($meta)) {
            throw new RuntimeException('Labit '.$path.' respondió JSON inválido.');
        }

        return [
            'data' => array_values($json['data']),
            'meta' => $meta,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRow(string $domain, string $path, mixed $row): array
    {
        if (! is_array($row)) {
            throw new RuntimeException('Labit '.$path.' respondió JSON inválido.');
        }

        $id = trim((string) ($row['id'] ?? ''));

        if ($id === '') {
            throw new RuntimeException('Labit '.$path.' devolvió una fila sin id.');
        }

        $dateField = self::DATE_FIELDS[$domain];
        $date = trim((string) ($row[$dateField] ?? ''));

        if (! $this->isDate($date)) {
            throw new RuntimeException('Labit '.$path.' devolvió una fila sin '.$dateField.'.');
        }

        $payload = $row;
        unset($payload['api_key'], $payload['apiKey']);

        $mapped = [
            'external_id' => $id,
            'payload' => $payload,
        ];

        return match ($domain) {
            'invoices' => $mapped + [
                'document_type' => $this->nullableString($row['document_type'] ?? null),
                'number' => $this->nullableString($row['number'] ?? null),
                'issued_on' => $date,
                'total' => $this->money($row['total'] ?? 0, $path, 'total'),
                'tax_amount' => $this->money($row['tax_amount'] ?? 0, $path, 'tax_amount'),
                'currency' => $this->currency($row['currency'] ?? null),
                'counterparty_name' => $this->nullableString($row['counterparty_name'] ?? null),
                'counterparty_tax_id' => $this->nullableString($row['counterparty_tax_id'] ?? null),
                'status' => $this->nullableString($row['status'] ?? null),
            ],
            'collections' => $mapped + [
                'collected_on' => $date,
                'amount' => $this->money($row['amount'] ?? 0, $path, 'amount'),
                'method' => $this->nullableString($row['method'] ?? null),
                'counterparty_name' => $this->nullableString($row['counterparty_name'] ?? null),
            ],
            'payments' => $mapped + [
                'paid_on' => $date,
                'amount' => $this->money($row['amount'] ?? 0, $path, 'amount'),
                'method' => $this->nullableString($row['method'] ?? null),
                'counterparty_name' => $this->nullableString($row['counterparty_name'] ?? null),
            ],
            'bank_movements' => $mapped + [
                'moved_on' => $date,
                'account_name' => $this->nullableString($row['account_name'] ?? null),
                'description' => $this->nullableString($row['description'] ?? null),
                'debit' => $this->money($row['debit'] ?? 0, $path, 'debit'),
                'credit' => $this->money($row['credit'] ?? 0, $path, 'credit'),
            ],
            default => throw new RuntimeException('Labit no sincroniza el dominio '.$domain.'.'),
        };
    }

    private function money(mixed $value, string $path, string $field): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        if (is_string($value)) {
            $value = trim($value);
        }

        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            throw new RuntimeException('Labit '.$path.' devolvió un '.$field.' inválido.');
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function currency(mixed $value): string
    {
        $currency = strtoupper(trim((string) ($value ?? '')));

        return $currency === '' ? 'ARS' : $currency;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function isDate(string $value): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year);
    }

    private function isAbsoluteUrl(string $value): bool
    {
        return (bool) preg_match('#^https?://#i', $value);
    }
}
