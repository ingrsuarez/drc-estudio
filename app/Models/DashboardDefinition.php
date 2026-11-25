<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DashboardDefinition extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'layout',
        'permission_name',
        'is_template',
    ];

    protected function casts(): array
    {
        return [
            'layout' => 'array',
            'is_template' => 'boolean',
        ];
    }

    public function clientDashboards(): HasMany
    {
        return $this->hasMany(ClientDashboard::class);
    }
}
