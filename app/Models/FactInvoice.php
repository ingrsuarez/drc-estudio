<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;

class FactInvoice extends Model
{
    use BelongsToClient;

    protected $fillable = [
        'client_id', 'source', 'external_id', 'document_type', 'number', 'issued_on',
        'total', 'tax_amount', 'currency', 'counterparty_name', 'counterparty_tax_id',
        'status', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'total' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'payload' => 'array',
        ];
    }
}
