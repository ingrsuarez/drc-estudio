<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;

class FactBankMovement extends Model
{
    use BelongsToClient;

    protected $fillable = [
        'client_id', 'source', 'external_id', 'moved_on', 'account_name', 'description',
        'debit', 'credit', 'currency', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'moved_on' => 'date',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'payload' => 'array',
        ];
    }
}
