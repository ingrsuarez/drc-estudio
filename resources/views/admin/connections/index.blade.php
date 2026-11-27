<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Conexiones de {{ $client->name }}</h2>
            <a href="{{ route('admin.connections.create', $client) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm rounded-md">Nueva conexión</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-md bg-red-50 p-4 text-red-800">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Nombre</th>
                            <th class="px-6 py-3">Conector</th>
                            <th class="px-6 py-3">Estado</th>
                            <th class="px-6 py-3">Última sincronización</th>
                            <th class="px-6 py-3">Último error</th>
                            <th class="px-6 py-3">Activa</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($connections as $connection)
                            <tr class="border-t">
                                <td class="px-6 py-3 font-medium">{{ $connection->name }}</td>
                                <td class="px-6 py-3">{{ $connection->connector }}</td>
                                <td class="px-6 py-3">{{ $connection->status }}</td>
                                <td class="px-6 py-3">{{ $connection->last_synced_at?->format('Y-m-d H:i') ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $connection->last_error ?: '—' }}</td>
                                <td class="px-6 py-3">{{ $connection->is_active ? 'Sí' : 'No' }}</td>
                                <td class="px-6 py-3 text-right space-x-3">
                                    <form class="inline" method="POST" action="{{ route('admin.connections.test', [$client, $connection]) }}">
                                        @csrf
                                        <button class="text-indigo-600 hover:underline" type="submit">Probar</button>
                                    </form>
                                    <form class="inline" method="POST" action="{{ route('admin.connections.sync', [$client, $connection]) }}">
                                        @csrf
                                        <button class="text-indigo-600 hover:underline" type="submit">Sincronizar</button>
                                    </form>
                                    <a class="text-gray-700 hover:underline" href="{{ route('admin.connections.edit', [$client, $connection]) }}">Editar</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-6 text-gray-500">Sin conexiones.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <a class="text-sm text-indigo-600 hover:underline" href="{{ route('admin.clients.index') }}">Volver a clientes</a>
        </div>
    </div>
</x-app-layout>
