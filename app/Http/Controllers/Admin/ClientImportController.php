<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\CsvWarehouseImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientImportController extends Controller
{
    public function index(Client $client): View
    {
        return view('admin.clients.imports', [
            'client' => $client,
        ]);
    }

    public function store(Request $request, Client $client, CsvWarehouseImport $import): RedirectResponse
    {
        $data = $request->validate([
            'domain' => ['required', 'string', Rule::in(['invoices', 'collections', 'payments', 'bank_movements'])],
            'file' => ['required', 'file', 'max:2048'],
        ]);

        $contents = file_get_contents($request->file('file')->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages([
                'file' => 'No se pudo leer el archivo.',
            ]);
        }

        $count = $import->import($client, $data['domain'], $contents);

        return redirect()
            ->route('admin.clients.warehouse', $client)
            ->with('status', 'Se importaron '.$count.' filas.');
    }
}
