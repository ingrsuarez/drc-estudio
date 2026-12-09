<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class DashboardFilter
{
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, string>  $filters
     * @param  array<string, string>  $columns
     * @return Builder<TModel>
     */
    public function restrict(Builder $query, array $filters, array $columns): Builder
    {
        foreach ($columns as $dimension => $column) {
            if (! in_array($column, ['counterparty_name', 'status', 'account_name'], true)) {
                continue;
            }

            $value = trim((string) ($filters[$dimension] ?? ''));

            if ($value === '') {
                continue;
            }

            if ($value === (DashboardLayout::FILTER_EMPTY[$dimension] ?? null)) {
                $query->where(function (Builder $query) use ($column) {
                    $query->whereNull($column)
                        ->orWhereRaw('trim('.$column.') = ?', ['']);
                });

                continue;
            }

            $query->where($column, $value);
        }

        return $query;
    }
}
