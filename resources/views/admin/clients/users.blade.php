<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Usuarios de {{ $client->name }}</h2>
    </x-slot>

    @php
        $roleLabels = [
            'client_admin' => 'Administrador',
            'client_viewer' => 'Lectura',
        ];
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.clients.users.store', $client) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="font-semibold text-gray-900">Nuevo usuario</h3>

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
                    <x-input-label for="role" value="Rol" />
                    <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300" required>
                        <option value="client_viewer" @selected(old('role') === 'client_viewer')>Lectura</option>
                        <option value="client_admin" @selected(old('role') === 'client_admin')>Administrador</option>
                    </select>
                    <x-input-error class="mt-2" :messages="$errors->get('role')" />
                </div>

                <x-primary-button>Crear usuario</x-primary-button>
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-6 py-3">Nombre</th>
                            <th class="px-6 py-3">Email</th>
                            <th class="px-6 py-3">Rol</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="border-t">
                                <td class="px-6 py-3 font-medium">{{ $user->name }}</td>
                                <td class="px-6 py-3">{{ $user->email }}</td>
                                <td class="px-6 py-3">{{ $user->roles->pluck('name')->map(fn (string $role) => $roleLabels[$role] ?? $role)->join(', ') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-6 text-gray-500">Todavía no hay usuarios.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <a class="text-sm text-indigo-600 hover:underline" href="{{ route('admin.clients.index') }}">Volver a clientes</a>
        </div>
    </div>
</x-app-layout>
