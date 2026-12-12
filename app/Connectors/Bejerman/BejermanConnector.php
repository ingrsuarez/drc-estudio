<?php

namespace App\Connectors\Bejerman;

use App\Connectors\Tango\TangoConnector;

class BejermanConnector extends TangoConnector
{
    public function key(): string
    {
        return 'bejerman';
    }

    protected function label(): string
    {
        return 'Bejerman';
    }
}
