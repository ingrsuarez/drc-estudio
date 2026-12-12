<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TaxDueDate extends Model
{
    public const AUTHORITIES = [
        'arca' => 'ARCA',
        'dpr' => 'Rentas',
        'convenio' => 'Convenio Multilateral',
    ];

    protected $fillable = [
        'authority',
        'cuit_ending',
        'due_on',
        'title',
    ];

    protected function casts(): array
    {
        return [
            'cuit_ending' => 'integer',
            'due_on' => 'date',
        ];
    }

    public function authorityLabel(): string
    {
        return self::AUTHORITIES[$this->authority] ?? $this->authority;
    }

    /**
     * @return Collection<int, self>
     */
    public static function upcomingForEnding(int $ending): Collection
    {
        $today = Carbon::now('America/Argentina/Buenos_Aires')->toDateString();

        return self::query()
            ->where('cuit_ending', $ending)
            ->whereDate('due_on', '>=', $today)
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();
    }
}
