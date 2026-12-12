<?php

namespace App\Connectors;

use App\Connectors\Bejerman\BejermanConnector;
use App\Connectors\Contracts\ErpConnector;
use App\Connectors\Labit\LabitConnector;
use App\Connectors\Tango\TangoConnector;
use InvalidArgumentException;

class ConnectorManager
{
    /** @var array<string, class-string<ErpConnector>> */
    protected array $map = [
        'labit' => LabitConnector::class,
        'tango' => TangoConnector::class,
        'bejerman' => BejermanConnector::class,
        // 'arca' => ArcaConnector::class,
    ];

    public function make(string $key): ErpConnector
    {
        $class = $this->map[$key] ?? null;

        if (! $class) {
            throw new InvalidArgumentException("Conector no registrado: {$key}");
        }

        return app($class);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->map);
    }
}
