<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientDashboard;
use App\Services\DashboardLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DashboardChartController extends Controller
{
    public function store(Request $request, Client $client, ClientDashboard $dashboard, DashboardLayout $layout): RedirectResponse
    {
        $dashboard->load('definition');
        $data = $this->validateChart($request, $dashboard, $layout);
        $charts = $this->charts($dashboard);

        if (count($charts) >= 6) {
            throw ValidationException::withMessages([
                'title' => 'Un tablero admite hasta seis gráficos.',
            ])->errorBag('chart');
        }

        $charts[] = [
            'id' => (string) Str::uuid(),
            'title' => $data['title'],
            'type' => $data['type'],
            'measure' => $data['measure'],
            'category' => $data['category'],
        ];

        $this->save($dashboard, $charts);

        return back()->with('status', 'Gráfico agregado.');
    }

    public function update(Request $request, Client $client, ClientDashboard $dashboard, string $chart, DashboardLayout $layout): RedirectResponse
    {
        $dashboard->load('definition');
        $data = $this->validateChart($request, $dashboard, $layout);
        $charts = $this->charts($dashboard);
        $index = $this->indexOf($charts, $chart);

        $charts[$index] = [
            'id' => $charts[$index]['id'],
            'title' => $data['title'],
            'type' => $data['type'],
            'measure' => $data['measure'],
            'category' => $data['category'],
        ];

        $this->save($dashboard, $charts);

        return back()->with('status', 'Gráfico actualizado.');
    }

    public function destroy(Client $client, ClientDashboard $dashboard, string $chart): RedirectResponse
    {
        $charts = $this->charts($dashboard);
        $index = $this->indexOf($charts, $chart);
        unset($charts[$index]);
        $this->save($dashboard, $charts);

        return back()->with('status', 'Gráfico quitado.');
    }

    /**
     * @return array{title: string, type: string, measure: string, category: string}
     */
    private function validateChart(Request $request, ClientDashboard $dashboard, DashboardLayout $layout): array
    {
        $measures = $layout->chartMeasures($dashboard->definition->code);

        $validator = validator($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(DashboardLayout::CHART_TYPES))],
            'measure' => ['required', Rule::in(array_keys($measures))],
            'category' => ['required', 'string'],
        ]);

        $validator->after(function ($validator) use ($request, $measures) {
            $allowed = array_keys($measures[$request->input('measure')]['categories'] ?? []);

            if (! in_array($request->input('category'), $allowed, true)) {
                $validator->errors()->add('category', 'Esa categoría no corresponde a la medida.');
            }
        });

        if ($validator->fails()) {
            throw (new ValidationException($validator))->errorBag('chart');
        }

        /** @var array{title: string, type: string, measure: string, category: string} $data */
        $data = $validator->validated();

        return $data;
    }

    /**
     * @return list<array<string, string>>
     */
    private function charts(ClientDashboard $dashboard): array
    {
        $charts = $dashboard->layout['charts'] ?? [];

        return is_array($charts) ? array_values($charts) : [];
    }

    /**
     * @param  list<array<string, string>>  $charts
     */
    private function indexOf(array $charts, string $chart): int
    {
        foreach ($charts as $index => $item) {
            if (($item['id'] ?? null) === $chart) {
                return $index;
            }
        }

        abort(404);
    }

    /**
     * @param  list<array<string, string>>  $charts
     */
    private function save(ClientDashboard $dashboard, array $charts): void
    {
        $stored = $dashboard->layout ?? [];
        $stored['charts'] = array_values($charts);

        if (is_array($stored['order'] ?? null)) {
            $service = app(DashboardLayout::class);
            $allowed = array_map(
                fn (string $key): string => 'widget:'.$key,
                $service->selectedKeys($dashboard),
            );

            foreach ($stored['charts'] as $chart) {
                if (is_array($chart) && is_string($chart['id'] ?? null) && $chart['id'] !== '') {
                    $allowed[] = 'chart:'.$chart['id'];
                }
            }

            $stored['order'] = $service->alignOrder($stored['order'], $allowed);
        }

        $dashboard->update(['layout' => $stored]);
    }
}
