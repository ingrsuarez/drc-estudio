<?php

namespace Tests\Feature\Warehouse;

use App\Connectors\ConnectorManager;
use App\Connectors\Tango\TangoDatabase;
use App\Connectors\Tango\TangoQuery;
use App\Connectors\Tango\TangoRowMapper;
use App\Jobs\SyncClientConnectionJob;
use App\Models\Client;
use App\Models\ClientConnection;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\FactInvoice;
use App\Models\User;
use App\Services\WarehouseWriter;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class TangoReadOnlySyncTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'clave-tango-secreta';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_a_select_is_accepted_and_an_insert_or_semicolon_is_rejected(): void
    {
        $select = 'SELECT id AS external_id, fecha AS issued_on, importe AS total FROM comprobantes WHERE fecha >= :from AND fecha <= :to';

        $this->assertTrue(TangoQuery::allows($select));
        $this->assertFalse(TangoQuery::allows('INSERT INTO facturas (external_id) VALUES (1)'));
        $this->assertFalse(TangoQuery::allows($select.'; DROP TABLE facturas'));

        $client = $this->client('Cliente A', 'cliente-a');

        $this->actingAs($this->studio())
            ->from(route('admin.connections.create', $client))
            ->post(route('admin.connections.store', $client), $this->tangoPayload($client, [
                'queries' => ['invoices' => 'INSERT INTO facturas (external_id) VALUES (1)'],
            ]))
            ->assertRedirect(route('admin.connections.create', $client))
            ->assertSessionHasErrors('queries.invoices');

        $this->assertSame(0, ClientConnection::query()->count());

        $this->actingAs($this->studio())
            ->get(route('admin.connections.create', $client))
            ->assertOk()
            ->assertDontSee(self::PASSWORD)
            ->assertDontSee('INSERT INTO facturas');
    }

    public function test_mapped_rows_keep_the_invoice_columns_and_only_that_client_sees_them(): void
    {
        $this->seed(DashboardDefinitionSeeder::class);

        $mapped = (new TangoRowMapper)->map('invoices', [
            'external_id' => 'FAC-1',
            'issued_on' => '2026-12-12',
            'total' => '864.25',
        ]);

        $this->assertSame('FAC-1', $mapped['external_id']);
        $this->assertSame('2026-12-12', $mapped['issued_on']);
        $this->assertSame('864.25', $mapped['total']);

        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->financiero($client);
        $foreign = $this->financiero($other);
        $connection = $this->storeTango($client);
        $today = now()->toDateString();

        $this->fakeDatabase([
            $this->queries()['invoices'] => [[
                'external_id' => 'FAC-1',
                'issued_on' => $today,
                'total' => '864.25',
            ]],
        ]);

        $this->runJob($connection);

        $invoice = FactInvoice::query()->firstOrFail();
        $this->assertSame('tango', $invoice->source);
        $this->assertSame($client->id, $invoice->client_id);
        $this->assertSame('FAC-1', $invoice->external_id);
        $this->assertSame('864.25', $invoice->total);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('$ 864,25')
            ->assertDontSee(self::PASSWORD);

        $this->actingAs($this->clientUser($other))
            ->get(route('dashboards.show', $foreign))
            ->assertOk()
            ->assertDontSee('$ 864,25')
            ->assertDontSee(self::PASSWORD);
    }

    public function test_last_error_and_the_screen_do_not_contain_the_password(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $connection = $client->connections()->create([
            'connector' => 'tango',
            'name' => 'Tango',
            'is_active' => true,
            'status' => 'idle',
            'config' => [
                'host' => 'tango.local',
                'port' => 1433,
                'database' => 'GESTION',
                'username' => 'lectura',
                'password' => self::PASSWORD,
                'queries' => [],
            ],
        ]);

        $this->fakeDatabase();

        try {
            $this->runJob($connection);
            $this->fail('El sync tenía que fallar.');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString(self::PASSWORD, $e->getMessage());
        }

        $connection->refresh();
        $this->assertStringContainsString('invoices', (string) $connection->last_error);
        $this->assertStringNotContainsString(self::PASSWORD, (string) $connection->last_error);

        $this->actingAs($this->studio())
            ->get(route('admin.connections.index', $client))
            ->assertOk()
            ->assertSee('invoices')
            ->assertDontSee(self::PASSWORD);

        $this->actingAs($this->studio())
            ->get(route('admin.connections.edit', [$client, $connection]))
            ->assertOk()
            ->assertSee('Hay una contraseña guardada.')
            ->assertDontSee(self::PASSWORD);
    }

    public function test_the_same_external_id_does_not_duplicate_the_invoice(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $connection = $this->storeTango($client);
        $today = now()->toDateString();
        $sql = $this->queries()['invoices'];

        $this->fakeDatabase([
            $sql => [[
                'external_id' => 'FAC-1',
                'issued_on' => $today,
                'total' => '864.25',
            ]],
        ]);
        $this->runJob($connection);

        $this->fakeDatabase([
            $sql => [[
                'external_id' => 'FAC-1',
                'issued_on' => $today,
                'total' => '900.10',
            ]],
        ]);
        $this->runJob($connection->fresh());

        $this->assertSame(1, FactInvoice::query()->count());
        $this->assertSame('900.10', FactInvoice::query()->firstOrFail()->total);
        $this->assertSame(self::PASSWORD, $connection->fresh()->config['password']);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $rows
     */
    private function fakeDatabase(array $rows = []): void
    {
        $this->app->instance(TangoDatabase::class, new class($rows) implements TangoDatabase
        {
            public function __construct(private array $rows) {}

            public function probe(array $config): void {}

            public function select(array $config, string $sql, string $from, string $to): array
            {
                return $this->rows[$sql] ?? [];
            }
        });
    }

    private function runJob(ClientConnection $connection): void
    {
        (new SyncClientConnectionJob($connection->id))->handle(
            app(ConnectorManager::class),
            app(WarehouseWriter::class),
        );
    }

    private function storeTango(Client $client): ClientConnection
    {
        $this->actingAs($this->studio())
            ->post(route('admin.connections.store', $client), $this->tangoPayload($client))
            ->assertRedirect(route('admin.connections.index', $client));

        $connection = ClientConnection::query()->firstOrFail();
        $this->assertSame(self::PASSWORD, $connection->config['password']);
        $this->assertSame($this->queries()['invoices'], $connection->config['queries']['invoices']);
        $this->assertStringNotContainsString(self::PASSWORD, (string) DB::table('client_connections')->value('config'));

        $this->actingAs($this->studio())
            ->get(route('admin.connections.edit', [$client, $connection]))
            ->assertOk()
            ->assertDontSee(self::PASSWORD)
            ->assertDontSee('FROM comprobantes');

        return $connection;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function tangoPayload(Client $client, array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Tango '.$client->slug,
            'connector' => 'tango',
            'host' => 'tango.local',
            'port' => 1433,
            'database' => 'GESTION',
            'username' => 'lectura',
            'password' => self::PASSWORD,
            'is_active' => '1',
            'queries' => $this->queries(),
        ], $overrides);
    }

    /**
     * @return array<string, string>
     */
    private function queries(): array
    {
        return [
            'invoices' => 'SELECT id AS external_id, fecha AS issued_on, importe AS total FROM comprobantes WHERE fecha >= :from AND fecha <= :to',
            'collections' => 'SELECT id AS external_id, fecha AS collected_on, importe AS amount FROM cobranzas WHERE fecha >= :from AND fecha <= :to',
            'payments' => 'SELECT id AS external_id, fecha AS paid_on, importe AS amount FROM pagos WHERE fecha >= :from AND fecha <= :to',
            'bank_movements' => 'SELECT id AS external_id, fecha AS moved_on, debe AS debit, haber AS credit FROM bancos WHERE fecha >= :from AND fecha <= :to',
        ];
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

    private function clientUser(Client $client): User
    {
        $user = User::factory()->create(['client_id' => $client->id]);
        $user->assignRole('client_admin');

        return $user;
    }

    private function financiero(Client $client): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', 'financiero')->firstOrFail();

        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => 'Financiero — '.$client->name,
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
