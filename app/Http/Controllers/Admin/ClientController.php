<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(): View
    {
        $clients = Client::query()->orderBy('name')->paginate(20);

        return view('admin.clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('admin.clients.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'cuit' => ['nullable', 'string', 'max:13'],
            'status' => ['required', 'in:active,suspended'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(4));

        Client::create($data);

        return redirect()->route('admin.clients.index')->with('status', 'Cliente creado.');
    }

    public function edit(Client $client): View
    {
        return view('admin.clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'cuit' => ['nullable', 'string', 'max:13'],
            'status' => ['required', 'in:active,suspended'],
            'notes' => ['nullable', 'string'],
        ]);

        $client->update($data);

        return redirect()->route('admin.clients.index')->with('status', 'Cliente actualizado.');
    }
}
