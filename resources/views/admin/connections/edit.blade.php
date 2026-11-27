<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar conexión de {{ $client->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.connections.update', [$client, $connection]) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                @method('PUT')
                @include('admin.connections._form')
                <x-primary-button>Guardar</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
