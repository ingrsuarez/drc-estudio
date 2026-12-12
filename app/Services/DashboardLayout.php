<?php

namespace App\Services;

use App\Models\ClientDashboard;
use Carbon\Carbon;

class DashboardLayout
{
    /** @var array<string, string> */
    public const PRESETS = [
        'current_month' => 'Mes en curso',
        'previous_month' => 'Mes anterior',
        'custom' => 'Rango',
    ];

    /** @var array<string, string> */
    public const CHART_TYPES = [
        'bar' => 'Barras',
        'line' => 'Líneas',
        'pie' => 'Torta',
    ];

    /**
     * @var array<string, array<string, array{label: string, categories: array<string, string>}>>
     */
    public const CHARTS = [
        'financiero' => [
            'sales_total' => [
                'label' => 'Ventas',
                'categories' => ['month' => 'Mes', 'counterparty' => 'Contraparte'],
            ],
            'collections_total' => [
                'label' => 'Cobranzas',
                'categories' => ['month' => 'Mes', 'counterparty' => 'Contraparte'],
            ],
            'payments_total' => [
                'label' => 'Pagos',
                'categories' => ['month' => 'Mes', 'counterparty' => 'Contraparte'],
            ],
            'bank_net' => [
                'label' => 'Neto bancario',
                'categories' => ['month' => 'Mes', 'account' => 'Cuenta'],
            ],
        ],
        'impuestos' => [
            'tax_amount' => [
                'label' => 'Importe de obligaciones',
                'categories' => ['tax_code' => 'Impuesto', 'status' => 'Estado'],
            ],
        ],
    ];

    /** @var array<string, array<string, string>> */
    public const FILTERS = [
        'financiero' => [
            'counterparty' => 'Contraparte',
            'status' => 'Estado',
            'account' => 'Cuenta',
        ],
        'impuestos' => [
            'status' => 'Estado',
        ],
    ];

    /** @var array<string, string> */
    public const FILTER_EMPTY = [
        'counterparty' => 'Sin contraparte',
        'status' => 'Sin estado',
        'account' => 'Sin cuenta',
    ];

    /** @var array<string, array<string, string>> */
    public const WIDGETS = [
        'financiero' => [
            'sales_total' => 'Ventas del período',
            'collections_total' => 'Cobranzas del período',
            'payments_total' => 'Pagos del período',
            'bank_net' => 'Neto bancario',
        ],
        'impuestos' => [
            'tax_due_total' => 'Obligaciones pendientes',
            'tax_obligations' => 'Vencimientos',
        ],
        'caja' => [
            'cash_13w' => 'Caja a 13 semanas',
        ],
    ];

    /**
     * @return array<string, array{label: string, categories: array<string, string>}>
     */
    public function chartMeasures(?string $code): array
    {
        return self::CHARTS[$code] ?? [];
    }

    /** @return array<string, string> */
    public function filtersFor(?string $code): array
    {
        return self::FILTERS[$code] ?? [];
    }

    /**
     * @return array<string, string>
     */
    public function savedFilters(ClientDashboard $dashboard): array
    {
        $stored = $dashboard->layout['filters'] ?? [];

        if (! is_array($stored)) {
            return [];
        }

        $saved = [];

        foreach (array_keys($this->filtersFor($dashboard->definition?->code)) as $key) {
            $value = trim((string) ($stored[$key] ?? ''));

            if ($value !== '') {
                $saved[$key] = $value;
            }
        }

        return $saved;
    }

    /** @return array<string, string> */
    public function widgetsFor(?string $code): array
    {
        return self::WIDGETS[$code] ?? [];
    }

    /** @return list<string> */
    public function selectedKeys(ClientDashboard $dashboard): array
    {
        $catalog = array_keys($this->widgetsFor($dashboard->definition?->code));
        $chosen = $dashboard->layout['widgets'] ?? null;

        if (! is_array($chosen)) {
            return $catalog;
        }

        return array_values(array_filter(
            $catalog,
            fn (string $key) => in_array($key, $chosen, true),
        ));
    }

    /**
     * @return list<string>
     */
    public function tokens(ClientDashboard $dashboard): array
    {
        $allowed = $this->allowedTokens($dashboard);
        $stored = $dashboard->layout['order'] ?? null;

        if (! is_array($stored)) {
            return $allowed;
        }

        return $this->alignOrder($stored, $allowed);
    }

