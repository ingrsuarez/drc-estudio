<?php

namespace App\Connectors\Tango;

use RuntimeException;

class TangoRowMapper
{
    /** @var array<string, string> */
    private const DATES = [
        'invoices' => 'issued_on',
        'collections' => 'collected_on',
        'payments' => 'paid_on',
        'bank_movements' => 'moved_on',
    ];

    /** @var array<string, list<string>> */
    private const REQUIRED = [
        'invoices' => ['external_id', 'issued_on', 'total'],
        'collections' => ['external_id', 'collected_on', 'amount'],
        'payments' => ['external_id', 'paid_on', 'amount'],
        'bank_movements' => ['external_id', 'moved_on'],
    ];

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function map(string $domain, array $row, string $label = 'Tango'): array
    {
        $row = array_change_key_case($row, CASE_LOWER);
        unset($row['password'], $row['api_key']);

        foreach (self::REQUIRED[$domain] ?? [] as $column) {
            if (! isset($row[$column]) || trim((string) $row[$column]) === '') {
                throw new RuntimeException($label.' '.$domain.' devolvió una fila sin '.$column.'.');
            }
        }

        $dateColumn = self::DATES[$domain];
        $date = trim((string) $row[$dateColumn]);

        if (! $this->isDate($date)) {
            throw new RuntimeException($label.' '.$domain.' devolvió una fila sin '.$dateColumn.'.');
        }

        $mapped = [
            'external_id' => trim((string) $row['external_id']),
            'payload' => $row,
        ];

        return match ($domain) {
            'invoices' => $mapped + [
                'issued_on' => $date,
                'total' => $this->money($row['total'] ?? null, $domain, 'total', $label),
                'tax_amount' => $this->money($row['tax_amount'] ?? 0, $domain, 'tax_amount', $label),
                'currency' => $this->currency($row['currency'] ?? null),
                'document_type' => $this->text($row['document_type'] ?? null),
                'number' => $this->text($row['number'] ?? null),
                'counterparty_name' => $this->text($row['counterparty_name'] ?? null),
                'counterparty_tax_id' => $this->text($row['counterparty_tax_id'] ?? null),
                'status' => $this->text($row['status'] ?? null),
            ],
            'collections' => $mapped + [
                'collected_on' => $date,
                'amount' => $this->money($row['amount'] ?? null, $domain, 'amount', $label),
                'method' => $this->text($row['method'] ?? null),
                'counterparty_name' => $this->text($row['counterparty_name'] ?? null),
            ],
            'payments' => $mapped + [
                'paid_on' => $date,
                'amount' => $this->money($row['amount'] ?? null, $domain, 'amount', $label),
                'method' => $this->text($row['method'] ?? null),
                'counterparty_name' => $this->text($row['counterparty_name'] ?? null),
            ],
            'bank_movements' => $mapped + [
                'moved_on' => $date,
                'account_name' => $this->text($row['account_name'] ?? null),
                'description' => $this->text($row['description'] ?? null),
                'debit' => $this->money($row['debit'] ?? 0, $domain, 'debit', $label),
                'credit' => $this->money($row['credit'] ?? 0, $domain, 'credit', $label),
            ],
            default => throw new RuntimeException($label.' no sincroniza el dominio '.$domain.'.'),
        };
    }

    private function money(mixed $value, string $domain, string $field, string $label): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        if (is_string($value)) {
            $value = trim($value);
        }

        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            throw new RuntimeException($label.' '.$domain.' devolvió un '.$field.' inválido.');
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function currency(mixed $value): string
    {
        $currency = strtoupper(trim((string) ($value ?? '')));

        return $currency === '' ? 'ARS' : $currency;
    }

    private function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function isDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year);
    }
}
