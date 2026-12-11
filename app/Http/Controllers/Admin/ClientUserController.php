<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ClientUserController extends Controller
{
    public function index(Client $client): View
    {
        return view('admin.clients.users', [
            'client' => $client,
            'users' => $client->users()->with('roles')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'role' => ['required', 'string', Rule::in(['client_admin', 'client_viewer'])],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'client_id' => $client->id,
            'is_active' => true,
        ]);
        $user->assignRole($data['role']);

        return redirect()
            ->route('admin.clients.users.index', $client)
            ->with('status', 'Usuario creado.');
    }
}
