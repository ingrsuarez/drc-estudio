<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nuevo cliente</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admin.clients.store') }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                @include('admin.clients._form')
                <div class="flex justify-end gap-3">
                    <a href="{{ route('admin.clients.index') }}" class="text-gray-600 py-2">Cancelar</a>
                    <x-primary-button>Guardar</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
