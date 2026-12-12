<?php

namespace App\Connectors\Tango;

use App\Connectors\Contracts\ErpConnector;
use App\Models\ClientConnection;
use Carbon\CarbonInterface;
use RuntimeException;

class TangoConnector implements ErpConnector
{
    public function __construct(
        private TangoDatabase $database,
        private TangoRowMapper $rows,
    ) {}

    public function key(): string
    {
        return 'tango';
    }

    protected function label(): string
    {
        return 'Tango';
    }

    public function capabilities(): array
    {
        return TangoQuery::DOMAINS;
    }

    public function testConnection(ClientConnection $connection): bool
    {
        $this->database->probe($connection->config ?? []);

        return true;
    }

    public function pull(ClientConnection $connection, string $domain, CarbonInterface $from, CarbonInterface $to): iterable
    {
        if (! in_array($domain, TangoQuery::DOMAINS, true)) {
            throw new RuntimeException($this->label().' no sincroniza el dominio '.$domain.'.');
        }

        $sql = trim((string) (($connection->config['queries'][$domain] ?? '')));

        if ($sql === '' || ! TangoQuery::allows($sql)) {
            throw new RuntimeException($this->label().' no tiene la consulta de '.$domain.'.');
        }

        try {
            $rows = $this->database->select(
                $connection->config ?? [],
                $sql,
                $from->toDateString(),
                $to->toDateString(),
            );
        } catch (RuntimeException $e) {
            if (str_contains($e->getMessage(), 'no pudo leer')) {
                throw new RuntimeException($this->label().' no pudo leer '.$domain.'.');
            }

            throw $e;
        }

        foreach ($rows as $row) {
            yield $this->rows->map($domain, $row, $this->label());
        }
    }
}
