<div>
    <x-input-label for="name" value="Nombre" />
    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $client->name ?? '')" required />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="cuit" value="CUIT" />
    <x-text-input id="cuit" name="cuit" class="mt-1 block w-full" :value="old('cuit', $client->cuit ?? '')" />
    <x-input-error :messages="$errors->get('cuit')" class="mt-2" />
</div>

<div>
    <x-input-label for="status" value="Estado" />
    <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        @foreach (['active' => 'Activo', 'suspended' => 'Suspendido'] as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $client->status ?? 'active') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>

<div>
    <x-input-label for="notes" value="Notas" />
    <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('notes', $client->notes ?? '') }}</textarea>
</div>
