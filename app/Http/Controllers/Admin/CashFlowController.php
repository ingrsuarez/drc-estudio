<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashFlowEntry;
use App\Models\Client;
use App\Models\ClientDashboard;
use App\Services\CashFlowForecast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashFlowController extends Controller
{
    public function update(Request $request, Client $client, ClientDashboard $dashboard, CashFlowForecast $forecast): RedirectResponse
    {
        $dashboard->load('definition');
        abort_unless($dashboard->definition->code === 'caja', 404);

        $weeks = $request->input('weeks', []);

        if (is_array($weeks)) {
            foreach ($weeks as $index => $week) {
                if (! is_array($week)) {
                    continue;
                }

                $weeks[$index]['expected_in'] = ($week['expected_in'] ?? '') === '' ? '0' : $week['expected_in'];
                $weeks[$index]['expected_out'] = ($week['expected_out'] ?? '') === '' ? '0' : $week['expected_out'];
            }

            $request->merge(['weeks' => $weeks]);
        }

        $data = $request->validate([
            'weeks' => ['required', 'array', 'size:13'],
            'weeks.*.week_start' => ['required', 'date'],
            'weeks.*.expected_in' => ['required', 'numeric', 'min:0'],
            'weeks.*.expected_out' => ['required', 'numeric', 'min:0'],
        ]);

        $allowed = collect(range(0, 12))
            ->map(fn (int $week) => $forecast->currentMonday()->copy()->addWeeks($week)->toDateString());

        foreach ($data['weeks'] as $week) {
            $start = (string) $week['week_start'];

            if (! $allowed->contains($start)) {
                throw ValidationException::withMessages([
                    'weeks' => 'La semana '.$start.' no entra en las 13 próximas.',
                ]);
            }
        }

        DB::transaction(function () use ($client, $data): void {
            foreach ($data['weeks'] as $week) {
                CashFlowEntry::query()->updateOrCreate(
                    [
                        'client_id' => $client->id,
                        'week_start' => $week['week_start'],
                    ],
                    [
                        'expected_in' => $week['expected_in'],
                        'expected_out' => $week['expected_out'],
                    ],
                );
            }
        });

        return back()->with('status', 'Caja actualizada.');
    }
}
