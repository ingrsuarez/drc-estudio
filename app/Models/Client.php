<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'name',
        'cuit',
        'slug',
        'status',
        'notes',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function connections(): HasMany
    {
        return $this->hasMany(ClientConnection::class);
    }

    public function dashboards(): HasMany
    {
        return $this->hasMany(ClientDashboard::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(ClientDashboardEntitlement::class);
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(BankReconciliation::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function cuitEnding(): ?int
    {
        $digits = preg_replace('/\D/', '', (string) $this->cuit);

        if ($digits === null || $digits === '') {
            return null;
        }

        return (int) substr($digits, -1);
    }
}
