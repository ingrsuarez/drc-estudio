<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashFlowEntry extends Model
{
    protected $fillable = [
        'client_id',
        'week_start',
        'expected_in',
        'expected_out',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'expected_in' => 'decimal:2',
            'expected_out' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
