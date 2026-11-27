<?php

namespace Tests\Feature\Admin;

use App\Jobs\SyncClientConnectionJob;
use App\Models\Client;
use App\Models\ClientConnection;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ClientConnectionTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'llave-super-secreta-xyz';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_studio_creates_edits_and_deactivates_a_connection(): void
    {
        $client = $this->client();

        $this->actingAs($this->studio())
            ->post(route('admin.connections.store', $client), $this->payload())
            ->assertRedirect(route('admin.connections.index', $client));

        $connection = ClientConnection::firstOrFail();
        $this->assertSame(self::API_KEY, $connection->config['api_key']);
        $this->assertSame('https://labit.example', $connection->config['base_url']);
        $this->assertStringNotContainsString(self::API_KEY, (string) DB::table('client_connections')->value('config'));

        $this->actingAs($this->studio())
            ->put(route('admin.connections.update', [$client, $connection]), [
                'name' => 'Labit casa central',
                'connector' => 'labit',
                'base_url' => 'https://labit.example/app/',
                'api_key' => '',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.connections.index', $client));

        $connection->refresh();
        $this->assertSame('Labit casa central', $connection->name);
        $this->assertFalse($connection->is_active);
        $this->assertSame(self::API_KEY, $connection->config['api_key']);
        $this->assertSame('https://labit.example/app', $connection->config['base_url']);
    }

    public function test_client_user_cannot_open_connections(): void
    {
        $client = $this->client();
        $user = User::factory()->create(['client_id' => $client->id]);
        $user->assignRole('client_admin');

        $this->actingAs($user)
            ->get(route('admin.connections.index', $client))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.connections.create', $client))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $client = $this->client();

        $this->get(route('admin.connections.index', $client))
            ->assertRedirect(route('login'));
    }

    public function test_connection_of_another_client_is_not_found(): void
    {
        $owner = $this->client();
        $other = Client::create([
            'name' => 'Otra SA',
            'slug' => 'otra-sa',
            'status' => 'active',
        ]);
        $connection = $this->connection($owner);

        $this->actingAs($this->studio())
            ->get(route('admin.connections.edit', [$other, $connection]))
            ->assertNotFound();
    }

    public function test_pages_do_not_render_the_api_key(): void
    {
        $client = $this->client();
        $connection = $this->connection($client);

        $this->actingAs($this->studio())
            ->get(route('admin.connections.index', $client))
            ->assertOk()
            ->assertDontSee(self::API_KEY);

        $this->actingAs($this->studio())
            ->get(route('admin.connections.edit', [$client, $connection]))
            ->assertOk()
            ->assertDontSee(self::API_KEY)
            ->assertSee('Hay una clave guardada.');
    }

    public function test_probe_marks_ok_on_404_without_sync_timestamp(): void
    {
        $client = $this->client();
        $connection = $this->connection($client);

        Http::fake(['*' => Http::response('', 404)]);

        $this->actingAs($this->studio())
            ->post(route('admin.connections.test', [$client, $connection]))
            ->assertRedirect(route('admin.connections.index', $client));

        $connection->refresh();
        $this->assertSame('ok', $connection->status);
        $this->assertNull($connection->last_synced_at);
    }

    public function test_probe_marks_error_on_500_without_sync_timestamp(): void
    {
        $client = $this->client();
        $connection = $this->connection($client);

        Http::fake(['*' => Http::response('fallo', 500)]);

        $this->actingAs($this->studio())
            ->post(route('admin.connections.test', [$client, $connection]))
            ->assertRedirect(route('admin.connections.index', $client));

        $connection->refresh();
        $this->assertSame('error', $connection->status);
        $this->assertNull($connection->last_synced_at);
        $this->assertStringNotContainsString(self::API_KEY, (string) $connection->last_error);
    }

    public function test_sync_is_queued_only_when_the_connection_is_active(): void
    {
        Queue::fake();
        $client = $this->client();
        $connection = $this->connection($client);

        $this->actingAs($this->studio())
            ->post(route('admin.connections.sync', [$client, $connection]))
            ->assertRedirect(route('admin.connections.index', $client));

        Queue::assertPushed(SyncClientConnectionJob::class, function (SyncClientConnectionJob $job) use ($connection) {
            return $job->connectionId === $connection->id;
        });

        $connection->update(['is_active' => false]);

        $this->actingAs($this->studio())
            ->post(route('admin.connections.sync', [$client, $connection]))
            ->assertRedirect(route('admin.connections.index', $client));

        Queue::assertPushed(SyncClientConnectionJob::class, 1);
    }

    public function test_duplicate_name_and_connector_fails_validation(): void
    {
        $client = $this->client();
        $this->connection($client);

        $this->actingAs($this->studio())
            ->from(route('admin.connections.create', $client))
            ->post(route('admin.connections.store', $client), $this->payload())
            ->assertRedirect(route('admin.connections.create', $client))
            ->assertSessionHasErrors('name');
    }

    private function studio(): User
    {
        $user = User::factory()->create(['client_id' => null]);
        $user->assignRole('super_admin');

        return $user;
    }

    private function client(): Client
    {
        return Client::create([
            'name' => 'Cliente Demo SA',
            'slug' => 'demo-sa',
            'status' => 'active',
        ]);
    }

    private function connection(Client $client): ClientConnection
    {
        return $client->connections()->create([
            'connector' => 'labit',
            'name' => 'Labit principal',
            'is_active' => true,
            'status' => 'idle',
            'config' => [
                'base_url' => 'https://labit.example',
                'api_key' => self::API_KEY,
            ],
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function payload(): array
    {
        return [
            'name' => 'Labit principal',
            'connector' => 'labit',
            'base_url' => 'https://labit.example/',
            'api_key' => self::API_KEY,
            'is_active' => '1',
        ];
    }
}
