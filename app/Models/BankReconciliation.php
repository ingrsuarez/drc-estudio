<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankReconciliation extends Model
{
    use BelongsToClient;

    public const TYPE_COLLECTION = 'collection';

    public const TYPE_PAYMENT = 'payment';

    protected $fillable = [
        'client_id',
        'fact_bank_movement_id',
        'match_type',
        'match_id',
    ];

    public function bankMovement(): BelongsTo
    {
        return $this->belongsTo(FactBankMovement::class, 'fact_bank_movement_id');
    }
}
