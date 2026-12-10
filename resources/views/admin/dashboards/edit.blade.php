<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Editar {{ $dashboard->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.dashboards.update', [$client, $dashboard]) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                @method('PUT')

                <p class="text-sm text-gray-500">Tipo: {{ $dashboard->definition->name }}</p>

                <div>
                    <x-input-label for="title" value="Título" />
                    <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title', $dashboard->title)" required />
                    <x-input-error class="mt-2" :messages="$errors->get('title')" />
                </div>

                <div>
                    <x-input-label for="period_preset" value="Período" />
                    <select name="period_preset" id="period_preset" class="mt-1 block w-full rounded-md border-gray-300" required>
                        @foreach (\App\Services\DashboardLayout::PRESETS as $preset => $label)
                            <option value="{{ $preset }}" @selected(old('period_preset', $dashboard->layout['period']['preset'] ?? 'current_month') === $preset)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('period_preset')" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="period_from" value="Desde" />
                        <x-text-input id="period_from" name="period_from" type="date" class="mt-1 block w-full" :value="old('period_from', $dashboard->layout['period']['from'] ?? '')" />
                        <x-input-error class="mt-2" :messages="$errors->get('period_from')" />
                    </div>
                    <div>
                        <x-input-label for="period_to" value="Hasta" />
                        <x-text-input id="period_to" name="period_to" type="date" class="mt-1 block w-full" :value="old('period_to', $dashboard->layout['period']['to'] ?? '')" />
                        <x-input-error class="mt-2" :messages="$errors->get('period_to')" />
                    </div>
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Bloques</legend>
                    <div class="mt-2 space-y-2">
                        @php $selected = old('widgets', $dashboard->layout['widgets'] ?? array_keys($widgets)); @endphp
                        @foreach ($widgets as $key => $label)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="widgets[]" value="{{ $key }}" class="rounded border-gray-300" @checked(in_array($key, $selected, true))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('widgets')" />
                    <x-input-error class="mt-2" :messages="$errors->get('widgets.*')" />
                </fieldset>

                @if (!empty($filterChoices))
                    <fieldset class="space-y-3">
                        <legend class="text-sm font-medium text-gray-700">Filtros</legend>
                        @foreach ($filterChoices as $key => $choices)
                            @php
                                $selectedFilter = old('filter_'.$key, $dashboard->layout['filters'][$key] ?? '');
                            @endphp
                            <div>
                                <x-input-label :value="\App\Services\DashboardLayout::FILTERS[$dashboard->definition->code][$key]" />
                                <select name="filter_{{ $key }}" class="mt-1 block w-full rounded-md border-gray-300">
                                    <option value="">Sin filtrar</option>
                                    @foreach ($choices as $choice)
                                        <option value="{{ $choice }}" @selected($selectedFilter === $choice)>{{ $choice }}</option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('filter_'.$key)" />
                            </div>
                        @endforeach
                    </fieldset>
                @endif

                <div class="flex items-center gap-4">
                    <x-primary-button>Guardar</x-primary-button>
                    <a href="{{ route('admin.entitlements.index', $client) }}" class="text-sm text-gray-600 hover:underline">Volver</a>
                </div>
            </form>

            <section class="bg-white shadow-sm rounded-lg p-6 mt-6 space-y-6">
                @if (session('status'))
                    <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
                @endif

                <h3 class="font-semibold text-gray-900">Gráficos</h3>
                <x-input-error class="mt-2" :messages="$errors->chart->get('title')" />
                <x-input-error class="mt-2" :messages="$errors->chart->get('category')" />

                @forelse ($dashboard->layout['charts'] ?? [] as $chart)
                    <form method="POST" action="{{ route('admin.dashboards.charts.update', [$client, $dashboard, $chart['id']]) }}" class="border rounded-md p-4 space-y-3">
                        @csrf
                        @method('PUT')
                        @include('admin.dashboards._chart_fields', ['chart' => $chart])
                        <div class="flex items-center gap-4">
                            <x-primary-button>Guardar gráfico</x-primary-button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.dashboards.charts.destroy', [$client, $dashboard, $chart['id']]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-red-600 hover:underline">Quitar</button>
                    </form>
                @empty
                    <p class="text-sm text-gray-500">Este tablero todavía no tiene gráficos.</p>
                @endforelse

                <form method="POST" action="{{ route('admin.dashboards.charts.store', [$client, $dashboard]) }}" class="border rounded-md p-4 space-y-3">
                    @csrf
                    <p class="text-sm font-medium text-gray-700">Agregar gráfico</p>
                    @include('admin.dashboards._chart_fields', ['chart' => null])
                    <x-primary-button>Agregar</x-primary-button>
                </form>
            </section>

            <section class="bg-white shadow-sm rounded-lg p-6 mt-6 space-y-3">
                <h3 class="font-semibold text-gray-900">Orden en pantalla</h3>
                <p class="text-sm text-gray-500">Este es el orden que ve el cliente.</p>
                @php $tokens = $layout->tokens($dashboard); @endphp
                <ol class="space-y-2">
                    @foreach ($tokens as $index => $token)
                        <li class="flex items-center justify-between gap-4 border rounded-md px-4 py-2">
                            <span class="text-sm text-gray-800">{{ $layout->tokenLabel($dashboard, $token) }}</span>
                            <span class="flex items-center gap-3">
                                @if ($index > 0)
                                    <form method="POST" action="{{ route('admin.dashboards.order', [$client, $dashboard]) }}">
                                        @csrf
                                        <input type="hidden" name="token" value="{{ $token }}">
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="text-sm text-indigo-600 hover:underline">Subir</button>
                                    </form>
                                @endif
                                @if ($index < count($tokens) - 1)
                                    <form method="POST" action="{{ route('admin.dashboards.order', [$client, $dashboard]) }}">
                                        @csrf
                                        <input type="hidden" name="token" value="{{ $token }}">
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="text-sm text-indigo-600 hover:underline">Bajar</button>
                                    </form>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>

    <script>
        function syncChartCategories(form) {
            const measure = form.querySelector('.chart-measure');
            const category = form.querySelector('.chart-category');
            const option = measure.options[measure.selectedIndex];
            const categories = JSON.parse(option.dataset.categories || '{}');
            const selected = category.dataset.selected || category.value;
            category.innerHTML = '';
            Object.entries(categories).forEach(([value, label]) => {
                const item = document.createElement('option');
                item.value = value;
                item.textContent = label;
                category.appendChild(item);
            });
            if (categories[selected]) {
                category.value = selected;
            }
        }

        document.querySelectorAll('form').forEach((form) => {
            const measure = form.querySelector('.chart-measure');
            if (!measure) {
                return;
            }
            syncChartCategories(form);
            measure.addEventListener('change', () => {
                form.querySelector('.chart-category').dataset.selected = '';
                syncChartCategories(form);
            });
        });
    </script>
</x-app-layout>
