<?php

namespace App\Console\Commands;

use App\Jobs\SyncClientConnectionJob;
use App\Models\ClientConnection;
use Illuminate\Console\Command;

class SyncScheduledConnections extends Command
{
    protected $signature = 'connections:sync-scheduled';

    protected $description = 'Encola la sincronización diaria de las conexiones Labit activas';

    public function handle(): int
    {
        $ids = ClientConnection::query()
            ->where('connector', 'labit')
            ->where('is_active', true)
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            SyncClientConnectionJob::dispatch($id);
        }

        $this->info('Conexiones Labit encoladas: '.$ids->count());

        return self::SUCCESS;
    }
}
