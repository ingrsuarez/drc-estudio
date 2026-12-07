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
    public function forDashboard(ClientDashboard $dashboard, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->startOfMonth();
        $to ??= now()->endOfDay();
        $clientId = $dashboard->client_id;
        $code = $dashboard->definition->code;

        return match ($code) {
            'financiero' => $this->financiero($clientId, $from, $to),
            'impuestos' => $this->impuestos($clientId),
            default => ['widgets' => []],
        };
    }

    protected function financiero(int $clientId, Carbon $from, Carbon $to): array
    {
        $start = $from->toDateString();
        $end = $to->toDateString();

        $sales = (float) FactInvoice::forClient($clientId)
            ->whereDate('issued_on', '>=', $start)
            ->whereDate('issued_on', '<=', $end)
            ->sum('total');

        $collections = (float) FactCollection::forClient($clientId)
            ->whereDate('collected_on', '>=', $start)
            ->whereDate('collected_on', '<=', $end)
            ->sum('amount');

        $payments = (float) FactPayment::forClient($clientId)
            ->whereDate('paid_on', '>=', $start)
            ->whereDate('paid_on', '<=', $end)
            ->sum('amount');

        $debit = (float) FactBankMovement::forClient($clientId)
            ->whereDate('moved_on', '>=', $start)
            ->whereDate('moved_on', '<=', $end)
            ->sum('debit');

        $credit = (float) FactBankMovement::forClient($clientId)
            ->whereDate('moved_on', '>=', $start)
            ->whereDate('moved_on', '<=', $end)
            ->sum('credit');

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

    protected function impuestos(int $clientId): array
    {
        $pending = FactTaxObligation::forClient($clientId)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['pagado', 'paid', 'cancelado']);
            })
            ->orderBy('due_on')
            ->limit(20)
            ->get();

        return [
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
