<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\FactPayment;
use Illuminate\View\View;

class ClientWarehouseController extends Controller
{
    public function __invoke(Client $client): View
    {
        return view('admin.clients.warehouse', [
            'client' => $client,
            'invoices' => FactInvoice::query()
                ->where('client_id', $client->id)
                ->orderByDesc('issued_on')
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'issued_on', 'total', 'counterparty_name']),
            'collections' => FactCollection::query()
                ->where('client_id', $client->id)
                ->orderByDesc('collected_on')
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'collected_on', 'amount', 'counterparty_name']),
            'payments' => FactPayment::query()
                ->where('client_id', $client->id)
                ->orderByDesc('paid_on')
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'paid_on', 'amount', 'counterparty_name']),
            'bankMovements' => FactBankMovement::query()
                ->where('client_id', $client->id)
                ->orderByDesc('moved_on')
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'moved_on', 'account_name', 'debit', 'credit']),
        ]);
    }
}
