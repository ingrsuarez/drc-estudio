<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tableros de {{ $client->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.entitlements.store', $client) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="dashboard_definition_id" value="Tipo" />
                        <select name="dashboard_definition_id" id="dashboard_definition_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                            @foreach ($definitions as $definition)
                                <option value="{{ $definition->id }}" data-code="{{ $definition->code }}" @selected((string) old('dashboard_definition_id', $definitions->first()?->id) === (string) $definition->id)>
                                    {{ $definition->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('dashboard_definition_id')" />
                    </div>
                    <div>
                        <x-input-label for="title" value="Título" />
                        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('title')" />
                    </div>
                    <div>
                        <x-input-label for="period_preset" value="Período" />
                        <select name="period_preset" id="period_preset" class="mt-1 block w-full rounded-md border-gray-300" required>
                            @foreach (\App\Services\DashboardLayout::PRESETS as $preset => $label)
                                <option value="{{ $preset }}" @selected(old('period_preset', 'current_month') === $preset)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('period_preset')" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="period_from" value="Desde" />
                            <x-text-input id="period_from" name="period_from" type="date" class="mt-1 block w-full" :value="old('period_from')" />
                            <x-input-error class="mt-2" :messages="$errors->get('period_from')" />
                        </div>
                        <div>
                            <x-input-label for="period_to" value="Hasta" />
                            <x-text-input id="period_to" name="period_to" type="date" class="mt-1 block w-full" :value="old('period_to')" />
                            <x-input-error class="mt-2" :messages="$errors->get('period_to')" />
                        </div>
                    </div>
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Bloques</legend>
                    @foreach ($definitions as $definition)
                        <div class="mt-2 space-y-2" data-widgets="{{ $definition->code }}">
                            @foreach ($layout->widgetsFor($definition->code) as $key => $label)
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="widgets[]" value="{{ $key }}" class="rounded border-gray-300" @checked(in_array($key, old('widgets', []), true))>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                    <x-input-error class="mt-2" :messages="$errors->get('widgets')" />
                    <x-input-error class="mt-2" :messages="$errors->get('widgets.*')" />
                </fieldset>

                <x-primary-button>Crear tablero</x-primary-button>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Tablero</th>
                            <th class="px-6 py-3">Tipo</th>
                            <th class="px-6 py-3">Período</th>
                            <th class="px-6 py-3">Entitlement</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($client->dashboards as $dashboard)
                            @php $ent = $dashboard->entitlement; @endphp
                            <tr class="border-t">
                                <td class="px-6 py-3">{{ $dashboard->title }}</td>
                                <td class="px-6 py-3">{{ $dashboard->definition->name }}</td>
                                <td class="px-6 py-3">{{ $layout->label($dashboard) }}</td>
                                <td class="px-6 py-3">{{ $ent?->is_active ? 'Activo' : 'Inactivo' }}</td>
                                <td class="px-6 py-3 text-right space-x-3">
                                    @if ($ent)
                                        <form class="inline" method="POST" action="{{ route('admin.entitlements.toggle', $ent) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="text-indigo-600 hover:underline" type="submit">
                                                {{ $ent->is_active ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    @endif
                                    <a class="text-indigo-600 hover:underline" href="{{ route('admin.dashboards.edit', [$client, $dashboard]) }}">Editar</a>
                                    <a class="text-gray-700 hover:underline" href="{{ route('dashboards.show', $dashboard) }}">Ver</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-6 text-gray-500">Sin tableros asignados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function syncDashboardWidgets() {
            const selected = document.querySelector('#dashboard_definition_id option:checked');
            const code = selected ? selected.dataset.code : '';
            document.querySelectorAll('[data-widgets]').forEach((group) => {
                const visible = group.dataset.widgets === code;
                group.hidden = !visible;
                group.querySelectorAll('input').forEach((input) => {
                    input.disabled = !visible;
                });
            });
        }

        document.getElementById('dashboard_definition_id')?.addEventListener('change', syncDashboardWidgets);
        syncDashboardWidgets();
    </script>
</x-app-layout>
