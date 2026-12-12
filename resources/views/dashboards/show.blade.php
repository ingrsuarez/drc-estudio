<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $dashboard->title }}</h2>
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboards.pdf', $dashboard) }}" class="text-sm text-indigo-600 hover:underline">Descargar PDF</a>
                <a href="{{ route('dashboard') }}" class="text-sm text-indigo-600 hover:underline">Volver</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (!empty($metrics['period']))
                <p class="text-sm text-gray-500">
                    Período: {{ $metrics['period']['from'] }} → {{ $metrics['period']['to'] }}
                </p>
            @endif

            @if (!empty($metrics['filters']))
                <p class="text-sm text-gray-500">
                    Filtros:
                    @foreach ($metrics['filters'] as $key => $value)
                        {{ \App\Services\DashboardLayout::FILTERS[$dashboard->definition->code][$key] ?? $key }} {{ $value }}@if (! $loop->last) · @endif
                    @endforeach
                </p>
            @endif

            @if ($cash ?? null)
                <div class="bg-white shadow-sm rounded-lg p-6 overflow-x-auto">
                    @include('dashboards.cash')
                </div>
            @else
            @php
                $sections = app(\App\Services\DashboardLayout::class)->sections($dashboard, $metrics);
            @endphp

            @if ($sections === null)
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                @foreach ($metrics['widgets'] as $widget)
                    @if (($widget['type'] ?? 'kpi') !== 'table')
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <p class="text-sm text-gray-500">{{ $widget['title'] }}</p>
                            <p class="text-2xl font-semibold mt-2">
                                @if (($widget['format'] ?? null) === 'money')
                                    $ {{ number_format($widget['value'] ?? 0, 2, ',', '.') }}
                                @else
                                    {{ $widget['value'] ?? '—' }}
                                @endif
                            </p>
                        </div>
                    @endif
                @endforeach
            </div>

            @foreach ($metrics['widgets'] as $widget)
                @if (($widget['type'] ?? null) === 'table')
                    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                        <div class="px-6 py-4 border-b">
                            <h3 class="font-semibold text-gray-900">{{ $widget['title'] }}</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-left text-gray-600">
                                    <tr>
                                        <th class="px-6 py-3">Impuesto</th>
                                        <th class="px-6 py-3">Período</th>
                                        <th class="px-6 py-3">Vence</th>
                                        <th class="px-6 py-3">Importe</th>
                                        <th class="px-6 py-3">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($widget['rows'] ?? [] as $row)
                                        <tr class="border-t">
                                            <td class="px-6 py-3">{{ $row['tax_code'] }}</td>
                                            <td class="px-6 py-3">{{ $row['period'] }}</td>
                                            <td class="px-6 py-3">{{ $row['due_on'] ?? '—' }}</td>
                                            <td class="px-6 py-3">$ {{ number_format($row['amount'], 2, ',', '.') }}</td>
                                            <td class="px-6 py-3">{{ $row['status'] ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-6 py-6 text-gray-500">Sin obligaciones cargadas.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            @endforeach

            @if (!empty($metrics['charts']))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($metrics['charts'] as $chart)
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="font-semibold text-gray-900">{{ $chart['title'] }}</h3>
                            <canvas class="mt-4" data-chart="chart-data-{{ $chart['id'] }}" data-type="{{ $chart['type'] }}" data-title="{{ $chart['title'] }}"></canvas>
                            <script type="application/json" id="chart-data-{{ $chart['id'] }}">@json(['labels' => $chart['labels'], 'values' => $chart['values']])</script>
                        </div>
                    @endforeach
                </div>
            @endif
            @else
                @foreach ($sections as $section)
                    @if ($section['kind'] === 'kpis')
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                            @foreach ($section['items'] as $widget)
                                <div class="bg-white shadow-sm rounded-lg p-6">
                                    <p class="text-sm text-gray-500">{{ $widget['title'] }}</p>
                                    <p class="text-2xl font-semibold mt-2">
                                        @if (($widget['format'] ?? null) === 'money')
                                            $ {{ number_format($widget['value'] ?? 0, 2, ',', '.') }}
                                        @else
                                            {{ $widget['value'] ?? '—' }}
                                        @endif
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($section['kind'] === 'table')
                        @php $widget = $section['widget']; @endphp
                        <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                            <div class="px-6 py-4 border-b">
                                <h3 class="font-semibold text-gray-900">{{ $widget['title'] }}</h3>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-gray-50 text-left text-gray-600">
                                        <tr>
                                            <th class="px-6 py-3">Impuesto</th>
                                            <th class="px-6 py-3">Período</th>
                                            <th class="px-6 py-3">Vence</th>
                                            <th class="px-6 py-3">Importe</th>
                                            <th class="px-6 py-3">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($widget['rows'] ?? [] as $row)
                                            <tr class="border-t">
                                                <td class="px-6 py-3">{{ $row['tax_code'] }}</td>
                                                <td class="px-6 py-3">{{ $row['period'] }}</td>
                                                <td class="px-6 py-3">{{ $row['due_on'] ?? '—' }}</td>
                                                <td class="px-6 py-3">$ {{ number_format($row['amount'], 2, ',', '.') }}</td>
                                                <td class="px-6 py-3">{{ $row['status'] ?? '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-6 py-6 text-gray-500">Sin obligaciones cargadas.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @elseif ($section['kind'] === 'chart')
                        @php $chart = $section['chart']; @endphp
                        <div class="bg-white shadow-sm rounded-lg p-6">
                            <h3 class="font-semibold text-gray-900">{{ $chart['title'] }}</h3>
                            <canvas class="mt-4" data-chart="chart-data-{{ $chart['id'] }}" data-type="{{ $chart['type'] }}" data-title="{{ $chart['title'] }}"></canvas>
                            <script type="application/json" id="chart-data-{{ $chart['id'] }}">@json(['labels' => $chart['labels'], 'values' => $chart['values']])</script>
                        </div>
                    @endif
                @endforeach
            @endif

            @if (collect($metrics['widgets'])->every(fn ($w) => ($w['value'] ?? null) === 0.0 || ($w['value'] ?? null) === 0))
                <div class="bg-amber-50 text-amber-900 rounded-lg p-4 text-sm">
                    Todavía no hay hechos sincronizados para este cliente. Los KPIs se llenarán cuando el conector ERP/ARCA haga sync.
                </div>
            @endif
            @endif
        </div>
    </div>
</x-app-layout>
