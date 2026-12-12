<?php

namespace App\Connectors\Tango;

class TangoQuery
{
    /** @var list<string> */
    public const DOMAINS = ['invoices', 'collections', 'payments', 'bank_movements'];

    /** @var list<string> */
    private const FORBIDDEN = [
        'insert', 'update', 'delete', 'drop', 'alter', 'exec', 'execute', 'merge', 'truncate', 'into',
    ];

    public static function allows(string $sql): bool
    {
        $sql = trim($sql);

        if ($sql === '' || str_contains($sql, ';')) {
            return false;
        }

        if (preg_match('/^select\b/i', $sql) !== 1) {
            return false;
        }

        foreach (self::FORBIDDEN as $word) {
            if (preg_match('/\b'.$word.'\b/i', $sql) === 1) {
                return false;
            }
        }

        return preg_match('/:from\b/', $sql) === 1
            && preg_match('/:to\b/', $sql) === 1;
    }
}
