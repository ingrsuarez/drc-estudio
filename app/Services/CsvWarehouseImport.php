<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CsvWarehouseImport
{
    /**
     * @var array<string, array{required: list<string>, optional: list<string>, date: string, money: list<string>}>
     */
    private const DOMAINS = [
        'invoices' => [
            'required' => ['external_id', 'issued_on', 'total'],
            'optional' => ['tax_amount', 'currency', 'document_type', 'number', 'counterparty_name', 'counterparty_tax_id', 'status'],
            'date' => 'issued_on',
            'money' => ['total', 'tax_amount'],
        ],
        'collections' => [
            'required' => ['external_id', 'collected_on', 'amount'],
            'optional' => ['method', 'counterparty_name'],
            'date' => 'collected_on',
            'money' => ['amount'],
        ],
        'payments' => [
            'required' => ['external_id', 'paid_on', 'amount'],
            'optional' => ['method', 'counterparty_name'],
            'date' => 'paid_on',
            'money' => ['amount'],
        ],
        'bank_movements' => [
            'required' => ['external_id', 'moved_on'],
            'optional' => ['account_name', 'description', 'debit', 'credit'],
            'date' => 'moved_on',
            'money' => ['debit', 'credit'],
        ],
    ];

    public function __construct(private WarehouseWriter $writer) {}

    public function import(Client $client, string $domain, string $csv): int
    {
        $rows = $this->rows($domain, $csv);

        $connection = ClientConnection::query()->firstOrCreate(
            [
                'client_id' => $client->id,
                'connector' => 'csv',
                'name' => 'CSV',
            ],
            [
                'config' => [],
                'is_active' => true,
                'status' => 'idle',
            ],
        );

        DB::transaction(function () use ($connection, $domain, $rows): void {
            $this->writer->upsert($connection, $domain, $rows);
        });

        return count($rows);
    }

    /**
     * @return list<array<string, string>>
     */
    private function rows(string $domain, string $csv): array
    {
        $spec = self::DOMAINS[$domain] ?? null;

        if ($spec === null) {
            throw ValidationException::withMessages([
                'domain' => 'Dominio desconocido.',
            ]);
        }

        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'No se pudo leer el archivo.',
            ]);
        }

        fwrite($handle, $csv);
        rewind($handle);

        $header = fgetcsv($handle);

        if (! is_array($header) || $this->blank($header)) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => 'El archivo no tiene encabezado.',
            ]);
        }

        $columns = [];

        foreach ($header as $index => $name) {
            $columns[strtolower(trim((string) $name))] = $index;
        }

        foreach ($spec['required'] as $column) {
            if (! array_key_exists($column, $columns)) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file' => 'Falta la columna '.$column.'.',
                ]);
            }
        }

        $allowed = array_flip([...$spec['required'], ...$spec['optional']]);
        $rows = [];
        $line = 1;

        while (($data = fgetcsv($handle)) !== false) {
            $line++;

            if (! is_array($data) || $this->blank($data)) {
                continue;
            }

            $row = [];

            foreach ($allowed as $column => $unused) {
                if (! array_key_exists($column, $columns)) {
                    continue;
                }

                $value = trim((string) ($data[$columns[$column]] ?? ''));

                if ($value === '') {
                    continue;
                }

                $row[$column] = $value;
            }

            if (($row['external_id'] ?? '') === '') {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file' => 'La fila '.$line.' no tiene external_id.',
                ]);
            }

            $date = $row[$spec['date']] ?? '';

            if (! $this->date($date)) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file' => 'La fila '.$line.' no tiene '.$spec['date'].'.',
                ]);
            }

            foreach ($spec['money'] as $column) {
                if (! array_key_exists($column, $row)) {
                    if (in_array($column, $spec['required'], true)) {
                        fclose($handle);

                        throw ValidationException::withMessages([
                            'file' => 'La fila '.$line.' no tiene '.$column.'.',
                        ]);
                    }

                    continue;
                }

                if (! is_numeric($row[$column])) {
                    fclose($handle);

                    throw ValidationException::withMessages([
                        'file' => 'La fila '.$line.' no tiene '.$column.'.',
                    ]);
                }
            }

            $rows[] = $row;
        }

        fclose($handle);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'El archivo no tiene filas.',
            ]);
        }

        return $rows;
    }

    /**
     * @param  list<string|null>  $cells
     */
    private function blank(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function date(string $value): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        [$year, $month, $day] = array_map(intval(...), explode('-', $value));

        return checkdate($month, $day, $year);
    }
}
