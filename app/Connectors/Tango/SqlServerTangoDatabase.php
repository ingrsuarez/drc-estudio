<?php

namespace App\Connectors\Tango;

use PDO;
use PDOException;
use RuntimeException;

class SqlServerTangoDatabase implements TangoDatabase
{
    public function probe(array $config): void
    {
        try {
            $this->pdo($config)->query('SELECT 1');
        } catch (PDOException) {
            throw new RuntimeException('Tango no respondió.');
        }
    }

    public function select(array $config, string $sql, string $from, string $to): array
    {
        try {
            [$statement, $bindings] = $this->bindDates($sql, $from, $to);
            $query = $this->pdo($config)->prepare($statement);
            $query->execute($bindings);
            $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            throw new RuntimeException('Tango no pudo leer la consulta.');
        }

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function pdo(array $config): PDO
    {
        if (! in_array('sqlsrv', PDO::getAvailableDrivers(), true)) {
            throw new PDOException('Tango no respondió.');
        }

        $dsn = 'sqlsrv:Server='.$config['host'].','.$config['port'].';Database='.$config['database'].';LoginTimeout=5';

        return new PDO($dsn, (string) $config['username'], (string) $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private function bindDates(string $sql, string $from, string $to): array
    {
        $bindings = [];
        $statement = preg_replace_callback('/:(from|to)\b/', function (array $match) use (&$bindings, $from, $to): string {
            $bindings[] = $match[1] === 'from' ? $from : $to;

            return '?';
        }, $sql);

        return [$statement ?? $sql, $bindings];
    }
}
