<?php

namespace App\Connectors\Tango;

interface TangoDatabase
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function probe(array $config): void;

    /**
     * @param  array<string, mixed>  $config
     * @return list<array<string, mixed>>
     */
    public function select(array $config, string $sql, string $from, string $to): array;
}
