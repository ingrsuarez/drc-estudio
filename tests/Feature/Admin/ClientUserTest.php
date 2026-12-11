<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\User;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_owner_creates_a_viewer_on_one_client_only(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');

        $this->actingAs($this->studio())
            ->post(route('admin.clients.users.store', $client), [
                'name' => 'Lector A',
                'email' => 'lector@a.test',
                'password' => 'secreto-no-listar',
                'role' => 'client_viewer',
            ])
            ->assertRedirect(route('admin.clients.users.index', $client));

        $user = User::query()->where('email', 'lector@a.test')->firstOrFail();

        $this->assertSame($client->id, $user->client_id);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('client_viewer'));
        $this->assertFalse($user->hasRole('client_admin'));
        $this->assertTrue(Hash::check('secreto-no-listar', $user->password));

        $this->actingAs($this->studio())
            ->get(route('admin.clients.users.index', $client))
            ->assertOk()
            ->assertSee('lector@a.test')
            ->assertSee('Lectura')
            ->assertDontSee('secreto-no-listar');

        $this->actingAs($this->studio())
            ->get(route('admin.clients.users.index', $other))
            ->assertOk()
            ->assertDontSee('lector@a.test');
    }

    public function test_created_viewer_sees_only_their_client_dashboard(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $this->openDashboard($client, 'Ventas A');
        $foreign = $this->openDashboard($other, 'Ventas B');

        $this->actingAs($this->studio())
            ->post(route('admin.clients.users.store', $client), [
                'name' => 'Lector A',
                'email' => 'lector@a.test',
                'password' => 'secreto-no-listar',
                'role' => 'client_viewer',
            ])
            ->assertRedirect();

        $user = User::query()->where('email', 'lector@a.test')->firstOrFail();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ventas A')
            ->assertDontSee('Ventas B');

        $this->actingAs($user)
            ->get(route('dashboards.show', $foreign))
            ->assertForbidden();
    }

    public function test_client_users_cannot_open_or_submit_the_screen(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        foreach (['client_admin', 'client_viewer'] as $role) {
            $user = User::factory()->create(['client_id' => $client->id]);
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('admin.clients.users.index', $client))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.clients.users.store', $client), [
                    'name' => 'Intruso',
                    'email' => 'intruso@a.test',
                    'password' => 'secreto-no-listar',
                    'role' => 'client_viewer',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'intruso@a.test']);
    }

    public function test_other_roles_are_rejected(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        foreach (['super_admin', 'analyst', 'agent'] as $role) {
            $this->actingAs($this->studio())
                ->from(route('admin.clients.users.index', $client))
                ->post(route('admin.clients.users.store', $client), [
                    'name' => 'Mal rol',
                    'email' => 'mal-rol@a.test',
                    'password' => 'secreto-no-listar',
                    'role' => $role,
                ])
                ->assertRedirect(route('admin.clients.users.index', $client))
                ->assertSessionHasErrors('role');
        }

        $this->assertDatabaseMissing('users', ['email' => 'mal-rol@a.test']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        User::factory()->create(['email' => 'ya@existe.test']);

        $this->actingAs($this->studio())
            ->from(route('admin.clients.users.index', $client))
            ->post(route('admin.clients.users.store', $client), [
                'name' => 'Repetido',
                'email' => 'ya@existe.test',
                'password' => 'secreto-no-listar',
                'role' => 'client_admin',
            ])
            ->assertRedirect(route('admin.clients.users.index', $client))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::query()->where('email', 'ya@existe.test')->count());
    }

    private function studio(): User
    {
        $user = User::factory()->create(['client_id' => null]);
        $user->assignRole('super_admin');

        return $user;
    }

    private function client(string $name, string $slug): Client
    {
        return Client::query()->create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function openDashboard(Client $client, string $title): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', 'financiero')->firstOrFail();

        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => $title,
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
}
