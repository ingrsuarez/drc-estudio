<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Importar datos de {{ $client->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.clients.imports.store', $client) }}" enctype="multipart/form-data" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-900">Archivo CSV</h3>
                <p class="text-sm text-gray-600">La primera fila es el encabezado. La fecha va como AAAA-MM-DD y los importes usan punto decimal.</p>

                <div>
                    <x-input-label for="domain" value="Dominio" />
                    <select id="domain" name="domain" class="mt-1 block w-full rounded-md border-gray-300" required>
                        <option value="invoices" @selected(old('domain', 'invoices') === 'invoices')>Facturas</option>
                        <option value="collections" @selected(old('domain') === 'collections')>Cobranzas</option>
                        <option value="payments" @selected(old('domain') === 'payments')>Pagos</option>
                        <option value="bank_movements" @selected(old('domain') === 'bank_movements')>Bancos</option>
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('domain')" />
                </div>

                <div>
                    <x-input-label for="file" value="Archivo" />
                    <input id="file" name="file" type="file" accept=".csv,text/csv" class="mt-1 block w-full text-sm" required>
                    <x-input-error class="mt-2" :messages="$errors->get('file')" />
                </div>

                <x-primary-button>Importar</x-primary-button>
            </form>

            <a class="text-sm text-indigo-600 hover:underline" href="{{ route('admin.clients.index') }}">Volver a clientes</a>
        </div>
    </div>
</x-app-layout>
