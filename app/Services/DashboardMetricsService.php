<?php

namespace App\Services;

use App\Models\ClientDashboard;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\FactPayment;
use App\Models\FactTaxObligation;
use Carbon\Carbon;

class DashboardMetricsService
{
    public function __construct(
        private DashboardLayout $layout,
        private DashboardChartSeries $series,
        private DashboardFilter $filters,
    ) {}

    public function forDashboard(ClientDashboard $dashboard): array
    {
        $dashboard->loadMissing('definition');
        [$from, $to] = $this->layout->bounds($dashboard);
        $clientId = $dashboard->client_id;
        $code = $dashboard->definition->code;
        $filters = $this->layout->savedFilters($dashboard);

        $payload = match ($code) {
            'financiero' => $this->financiero($clientId, $from, $to, $filters),
            'impuestos' => $this->impuestos($clientId, $from, $to, $filters),
            default => ['widgets' => []],
        };

        $keys = $this->layout->selectedKeys($dashboard);
        $payload['widgets'] = array_values(array_filter(
            $payload['widgets'] ?? [],
            fn (array $widget) => in_array($widget['key'], $keys, true),
        ));
        $payload['charts'] = $this->charts($dashboard, $from, $to, $filters);
        $payload['filters'] = $filters;

        return $payload;
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array{id: string, title: string, type: string, labels: list<string>, values: list<float>}>
     */
    protected function charts(ClientDashboard $dashboard, Carbon $from, Carbon $to, array $filters): array
    {
        $stored = $dashboard->layout['charts'] ?? [];

        if (! is_array($stored)) {
            return [];
        }

        $charts = [];

        foreach ($stored as $chart) {
            if (! is_array($chart)) {
                continue;
            }

            $points = $this->series->points(
                $dashboard->client_id,
                (string) ($chart['measure'] ?? ''),
                (string) ($chart['category'] ?? ''),
                $from,
                $to,
                $filters,
            );

            $charts[] = [
                'id' => (string) ($chart['id'] ?? ''),
                'title' => (string) ($chart['title'] ?? ''),
                'type' => (string) ($chart['type'] ?? 'bar'),
                'labels' => array_column($points, 'label'),
                'values' => array_column($points, 'value'),
            ];
        }

        return $charts;
    }

    /**
     * @param  array<string, string>  $filters
     */
    protected function financiero(int $clientId, Carbon $from, Carbon $to, array $filters): array
    {
        $start = $from->toDateString();
        $end = $to->toDateString();

        $sales = (float) $this->filters->restrict(
            FactInvoice::forClient($clientId)
                ->whereDate('issued_on', '>=', $start)
                ->whereDate('issued_on', '<=', $end),
            $filters,
            ['counterparty' => 'counterparty_name', 'status' => 'status'],
        )->sum('total');

        $collections = (float) $this->filters->restrict(
            FactCollection::forClient($clientId)
                ->whereDate('collected_on', '>=', $start)
                ->whereDate('collected_on', '<=', $end),
            $filters,
            ['counterparty' => 'counterparty_name'],
        )->sum('amount');

        $payments = (float) $this->filters->restrict(
            FactPayment::forClient($clientId)
                ->whereDate('paid_on', '>=', $start)
                ->whereDate('paid_on', '<=', $end),
            $filters,
            ['counterparty' => 'counterparty_name'],
        )->sum('amount');

        $bank = ['account' => 'account_name'];

        $debit = (float) $this->filters->restrict(
            FactBankMovement::forClient($clientId)
                ->whereDate('moved_on', '>=', $start)
                ->whereDate('moved_on', '<=', $end),
            $filters,
            $bank,
        )->sum('debit');

        $credit = (float) $this->filters->restrict(
            FactBankMovement::forClient($clientId)
                ->whereDate('moved_on', '>=', $start)
                ->whereDate('moved_on', '<=', $end),
            $filters,
            $bank,
        )->sum('credit');

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'widgets' => [
                ['key' => 'sales_total', 'title' => 'Ventas del período', 'value' => $sales, 'format' => 'money'],
                ['key' => 'collections_total', 'title' => 'Cobranzas del período', 'value' => $collections, 'format' => 'money'],
                ['key' => 'payments_total', 'title' => 'Pagos del período', 'value' => $payments, 'format' => 'money'],
                ['key' => 'bank_net', 'title' => 'Neto bancario', 'value' => $credit - $debit, 'format' => 'money'],
            ],
        ];
    }

    /**
     * @param  array<string, string>  $filters
     */
    protected function impuestos(int $clientId, Carbon $from, Carbon $to, array $filters): array
    {
        $start = $from->toDateString();
        $end = $to->toDateString();

        $pending = FactTaxObligation::forClient($clientId)
            ->where(function ($q) use ($start, $end) {
                $q->whereNull('due_on')
                    ->orWhere(function ($q) use ($start, $end) {
                        $q->whereDate('due_on', '>=', $start)
                            ->whereDate('due_on', '<=', $end);
                    });
            });

        if (! isset($filters['status'])) {
            $pending->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['pagado', 'paid', 'cancelado']);
            });
        }

        $pending = $this->filters->restrict($pending, $filters, ['status' => 'status'])
            ->orderBy('due_on')
            ->limit(20)
            ->get();

        return [
            'period' => [
                'from' => $start,
                'to' => $end,
            ],
            'widgets' => [
                [
                    'key' => 'tax_due_total',
                    'title' => 'Obligaciones pendientes',
                    'value' => (float) $pending->sum('amount'),
                    'format' => 'money',
                ],
                [
                    'key' => 'tax_obligations',
                    'title' => 'Vencimientos',
                    'type' => 'table',
                    'rows' => $pending->map(fn ($row) => [
                        'tax_code' => $row->tax_code,
                        'period' => $row->period,
                        'due_on' => optional($row->due_on)?->format('d/m/Y'),
                        'amount' => (float) $row->amount,
                        'status' => $row->status,
                    ])->all(),
                ],
            ],
        ];
    }
}
