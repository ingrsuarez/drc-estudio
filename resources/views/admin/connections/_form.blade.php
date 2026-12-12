@php
    $current = $connection ?? null;
    $config = $current->config ?? [];
    $selected = old('connector', $current->connector ?? 'labit');
    $queryLabels = [
        'invoices' => 'Consulta de facturas',
        'collections' => 'Consulta de cobranzas',
        'payments' => 'Consulta de pagos',
        'bank_movements' => 'Consulta de bancos',
    ];
@endphp

<div class="space-y-4" x-data="{ connector: @js($selected) }">
    <div>
        <x-input-label for="name" value="Nombre" />
        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $current->name ?? '')" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="connector" value="Conector" />
        <select id="connector" name="connector" x-model="connector" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
            @foreach ($connectors as $key)
                <option value="{{ $key }}" @selected($selected === $key)>{{ $key }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('connector')" class="mt-2" />
    </div>

    <div x-show="connector === 'labit'" class="space-y-4">
        <div>
            <x-input-label for="base_url" value="URL de Labit" />
            <x-text-input id="base_url" name="base_url" type="url" class="mt-1 block w-full" :value="old('base_url', $config['base_url'] ?? '')" />
            <x-input-error :messages="$errors->get('base_url')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="api_key" value="API key" />
            <x-text-input id="api_key" name="api_key" type="password" autocomplete="new-password" class="mt-1 block w-full" />
            @if (! empty($config['api_key']))
                <p class="mt-2 text-sm text-gray-500">Hay una clave guardada.</p>
            @endif
            <x-input-error :messages="$errors->get('api_key')" class="mt-2" />
        </div>
    </div>

    <div x-show="connector === 'tango' || connector === 'bejerman'" class="space-y-4">
        <p class="text-sm text-gray-600">Solo lectura. Un SELECT por dominio, con :from y :to. No se escribe en la base del cliente.</p>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="host" value="Host" />
                <x-text-input id="host" name="host" class="mt-1 block w-full" :value="old('host', $config['host'] ?? '')" />
                <x-input-error :messages="$errors->get('host')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="port" value="Puerto" />
                <x-text-input id="port" name="port" type="number" class="mt-1 block w-full" :value="old('port', $config['port'] ?? 1433)" />
                <x-input-error :messages="$errors->get('port')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="database" value="Base" />
                <x-text-input id="database" name="database" class="mt-1 block w-full" :value="old('database', $config['database'] ?? '')" />
                <x-input-error :messages="$errors->get('database')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="username" value="Usuario" />
                <x-text-input id="username" name="username" class="mt-1 block w-full" :value="old('username', $config['username'] ?? '')" />
                <x-input-error :messages="$errors->get('username')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="password" value="Contraseña" />
            <x-text-input id="password" name="password" type="password" autocomplete="new-password" class="mt-1 block w-full" />
            @if (! empty($config['password']))
                <p class="mt-2 text-sm text-gray-500">Hay una contraseña guardada.</p>
            @endif
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        @foreach ($queryLabels as $domain => $label)
            <div>
                <x-input-label :for="'query_'.$domain" :value="$label" />
                <textarea id="query_{{ $domain }}" name="queries[{{ $domain }}]" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
                @if (! empty($config['queries'][$domain]))
                    <p class="mt-2 text-sm text-gray-500">Hay una consulta guardada.</p>
                @endif
                <x-input-error :messages="$errors->get('queries.'.$domain)" class="mt-2" />
            </div>
        @endforeach
    </div>

    <div class="flex items-center gap-2">
        <input id="is_active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm"
            @checked($errors->any() ? (bool) old('is_active') : ($current->is_active ?? true))>
        <x-input-label for="is_active" value="Activa" />
    </div>
</div>
