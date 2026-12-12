<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $dashboard->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 14px; margin: 18px 0 8px; }
        p { margin: 0 0 6px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #e5e7eb; padding: 6px 8px; text-align: left; }
        th { background: #f9fafb; }
        .kpi { width: 48%; display: inline-block; vertical-align: top; border: 1px solid #e5e7eb; margin: 0 1% 8px 0; padding: 8px; }
        .kpi strong { display: block; font-size: 16px; color: #111827; margin-top: 4px; }
        .note { background: #fffbeb; color: #78350f; padding: 8px; }
    </style>
</head>
<body>
    <h1>{{ $dashboard->title }}</h1>
    <p>{{ $dashboard->client->name }}</p>

    @if (!empty($metrics['period']))
        <p>Período: {{ $metrics['period']['from'] }} → {{ $metrics['period']['to'] }}</p>
    @endif

    @if (!empty($metrics['filters']))
        <p>
            Filtros:
            @foreach ($metrics['filters'] as $key => $value)
                {{ \App\Services\DashboardLayout::FILTERS[$dashboard->definition->code][$key] ?? $key }} {{ $value }}@if (! $loop->last) · @endif
            @endforeach
        </p>
    @endif

    @if ($cash ?? null)
        @include('dashboards.cash')
    @else
    @php
        $sections = app(\App\Services\DashboardLayout::class)->sections($dashboard, $metrics);
    @endphp

    @if ($sections === null)
    @foreach ($metrics['widgets'] as $widget)
        @if (($widget['type'] ?? 'kpi') !== 'table')
            <div class="kpi">
                {{ $widget['title'] }}
                <strong>
                    @if (($widget['format'] ?? null) === 'money')
                        $ {{ number_format($widget['value'] ?? 0, 2, ',', '.') }}
                    @else
                        {{ $widget['value'] ?? '—' }}
                    @endif
                </strong>
            </div>
        @endif
    @endforeach

    @foreach ($metrics['widgets'] as $widget)
        @if (($widget['type'] ?? null) === 'table')
            <h2>{{ $widget['title'] }}</h2>
            <table>
                <thead>
                    <tr>
                        <th>Impuesto</th>
                        <th>Período</th>
                        <th>Vence</th>
                        <th>Importe</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($widget['rows'] ?? [] as $row)
                        <tr>
                            <td>{{ $row['tax_code'] }}</td>
                            <td>{{ $row['period'] }}</td>
                            <td>{{ $row['due_on'] ?? '—' }}</td>
                            <td>$ {{ number_format($row['amount'], 2, ',', '.') }}</td>
                            <td>{{ $row['status'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">Sin obligaciones cargadas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    @endforeach

    @foreach ($metrics['charts'] ?? [] as $chart)
        <h2>{{ $chart['title'] }}</h2>
        <p>{{ \App\Services\DashboardLayout::CHART_TYPES[$chart['type']] ?? $chart['type'] }}</p>
        <table>
            <thead>
                <tr>
                    <th>Etiqueta</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($chart['labels'] as $index => $label)
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ number_format($chart['values'][$index] ?? 0, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">Sin datos en este período.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
    @else
        @foreach ($sections as $section)
            @if ($section['kind'] === 'kpis')
                @foreach ($section['items'] as $widget)
                    <div class="kpi">
                        {{ $widget['title'] }}
                        <strong>
                            @if (($widget['format'] ?? null) === 'money')
                                $ {{ number_format($widget['value'] ?? 0, 2, ',', '.') }}
                            @else
                                {{ $widget['value'] ?? '—' }}
                            @endif
                        </strong>
                    </div>
                @endforeach
            @elseif ($section['kind'] === 'table')
                @php $widget = $section['widget']; @endphp
                <h2>{{ $widget['title'] }}</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Impuesto</th>
                            <th>Período</th>
                            <th>Vence</th>
                            <th>Importe</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($widget['rows'] ?? [] as $row)
                            <tr>
                                <td>{{ $row['tax_code'] }}</td>
                                <td>{{ $row['period'] }}</td>
                                <td>{{ $row['due_on'] ?? '—' }}</td>
                                <td>$ {{ number_format($row['amount'], 2, ',', '.') }}</td>
                                <td>{{ $row['status'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">Sin obligaciones cargadas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif ($section['kind'] === 'chart')
                @php $chart = $section['chart']; @endphp
                <h2>{{ $chart['title'] }}</h2>
                <p>{{ \App\Services\DashboardLayout::CHART_TYPES[$chart['type']] ?? $chart['type'] }}</p>
                <table>
                    <thead>
                        <tr>
                            <th>Etiqueta</th>
                            <th>Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($chart['labels'] as $index => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td>{{ number_format($chart['values'][$index] ?? 0, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2">Sin datos en este período.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        @endforeach
    @endif

    @if (collect($metrics['widgets'])->every(fn ($w) => ($w['value'] ?? null) === 0.0 || ($w['value'] ?? null) === 0))
        <p class="note">Todavía no hay hechos sincronizados para este cliente. Los KPIs se llenarán cuando el conector ERP/ARCA haga sync.</p>
    @endif
    @endif
</body>
</html>
