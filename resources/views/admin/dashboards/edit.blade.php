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

                <div class="flex items-center gap-4">
                    <x-primary-button>Guardar</x-primary-button>
                    <a href="{{ route('admin.entitlements.index', $client) }}" class="text-sm text-gray-600 hover:underline">Volver</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
