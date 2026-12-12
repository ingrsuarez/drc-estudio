<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Vencimientos</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.tax-dues.store') }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-900">Nuevo vencimiento</h3>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="authority" value="Organismo" />
                        <select id="authority" name="authority" class="mt-1 block w-full rounded-md border-gray-300" required>
                            @foreach (\App\Models\TaxDueDate::AUTHORITIES as $value => $label)
                                <option value="{{ $value }}" @selected(old('authority') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('authority')" />
                    </div>
                    <div>
                        <x-input-label for="cuit_ending" value="Terminación de CUIT" />
                        <select id="cuit_ending" name="cuit_ending" class="mt-1 block w-full rounded-md border-gray-300" required>
                            @for ($digit = 0; $digit <= 9; $digit++)
                                <option value="{{ $digit }}" @selected((string) old('cuit_ending') === (string) $digit)>{{ $digit }}</option>
                            @endfor
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('cuit_ending')" />
                    </div>
                    <div>
                        <x-input-label for="due_on" value="Fecha" />
                        <x-text-input id="due_on" name="due_on" type="date" class="mt-1 block w-full" :value="old('due_on')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('due_on')" />
                    </div>
                    <div>
                        <x-input-label for="title" value="Título" />
                        <x-text-input id="title" name="title" class="mt-1 block w-full" :value="old('title')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('title')" />
                    </div>
                </div>

                <x-primary-button>Cargar vencimiento</x-primary-button>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Fecha</th>
                            <th class="px-6 py-3">Organismo</th>
                            <th class="px-6 py-3">Terminación</th>
                            <th class="px-6 py-3">Título</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dates as $due)
                            <tr class="border-t">
                                <td class="px-6 py-3">{{ $due->due_on->format('d/m/Y') }}</td>
                                <td class="px-6 py-3">{{ $due->authorityLabel() }}</td>
                                <td class="px-6 py-3">{{ $due->cuit_ending }}</td>
                                <td class="px-6 py-3 font-medium">{{ $due->title }}</td>
                                <td class="px-6 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.tax-dues.destroy', $due) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-6 text-gray-500">Todavía no hay vencimientos.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <a class="text-sm text-indigo-600 hover:underline" href="{{ route('tax-dues.index') }}">Ver el calendario de un cliente</a>
        </div>
    </div>
</x-app-layout>
