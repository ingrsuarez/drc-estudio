<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\TaxDueDate;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TaxDueCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isClientUser()) {
            return view('tax-dues.index', $this->present($user->client, false));
        }

        if (! $user->hasAnyRole(['super_admin', 'analyst'])) {
            abort(403);
        }

        $client = $request->filled('client')
            ? Client::query()->findOrFail($request->integer('client'))
            : null;

        return view('tax-dues.index', $this->present($client, true));
    }

    /**
     * @return array{picker: bool, clients: Collection<int, Client>, selected: ?Client, missingCuit: bool, dates: Collection<int, TaxDueDate>}
     */
    private function present(?Client $client, bool $picker): array
    {
        $ending = $client?->cuitEnding();

        return [
            'picker' => $picker,
            'clients' => $picker ? Client::query()->orderBy('name')->get() : collect(),
            'selected' => $client,
            'missingCuit' => $client !== null && $ending === null,
            'dates' => $ending === null ? collect() : TaxDueDate::upcomingForEnding($ending),
        ];
    }
}
