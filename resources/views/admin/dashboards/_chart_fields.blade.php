@php
    $measures = $layout->chartMeasures($dashboard->definition->code);
    $current = $chart ?? ['title' => '', 'type' => 'bar', 'measure' => array_key_first($measures), 'category' => null];
@endphp

<div>
    <x-input-label value="Nombre" />
    <x-text-input name="title" class="mt-1 block w-full" :value="$chart ? $current['title'] : old('title')" required />
</div>

<div class="grid md:grid-cols-3 gap-4">
    <div>
        <x-input-label value="Tipo" />
        <select name="type" class="mt-1 block w-full rounded-md border-gray-300" required>
            @foreach (\App\Services\DashboardLayout::CHART_TYPES as $type => $label)
                <option value="{{ $type }}" @selected($current['type'] === $type)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label value="Medida" />
        <select name="measure" class="chart-measure mt-1 block w-full rounded-md border-gray-300" required>
            @foreach ($measures as $key => $measure)
                <option value="{{ $key }}" data-categories='@json($measure['categories'])' @selected($current['measure'] === $key)>{{ $measure['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <x-input-label value="Categoría" />
        <select name="category" class="chart-category mt-1 block w-full rounded-md border-gray-300" data-selected="{{ $current['category'] }}" required></select>
    </div>
</div>
