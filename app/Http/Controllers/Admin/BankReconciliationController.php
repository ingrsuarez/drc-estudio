<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankReconciliation;
use App\Models\Client;
use App\Services\BankReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BankReconciliationController extends Controller
{
    public function index(Request $request, Client $client, BankReconciliationService $service): View
    {
        $month = $service->month($request->query('month'));

        return view('admin.clients.reconciliation', [
            'client' => $client,
            ...$service->screen($client, $month),
        ]);
    }

    public function store(Request $request, Client $client, BankReconciliationService $service): RedirectResponse
    {
        $data = $request->validate([
            'fact_bank_movement_id' => ['required', 'integer'],
            'match_type' => ['required', 'string', Rule::in([
                BankReconciliation::TYPE_COLLECTION,
                BankReconciliation::TYPE_PAYMENT,
            ])],
            'match_id' => ['required', 'integer'],
            'month' => ['nullable', 'string'],
        ]);

        $service->reconcile(
            $client,
            (int) $data['fact_bank_movement_id'],
            $data['match_type'],
            (int) $data['match_id'],
        );

        return redirect()
            ->route('admin.clients.reconciliation', [
                'client' => $client,
                'month' => $service->month($data['month'] ?? null),
            ])
            ->with('status', 'Movimiento conciliado.');
    }

    public function destroy(Request $request, Client $client, BankReconciliation $reconciliation, BankReconciliationService $service): RedirectResponse
    {
        $service->undo($client, $reconciliation);

        return redirect()
            ->route('admin.clients.reconciliation', [
                'client' => $client,
                'month' => $service->month($request->query('month')),
            ])
            ->with('status', 'Conciliación deshecha.');
    }
}
