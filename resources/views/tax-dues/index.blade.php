<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Vencimientos</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($picker)
                <form method="GET" action="{{ route('tax-dues.index') }}" class="bg-white shadow-sm rounded-lg p-6 flex flex-wrap items-end gap-4">
                    <div class="min-w-64">
                        <x-input-label for="client" value="Cliente" />
                        <select id="client" name="client" class="mt-1 block w-full rounded-md border-gray-300" required>
                            <option value="" @selected($selected === null)>Elegí un cliente</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected($selected?->id === $client->id)>{{ $client->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-primary-button>Ver</x-primary-button>
                </form>
            @endif

            @if ($missingCuit)
                <div class="bg-white shadow-sm rounded-lg p-6 text-gray-700">
                    El estudio tiene que cargar el CUIT.
                </div>
            @elseif ($selected || ! $picker)
                <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-6 py-3">Fecha</th>
                                <th class="px-6 py-3">Organismo</th>
                                <th class="px-6 py-3">Título</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dates as $due)
                                <tr class="border-t">
                                    <td class="px-6 py-3">{{ $due->due_on->format('d/m/Y') }}</td>
                                    <td class="px-6 py-3">{{ $due->authorityLabel() }}</td>
                                    <td class="px-6 py-3 font-medium">{{ $due->title }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-6 text-gray-500">No hay vencimientos próximos para esta terminación.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="bg-white shadow-sm rounded-lg p-6 text-gray-700">
                    Elegí un cliente para ver sus vencimientos.
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
