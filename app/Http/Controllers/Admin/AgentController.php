<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use App\Services\AgentAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AgentController extends Controller
{
    public function index(): View
    {
        return view('admin.agents.index', [
            'agents' => User::role('agent')->with(['client', 'permissions'])->orderBy('name')->get(),
            'clients' => Client::query()->where('status', 'active')->orderBy('name')->get(),
            'permissions' => AgentAccess::LABELS,
            'token' => session('agent_token'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(AgentAccess::PERMISSIONS)],
        ]);

        $agent = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'client_id' => $data['client_id'] ?? null,
            'is_active' => true,
        ]);
        $agent->assignRole('agent');
        $agent->syncPermissions($data['permissions'] ?? []);

        return redirect()
            ->route('admin.agents.index')
            ->with('agent_token', $agent->createToken('agent')->plainTextToken)
            ->with('status', 'Agente creado. El token se muestra una sola vez.');
    }

    public function token(User $agent): RedirectResponse
    {
        abort_unless($agent->hasRole('agent'), 404);

        $agent->tokens()->delete();

        return redirect()
            ->route('admin.agents.index')
            ->with('agent_token', $agent->createToken('agent')->plainTextToken)
            ->with('status', 'Token nuevo. El anterior dejó de servir.');
    }
}
