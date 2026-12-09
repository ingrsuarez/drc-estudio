<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\ClientConnection;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\FactInvoice;
use App\Models\FactTaxObligation;
use App\Models\User;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_owner_creates_an_agent_and_the_token_is_shown_once(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        $this->actingAs($this->owner())
            ->post(route('admin.agents.store'), [
                'name' => 'Agente A',
                'email' => 'agente-a@demo.test',
                'password' => 'password',
                'client_id' => $client->id,
                'permissions' => ['dashboard.financiero.view'],
            ])
            ->assertRedirect(route('admin.agents.index'))
            ->assertSessionHas('agent_token');

        $token = session('agent_token');

        $this->get(route('admin.agents.index'))
            ->assertOk()
            ->assertSee($token)
            ->assertSee('agente-a@demo.test');

        $this->get(route('admin.agents.index'))
            ->assertOk()
            ->assertDontSee($token);

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('email', 'agente-a@demo.test')
            ->assertJsonPath('client_id', $client->id)
            ->assertJsonPath('permissions.0', 'dashboard.financiero.view')
            ->assertJsonMissingPath('password');
    }

    public function test_dashboard_json_uses_saved_filters_and_ignores_the_query_string(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Ventas', 'financiero', [
            'filters' => ['counterparty' => 'Acme SA'],
        ]);
        $this->invoice($client, 'a1', 864.25, 'Acme SA');
        $this->invoice($client, 'a2', 975.75, 'Otra SA');
        $token = $this->agentToken($client, ['dashboard.financiero.view']);

        $this->withToken($token)
            ->getJson('/api/v1/dashboards/'.$dashboard->id.'?counterparty=Otra%20SA&from=2000-01-01&to=2000-01-31')
            ->assertOk()
            ->assertJsonPath('filters.counterparty', 'Acme SA')
            ->assertJsonPath('widgets.0.value', 864.25)
            ->assertDontSee('975.75');
    }

    public function test_missing_permission_hides_the_dashboard(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $tax = $this->dashboard($client, 'Impuestos secretos', 'impuestos');
        $token = $this->agentToken($client, ['dashboard.financiero.view']);

        $this->withToken($token)
            ->getJson('/api/v1/clients/'.$client->id.'/dashboards')
            ->assertOk()
            ->assertDontSee('Impuestos secretos');

        $this->withToken($token)
            ->getJson('/api/v1/dashboards/'.$tax->id)
            ->assertForbidden();
    }

    public function test_client_agent_cannot_read_another_client(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $own = $this->dashboard($owner, 'Ventas A', 'financiero');
        $foreign = $this->dashboard($other, 'Secreto de B', 'financiero');
        $this->invoice($owner, 'a1', 10, 'Acme');
        $this->invoice($other, 'b1', 321.5, 'Ajeno');
        $token = $this->agentToken($owner, ['dashboard.financiero.view']);

        $this->withToken($token)
            ->getJson('/api/v1/clients/'.$other->id.'/dashboards')
            ->assertNotFound();

        $this->withToken($token)
            ->getJson('/api/v1/dashboards/'.$foreign->id)
            ->assertForbidden();

        $this->withToken($token)
            ->getJson('/api/v1/dashboards/'.$own->id)
            ->assertOk()
            ->assertDontSee('Secreto de B')
            ->assertDontSee('321.5');
    }

    public function test_studio_agent_reads_financiero_for_every_client_and_not_taxes(): void
    {
        $first = $this->client('Cliente A', 'cliente-a');
        $second = $this->client('Cliente B', 'cliente-b');
        $sales = $this->dashboard($first, 'Ventas A', 'financiero');
        $otherSales = $this->dashboard($second, 'Ventas B', 'financiero');
        $tax = $this->dashboard($first, 'Impuestos A', 'impuestos');
        $this->invoice($first, 'a1', 10, 'Acme');
        $this->invoice($second, 'b1', 20, 'Beta');
        FactTaxObligation::query()->create([
            'client_id' => $first->id,
            'source' => 'labit',
            'external_id' => 'tax-1',
            'tax_code' => 'IVA',
            'period' => now()->format('Y-m'),
            'due_on' => now()->toDateString(),
            'amount' => 333.33,
            'status' => 'pendiente',
        ]);
        $token = $this->agentToken(null, ['dashboard.financiero.view']);

        $this->withToken($token)
            ->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'cliente-a'])
            ->assertJsonFragment(['slug' => 'cliente-b']);

        $this->withToken($token)
            ->getJson('/api/v1/dashboards/'.$sales->id)
            ->assertOk()
            ->assertJsonPath('widgets.0.value', 10)
            ->assertDontSee('333.33');
        $this->withToken($token)->getJson('/api/v1/dashboards/'.$otherSales->id)->assertOk()->assertJsonPath('widgets.0.value', 20);
        $this->withToken($token)
            ->getJson('/api/v1/dashboards/'.$tax->id)
            ->assertForbidden()
            ->assertDontSee('333.33');

        $agent = User::query()->where('email', 'agente@demo.test')->firstOrFail();
        $this->actingAs($agent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Acceso de agente')
            ->assertDontSee('Panel del estudio');
    }

    public function test_a_new_token_replaces_the_previous_one(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $first = $this->agentToken($client, ['dashboard.financiero.view']);
        $agent = User::query()->where('email', 'agente@demo.test')->firstOrFail();

        $this->actingAs($this->owner())
            ->post(route('admin.agents.token', $agent))
            ->assertRedirect(route('admin.agents.index'));

        $second = session('agent_token');

        $this->withToken($first)->getJson('/api/v1/me')->assertUnauthorized();
        $this->withToken($second)->getJson('/api/v1/me')->assertOk();
    }

    public function test_inactive_agent_is_unauthorized(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $token = $this->agentToken($client, ['dashboard.financiero.view']);
        User::query()->where('email', 'agente@demo.test')->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_the_session_cookie_does_not_open_the_api(): void
    {
        $this->actingAs($this->owner())
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_only_the_owner_can_create_agents(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $payload = [
            'name' => 'Intruso',
            'email' => 'intruso@demo.test',
            'password' => 'password',
            'client_id' => $client->id,
            'permissions' => ['dashboard.financiero.view'],
        ];

        $analyst = User::factory()->create(['client_id' => null]);
        $analyst->assignRole('analyst');
        $this->actingAs($analyst)->post(route('admin.agents.store'), $payload)->assertForbidden();

        $clientUser = User::factory()->create(['client_id' => $client->id]);
        $clientUser->assignRole('client_admin');
        $this->actingAs($clientUser)->post(route('admin.agents.store'), $payload)->assertForbidden();
    }

    public function test_dashboard_json_does_not_include_the_connection_secret(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Ventas', 'financiero');
        ClientConnection::query()->create([
            'client_id' => $client->id,
            'connector' => 'labit',
            'name' => 'Labit',
            'config' => ['base_url' => 'http://erp.test', 'api_key' => 'llave-super-secreta'],
            'is_active' => true,
        ]);
        $token = $this->agentToken($client, ['dashboard.financiero.view']);

        $this->withToken($token)
            ->getJson('/api/v1/dashboards/'.$dashboard->id)
            ->assertOk()
            ->assertDontSee('llave-super-secreta')
            ->assertDontSee('api_key');
    }

    private function owner(): User
    {
        $user = User::factory()->create(['client_id' => null]);
        $user->assignRole('super_admin');

        return $user;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function agentToken(?Client $client, array $permissions): string
    {
        $this->actingAs($this->owner())
            ->post(route('admin.agents.store'), [
                'name' => 'Agente',
                'email' => 'agente@demo.test',
                'password' => 'password',
                'client_id' => $client?->id,
                'permissions' => $permissions,
            ])
            ->assertRedirect();

        return (string) session('agent_token');
    }

    private function client(string $name, string $slug): Client
    {
        return Client::query()->create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function dashboard(Client $client, string $title, string $code, array $extra = []): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', $code)->firstOrFail();

        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => $title,
            'layout' => array_merge([
                'period' => ['preset' => 'current_month', 'from' => null, 'to' => null],
                'widgets' => $code === 'financiero' ? ['sales_total'] : ['tax_due_total'],
            ], $extra),
            'is_active' => true,
        ]);

        ClientDashboardEntitlement::query()->create([
            'client_id' => $client->id,
            'client_dashboard_id' => $dashboard->id,
            'is_active' => true,
            'starts_on' => now()->toDateString(),
        ]);

        return $dashboard;
    }

    private function invoice(Client $client, string $externalId, float $total, string $name): void
    {
        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => $externalId,
            'issued_on' => now()->toDateString(),
            'total' => $total,
            'counterparty_name' => $name,
            'status' => 'emitida',
        ]);
    }
}
