<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;

class FactTaxObligation extends Model
{
    use BelongsToClient;

    protected $fillable = [
        'client_id', 'source', 'external_id', 'tax_code', 'period', 'due_on',
        'amount', 'status', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'amount' => 'decimal:2',
            'payload' => 'array',
        ];
    }
}