    /**
     * @param  list<string>  $tokens
     * @return list<string>
     */
    public function move(array $tokens, string $token, string $direction): array
    {
        $index = array_search($token, $tokens, true);

        if ($index === false) {
            return array_values($tokens);
        }

        $swap = $direction === 'up' ? $index - 1 : $index + 1;

        if (! array_key_exists($swap, $tokens)) {
            return array_values($tokens);
        }

        [$tokens[$index], $tokens[$swap]] = [$tokens[$swap], $tokens[$index]];

        return array_values($tokens);
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return list<array<string, mixed>>|null
     */
    public function sections(ClientDashboard $dashboard, array $metrics): ?array
    {
        if (! is_array($dashboard->layout['order'] ?? null)) {
            return null;
        }

        $widgets = [];

        foreach ($metrics['widgets'] ?? [] as $widget) {
            if (is_array($widget) && isset($widget['key'])) {
                $widgets[$widget['key']] = $widget;
            }
        }

        $charts = [];

        foreach ($metrics['charts'] ?? [] as $chart) {
            if (is_array($chart) && isset($chart['id'])) {
                $charts[$chart['id']] = $chart;
            }
        }

        $sections = [];
        $kpis = [];
        $flush = function () use (&$sections, &$kpis): void {
            if ($kpis === []) {
                return;
            }

            $sections[] = ['kind' => 'kpis', 'items' => $kpis];
            $kpis = [];
        };

        foreach ($this->tokens($dashboard) as $token) {
            if (str_starts_with($token, 'widget:')) {
                $widget = $widgets[substr($token, 7)] ?? null;

                if (! is_array($widget)) {
                    continue;
                }

                if (($widget['type'] ?? 'kpi') === 'table') {
                    $flush();
                    $sections[] = ['kind' => 'table', 'widget' => $widget];
                } else {
                    $kpis[] = $widget;
                }

                continue;
            }

            if (! str_starts_with($token, 'chart:')) {
                continue;
            }

            $chart = $charts[substr($token, 6)] ?? null;

            if (! is_array($chart)) {
                continue;
            }

            $flush();
            $sections[] = ['kind' => 'chart', 'chart' => $chart];
        }

        $flush();

        return $sections;
    }

    public function tokenLabel(ClientDashboard $dashboard, string $token): string
    {
        if (str_starts_with($token, 'widget:')) {
            $key = substr($token, 7);

            return $this->widgetsFor($dashboard->definition?->code)[$key] ?? $key;
        }

        if (str_starts_with($token, 'chart:')) {
            $id = substr($token, 6);

            foreach ($dashboard->layout['charts'] ?? [] as $chart) {
                if (is_array($chart) && ($chart['id'] ?? null) === $id) {
                    return (string) ($chart['title'] ?? 'Gráfico');
                }
            }
        }

        return $token;
    }

    /**
     * @param  list<mixed>  $stored
     * @param  list<string>  $allowed
     * @return list<string>
     */
    public function alignOrder(array $stored, array $allowed): array
    {
        $allowedMap = array_flip($allowed);
        $ordered = [];

        foreach ($stored as $token) {
            if (is_string($token) && isset($allowedMap[$token]) && ! in_array($token, $ordered, true)) {
                $ordered[] = $token;
            }
        }

        foreach ($allowed as $token) {
            if (! in_array($token, $ordered, true)) {
                $ordered[] = $token;
            }
        }

        return $ordered;
    }

    /**
     * @return list<string>
     */
    private function allowedTokens(ClientDashboard $dashboard): array
    {
        $tokens = array_map(
            fn (string $key): string => 'widget:'.$key,
            $this->selectedKeys($dashboard),
        );

        foreach ($dashboard->layout['charts'] ?? [] as $chart) {
            if (is_array($chart) && is_string($chart['id'] ?? null) && $chart['id'] !== '') {
                $tokens[] = 'chart:'.$chart['id'];
            }
        }

        return $tokens;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function bounds(ClientDashboard $dashboard): array
    {
        $preset = $dashboard->layout['period']['preset'] ?? 'current_month';

        if ($preset === 'previous_month') {
            $month = now()->subMonthNoOverflow();

            return [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];
        }

        if ($preset === 'custom') {
            return [
                Carbon::parse((string) ($dashboard->layout['period']['from'] ?? now()->toDateString()))->startOfDay(),
                Carbon::parse((string) ($dashboard->layout['period']['to'] ?? now()->toDateString()))->endOfDay(),
            ];
        }

        return [now()->startOfMonth(), now()->endOfDay()];
    }

    public function label(ClientDashboard $dashboard): string
    {
        $preset = $dashboard->layout['period']['preset'] ?? 'current_month';

        if ($preset === 'custom') {
            $from = (string) ($dashboard->layout['period']['from'] ?? '');
            $to = (string) ($dashboard->layout['period']['to'] ?? '');

            return trim($from.' → '.$to);
        }

        return self::PRESETS[$preset] ?? self::PRESETS['current_month'];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>|null  $existing
     * @return array<string, mixed>
     */
    public function compose(string $code, array $input, ?array $existing = null): array
    {
        $preset = (string) ($input['period_preset'] ?? 'current_month');
        $catalog = array_keys($this->widgetsFor($code));
        $chosen = array_values(array_filter(
            $catalog,
            fn (string $key) => in_array($key, (array) ($input['widgets'] ?? []), true),
        ));

        $layout = is_array($existing) ? $existing : [];
        $layout['period'] = [
            'preset' => $preset,
            'from' => $preset === 'custom' ? ($input['period_from'] ?? null) : null,
            'to' => $preset === 'custom' ? ($input['period_to'] ?? null) : null,
        ];
        $layout['widgets'] = $chosen;

        if ($this->inputHasFilters($input)) {
            $layout['filters'] = $this->normalizeFilters($code, $input);
        }

        if (is_array($layout['order'] ?? null)) {
            $allowed = array_map(fn (string $key): string => 'widget:'.$key, $chosen);

            foreach ($layout['charts'] ?? [] as $chart) {
                if (is_array($chart) && is_string($chart['id'] ?? null) && $chart['id'] !== '') {
                    $allowed[] = 'chart:'.$chart['id'];
                }
            }

            $layout['order'] = $this->alignOrder($layout['order'], $allowed);
        }

        return $layout;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function inputHasFilters(array $input): bool
    {
        foreach (array_keys(self::FILTER_EMPTY) as $key) {
            if (array_key_exists('filter_'.$key, $input)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function normalizeFilters(string $code, array $input): array
    {
        $filters = [];

        foreach (array_keys($this->filtersFor($code)) as $key) {
            $value = trim((string) ($input['filter_'.$key] ?? ''));

            if ($value !== '') {
                $filters[$key] = $value;
            }
        }

        return $filters;
    }
}
