<?php

namespace App\Services;

use App\Models\ClientDashboard;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\FactPayment;
use App\Models\FactTaxObligation;

class DashboardFilterOptions
{
    /**
     * @return list<string>
     */
    public function choices(int $clientId, string $dimension, ?ClientDashboard $dashboard = null): array
    {
        $values = match ($dimension) {
            'counterparty' => array_merge(
                FactInvoice::forClient($clientId)->pluck('counterparty_name')->all(),
                FactCollection::forClient($clientId)->pluck('counterparty_name')->all(),
                FactPayment::forClient($clientId)->pluck('counterparty_name')->all(),
            ),
            'status' => array_merge(
                FactInvoice::forClient($clientId)->pluck('status')->all(),
                FactTaxObligation::forClient($clientId)->pluck('status')->all(),
            ),
            'account' => FactBankMovement::forClient($clientId)->pluck('account_name')->all(),
            default => [],
        };

        $empty = DashboardLayout::FILTER_EMPTY[$dimension] ?? null;
        $labels = [];

        foreach ($values as $value) {
            $text = trim((string) $value);
            $labels[] = $text === '' ? $empty : $text;
        }

        $current = trim((string) ($dashboard->layout['filters'][$dimension] ?? ''));

        if ($current !== '') {
            $labels[] = $current;
        }

        $labels = array_values(array_unique(array_filter($labels, fn ($label) => is_string($label) && $label !== '')));
        usort($labels, 'strcasecmp');

        return $labels;
    }
}
