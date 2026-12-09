<?php

namespace App\Services;

use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\FactPayment;
use App\Models\FactTaxObligation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardChartSeries
{
    public function __construct(private DashboardFilter $filters) {}

    /**
     * @param  array<string, string>  $filters
     * @return list<array{label: string, value: float}>
     */
    public function points(int $clientId, string $measure, string $category, Carbon $from, Carbon $to, array $filters = []): array
    {
        $start = $from->toDateString();
        $end = $to->toDateString();
        $rows = $this->rows($clientId, $measure, $start, $end, $filters);
        $totals = [];

        foreach ($rows as $row) {
            $label = $this->label($row, $measure, $category);
            $totals[$label] = ($totals[$label] ?? 0) + $this->amount($row, $measure);
        }

        if ($category === 'month') {
            ksort($totals);
        } else {
            uksort($totals, 'strcasecmp');
        }

        $points = [];

        foreach ($totals as $label => $value) {
            $points[] = [
                'label' => (string) $label,
                'value' => round((float) $value, 2),
            ];
        }

        return $points;
    }

    /**
     * @param  array<string, string>  $filters
     * @return Collection<int, FactInvoice|FactCollection|FactPayment|FactBankMovement|FactTaxObligation>
     */
    private function rows(int $clientId, string $measure, string $start, string $end, array $filters): Collection
    {
        $query = match ($measure) {
            'sales_total' => FactInvoice::forClient($clientId)
                ->whereDate('issued_on', '>=', $start)
                ->whereDate('issued_on', '<=', $end),
            'collections_total' => FactCollection::forClient($clientId)
                ->whereDate('collected_on', '>=', $start)
                ->whereDate('collected_on', '<=', $end),
            'payments_total' => FactPayment::forClient($clientId)
                ->whereDate('paid_on', '>=', $start)
                ->whereDate('paid_on', '<=', $end),
            'bank_net' => FactBankMovement::forClient($clientId)
                ->whereDate('moved_on', '>=', $start)
                ->whereDate('moved_on', '<=', $end),
            'tax_amount' => FactTaxObligation::forClient($clientId)
                ->where(function ($query) use ($start, $end) {
                    $query->whereNull('due_on')
                        ->orWhere(function ($query) use ($start, $end) {
                            $query->whereDate('due_on', '>=', $start)
                                ->whereDate('due_on', '<=', $end);
                        });
                }),
            default => null,
        };

        if ($query === null) {
            return collect();
        }

        return $this->filters->restrict($query, $filters, $this->columns($measure))->get();
    }

    /**
     * @return array<string, string>
     */
    private function columns(string $measure): array
    {
        return match ($measure) {
            'sales_total' => ['counterparty' => 'counterparty_name', 'status' => 'status'],
            'collections_total', 'payments_total' => ['counterparty' => 'counterparty_name'],
            'bank_net' => ['account' => 'account_name'],
            'tax_amount' => ['status' => 'status'],
            default => [],
        };
    }

    private function label(object $row, string $measure, string $category): string
    {
        if ($category === 'month') {
            $column = match ($measure) {
                'collections_total' => 'collected_on',
                'payments_total' => 'paid_on',
                'bank_net' => 'moved_on',
                default => 'issued_on',
            };

            return Carbon::parse($row->{$column})->format('Y-m');
        }

        $raw = match ($category) {
            'counterparty' => $row->counterparty_name ?? null,
            'account' => $row->account_name ?? null,
            'tax_code' => $row->tax_code ?? null,
            'status' => $row->status ?? null,
            default => null,
        };

        $text = trim((string) $raw);

        if ($text !== '') {
            return $text;
        }

        return match ($category) {
            'account' => 'Sin cuenta',
            'status' => 'Sin estado',
            'tax_code' => 'Sin impuesto',
            default => 'Sin contraparte',
        };
    }

    private function amount(object $row, string $measure): float
    {
        return match ($measure) {
            'sales_total' => (float) $row->total,
            'bank_net' => (float) $row->credit - (float) $row->debit,
            default => (float) $row->amount,
        };
    }
}
