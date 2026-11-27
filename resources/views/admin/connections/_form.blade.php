@php
    $current = $connection ?? null;
    $config = $current->config ?? [];
@endphp

<div>
    <x-input-label for="name" value="Nombre" />
    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $current->name ?? '')" required />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="connector" value="Conector" />
    <select id="connector" name="connector" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
        @foreach ($connectors as $key)
            <option value="{{ $key }}" @selected(old('connector', $current->connector ?? '') === $key)>{{ $key }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('connector')" class="mt-2" />
</div>

<div>
    <x-input-label for="base_url" value="URL de Labit" />
    <x-text-input id="base_url" name="base_url" type="url" class="mt-1 block w-full" :value="old('base_url', $config['base_url'] ?? '')" required />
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

<div class="flex items-center gap-2">
    <input id="is_active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm"
        @checked($errors->any() ? (bool) old('is_active') : ($current->is_active ?? true))>
    <x-input-label for="is_active" value="Activa" />
</div>
