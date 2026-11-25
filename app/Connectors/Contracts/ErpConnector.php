<?php

namespace App\Connectors\Contracts;

use App\Models\ClientConnection;
use Carbon\CarbonInterface;

interface ErpConnector
{
    public function key(): string;

    /** @return list<string> */
    public function capabilities(): array;

    public function testConnection(ClientConnection $connection): bool;

    /**
     * @return iterable<int, array<string, mixed>>
     */
    public function pull(ClientConnection $connection, string $domain, CarbonInterface $from, CarbonInterface $to): iterable;
}
