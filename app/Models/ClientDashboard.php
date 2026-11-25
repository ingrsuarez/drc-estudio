<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ClientDashboard extends Model
{
    protected $fillable = [
        'client_id',
        'dashboard_definition_id',
        'title',
        'layout',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'layout' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(DashboardDefinition::class, 'dashboard_definition_id');
    }

    public function entitlement(): HasOne
    {
        return $this->hasOne(ClientDashboardEntitlement::class);
    }

    public function resolvedLayout(): array
    {
        return $this->layout ?: ($this->definition?->layout ?? []);
    }
}
