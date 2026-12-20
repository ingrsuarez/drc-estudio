<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Clientes</h2>
            <a href="{{ route('admin.clients.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm rounded-md">Nuevo cliente</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Nombre</th>
                            <th class="px-6 py-3">CUIT</th>
                            <th class="px-6 py-3">Estado</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($clients as $client)
                            <tr class="border-t">
                                <td class="px-6 py-3 font-medium">{{ $client->name }}</td>
                                <td class="px-6 py-3">{{ $client->cuit ?: '—' }}</td>
                                <td class="px-6 py-3">{{ $client->status }}</td>
                                <td class="px-6 py-3 text-right space-x-3">
                                    <a class="text-indigo-600 hover:underline" href="{{ route('admin.connections.index', $client) }}">Conexiones</a>
                                    <a class="text-indigo-600 hover:underline" href="{{ route('admin.clients.warehouse', $client) }}">Datos</a>
                                    <a class="text-indigo-600 hover:underline" href="{{ route('admin.clients.imports', $client) }}">Importar</a>
                                    <a class="text-indigo-600 hover:underline" href="{{ route('admin.clients.reconciliation', $client) }}">Conciliar</a>
                                    <a class="text-indigo-600 hover:underline" href="{{ route('admin.entitlements.index', $client) }}">Tableros</a>
                                    <a class="text-indigo-600 hover:underline" href="{{ route('admin.clients.users.index', $client) }}">Usuarios</a>
                                    <a class="text-gray-700 hover:underline" href="{{ route('admin.clients.edit', $client) }}">Editar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $clients->links() }}</div>
        </div>
    </div>
</x-app-layout>
