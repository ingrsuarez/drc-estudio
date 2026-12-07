<?php

namespace App\Services;

use App\Models\ClientConnection;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\FactPayment;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use RuntimeException;

class WarehouseWriter
{
    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function upsert(ClientConnection $connection, string $capability, array $rows): void
    {
        $model = $this->model($capability);
        $columns = $this->columns($capability);
        $dateColumn = $this->dateColumn($capability);

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw new RuntimeException('Fila de warehouse inválida.');
            }

            $externalId = trim((string) ($row['external_id'] ?? ''));

            if ($externalId === '') {
                throw new RuntimeException('Fila de warehouse sin external_id.');
            }

            if (! isset($row[$dateColumn]) || trim((string) $row[$dateColumn]) === '') {
                throw new RuntimeException('Fila de warehouse sin '.$dateColumn.'.');
            }

            unset($row['client_id'], $row['source'], $row['external_id']);

            $model::query()->updateOrCreate(
                [
                    'client_id' => $connection->client_id,
                    'source' => $connection->connector,
                    'external_id' => $externalId,
                ],
                array_intersect_key($row, array_flip($columns)),
            );
        }
    }

    /**
     * @return class-string<Model>
     */
    private function model(string $capability): string
    {
        return match ($capability) {
            'invoices' => FactInvoice::class,
            'collections' => FactCollection::class,
            'payments' => FactPayment::class,
            'bank_movements' => FactBankMovement::class,
            default => throw new InvalidArgumentException('Capability sin tabla: '.$capability),
        };
    }

    /**
     * @return list<string>
     */
    private function columns(string $capability): array
    {
        return match ($capability) {
            'invoices' => [
                'document_type', 'number', 'issued_on', 'total', 'tax_amount', 'currency',
                'counterparty_name', 'counterparty_tax_id', 'status', 'payload',
            ],
            'collections' => [
                'collected_on', 'amount', 'method', 'counterparty_name', 'payload',
            ],
            'payments' => [
                'paid_on', 'amount', 'method', 'counterparty_name', 'payload',
            ],
            'bank_movements' => [
                'moved_on', 'account_name', 'description', 'debit', 'credit', 'payload',
            ],
            default => throw new InvalidArgumentException('Capability sin tabla: '.$capability),
        };
    }

    private function dateColumn(string $capability): string
    {
        return match ($capability) {
            'invoices' => 'issued_on',
            'collections' => 'collected_on',
            'payments' => 'paid_on',
            'bank_movements' => 'moved_on',
            default => throw new InvalidArgumentException('Capability sin tabla: '.$capability),
        };
    }
}
