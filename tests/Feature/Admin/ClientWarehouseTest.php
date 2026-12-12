<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\FactInvoice;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientWarehouseTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'llave-super-secreta';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_owner_sees_an_invoice_only_on_its_client(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $this->invoice($client, '864.25');

        $this->actingAs($this->studio())
            ->get(route('admin.clients.warehouse', $client))
            ->assertOk()
            ->assertSee('$ 864,25')
            ->assertSee('Facturas');

        $this->actingAs($this->studio())
            ->get(route('admin.clients.warehouse', $other))
            ->assertOk()
            ->assertDontSee('$ 864,25');
    }

    public function test_response_hides_the_api_key_and_the_payload(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        $client->connections()->create([
            'connector' => 'labit',
            'name' => 'Labit',
            'is_active' => true,
            'status' => 'idle',
            'config' => [
                'base_url' => 'https://labit.example',
                'api_key' => self::API_KEY,
            ],
        ]);

        $this->invoice($client, '864.25', [self::API_KEY => 'solo-en-payload']);

        $this->actingAs($this->studio())
            ->get(route('admin.clients.warehouse', $client))
            ->assertOk()
            ->assertSee('$ 864,25')
            ->assertDontSee(self::API_KEY)
            ->assertDontSee('solo-en-payload');
    }

    public function test_client_admin_cannot_open_the_screen(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        foreach (['client_admin', 'client_viewer', 'agent'] as $role) {
            $user = User::factory()->create(['client_id' => $client->id]);
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('admin.clients.warehouse', $client))
                ->assertForbidden();
        }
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

    /**
     * @param  array<string, mixed>  $payload
     */
    private function invoice(Client $client, string $total, array $payload = []): FactInvoice
    {
        return FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'fac-'.$client->id,
            'issued_on' => '2026-12-01',
            'total' => $total,
            'currency' => 'ARS',
            'payload' => $payload,
        ]);
    }
}
