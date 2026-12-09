<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Agentes</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            @if ($token)
                <div class="rounded-md bg-amber-50 p-4 text-amber-950">
                    <p class="font-medium">Token de acceso</p>
                    <p class="mt-2 break-all font-mono text-sm">{{ $token }}</p>
                    <p class="mt-2 text-sm">Se muestra una sola vez. Guardalo ahora.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.agents.store') }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-900">Nuevo agente</h3>

                <div>
                    <x-input-label for="name" value="Nombre" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name')" required />
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="email" value="Email" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required />
                        <x-input-error class="mt-2" :messages="$errors->get('email')" />
                    </div>
                    <div>
                        <x-input-label for="password" value="Contraseña" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required />
                        <x-input-error class="mt-2" :messages="$errors->get('password')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="client_id" value="Cliente" />
                    <select id="client_id" name="client_id" class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="">Estudio</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected((string) old('client_id') === (string) $client->id)>{{ $client->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('client_id')" />
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Permisos</legend>
                    <div class="mt-2 grid md:grid-cols-2 gap-2">
                        @foreach ($permissions as $permission => $label)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="permissions[]" value="{{ $permission }}" class="rounded border-gray-300" @checked(in_array($permission, old('permissions', []), true))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('permissions')" />
                    <x-input-error class="mt-2" :messages="$errors->get('permissions.*')" />
                </fieldset>

                <x-primary-button>Crear agente</x-primary-button>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Nombre</th>
                            <th class="px-6 py-3">Cliente</th>
                            <th class="px-6 py-3">Permisos</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($agents as $agent)
                            <tr class="border-t">
                                <td class="px-6 py-3">
                                    <p class="font-medium">{{ $agent->name }}</p>
                                    <p class="text-gray-500">{{ $agent->email }}</p>
                                </td>
                                <td class="px-6 py-3">{{ $agent->client?->name ?? 'Estudio' }}</td>
                                <td class="px-6 py-3">{{ $agent->permissions->pluck('name')->join(', ') ?: '—' }}</td>
                                <td class="px-6 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.agents.token', $agent) }}">
                                        @csrf
                                        <button type="submit" class="text-indigo-600 hover:underline">Nuevo token</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-6 text-gray-500">Todavía no hay agentes.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
