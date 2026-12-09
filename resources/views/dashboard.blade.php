<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $mode === 'studio' ? 'Panel del estudio' : ($mode === 'agent' ? 'Acceso de agente' : 'Mis tableros') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            @if ($mode === 'agent')
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <p class="text-gray-700">Este usuario entra por la API, con los permisos que le asignó el estudio.</p>
                </div>
            @elseif ($mode === 'studio')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-white shadow-sm rounded-lg p-6">
                        <p class="text-sm text-gray-500">Clientes</p>
                        <p class="text-3xl font-semibold">{{ $clientsCount }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-6">
                        <p class="text-sm text-gray-500">Tableros asignados</p>
                        <p class="text-3xl font-semibold">{{ $dashboardsCount }}</p>
                    </div>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <a href="{{ route('admin.clients.index') }}" class="text-indigo-600 font-medium hover:underline">
                        Administrar clientes y entitlements →
                    </a>
                </div>
            @else
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <p class="text-sm text-gray-500 mb-1">Cliente</p>
                    <p class="text-xl font-semibold">{{ $client?->name }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse ($dashboards as $dashboard)
                        <a href="{{ route('dashboards.show', $dashboard) }}"
                           class="block bg-white shadow-sm rounded-lg p-6 hover:ring-2 hover:ring-indigo-500">
                            <h3 class="text-lg font-semibold text-gray-900">{{ $dashboard->title }}</h3>
                            <p class="text-sm text-gray-500 mt-1">{{ $dashboard->definition->description }}</p>
                        </a>
                    @empty
                        <div class="bg-white shadow-sm rounded-lg p-6 text-gray-600">
                            Todavía no tenés tableros contratados.
                        </div>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
