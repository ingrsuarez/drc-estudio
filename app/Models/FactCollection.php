<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;

class FactCollection extends Model
{
    use BelongsToClient;

    protected $fillable = [
        'client_id', 'source', 'external_id', 'collected_on', 'amount', 'currency',
        'method', 'counterparty_name', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'collected_on' => 'date',
            'amount' => 'decimal:2',
            'payload' => 'array',
        ];
    }
}
