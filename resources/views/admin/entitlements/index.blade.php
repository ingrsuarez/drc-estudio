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

            <form method="POST" action="{{ route('admin.entitlements.store', $client) }}" class="bg-white shadow-sm rounded-lg p-6 grid md:grid-cols-3 gap-4 items-end">
                @csrf
                <div>
                    <x-input-label for="dashboard_definition_id" value="Plantilla" />
                    <select name="dashboard_definition_id" id="dashboard_definition_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                        @foreach ($definitions as $definition)
                            <option value="{{ $definition->id }}">{{ $definition->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="title" value="Título (opcional)" />
                    <x-text-input id="title" name="title" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-primary-button>Asignar tablero</x-primary-button>
                </div>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Tablero</th>
                            <th class="px-6 py-3">Plantilla</th>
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
                                    <a class="text-gray-700 hover:underline" href="{{ route('dashboards.show', $dashboard) }}">Ver</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-6 text-gray-500">Sin tableros asignados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
