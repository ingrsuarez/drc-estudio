<?php

namespace Tests\Feature\Warehouse;

use App\Connectors\ConnectorManager;
use App\Jobs\SyncClientConnectionJob;
use App\Models\Client;
use App\Models\ClientConnection;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\FactPayment;
use App\Models\User;
use App\Services\WarehouseWriter;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class LabitWarehouseSyncTest extends TestCase
{
    use RefreshDatabase;

    private const KEY_A = 'clave-cliente-a-xyz';

    private const KEY_B = 'clave-cliente-b-xyz';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_two_clients_sync_the_same_external_id_without_sharing_rows_or_keys(): void
    {
        $clientA = $this->client('Cliente A', 'cliente-a');
        $clientB = $this->client('Cliente B', 'cliente-b');
        $connectionA = $this->connection($clientA, 'https://cliente-a.test', self::KEY_A);
        $connectionB = $this->connection($clientB, 'https://cliente-b.test', self::KEY_B);
        $today = now()->toDateString();

        Http::fake(function (Request $request) use ($today) {
            $host = parse_url($request->url(), PHP_URL_HOST);
            $key = $request->header('X-API-Key')[0] ?? '';

            if ($host === 'cliente-a.test' && $key !== self::KEY_A) {
                return Http::response('clave cruzada', 500);
            }

            if ($host === 'cliente-b.test' && $key !== self::KEY_B) {
                return Http::response('clave cruzada', 500);
            }

            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === '/api/v1/finance/invoices') {
                return Http::response([
                    'data' => [[
                        'id' => 'fv-1',
                        'client_id' => 99999,
                        'document_type' => 'factura',
                        'number' => '0001-00000001',
                        'issued_on' => $today,
                        'total' => '1500.50',
                        'tax_amount' => '260.33',
                        'counterparty_name' => 'Obra social',
                        'status' => 'emitida',
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            return $this->emptyPage($path);
        });

        $this->runJob($connectionA);
        $this->runJob($connectionB);

        $invoiceA = FactInvoice::query()->where('client_id', $clientA->id)->firstOrFail();
        $invoiceB = FactInvoice::query()->where('client_id', $clientB->id)->firstOrFail();

        $this->assertSame('fv-1', $invoiceA->external_id);
        $this->assertSame('fv-1', $invoiceB->external_id);
        $this->assertSame('labit', $invoiceA->source);
        $this->assertSame($clientA->id, $invoiceA->client_id);
        $this->assertSame($clientB->id, $invoiceB->client_id);
        $this->assertSame('1500.50', $invoiceA->total);
        $this->assertSame('ARS', $invoiceA->currency);
        $this->assertSame(99999, $invoiceA->payload['client_id']);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), 'https://cliente-a.test/api/v1/finance/invoices')
                && $request->hasHeader('X-API-Key', self::KEY_A)
                && str_contains($request->url(), 'from='.now()->subDays(30)->toDateString());
        });

        Http::assertNotSent(function (Request $request) {
            return str_contains($request->url(), 'https://cliente-a.test')
                && $request->hasHeader('X-API-Key', self::KEY_B);
        });
    }

    public function test_a_second_sync_updates_the_same_invoice(): void
    {
        $connection = $this->connection($this->client('Cliente A', 'cliente-a'), 'https://cliente-a.test', self::KEY_A);
        $today = now()->toDateString();
        $total = '10.00';

        Http::fake(function (Request $request) use ($today, &$total) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === '/api/v1/finance/invoices') {
                return Http::response([
                    'data' => [[
                        'id' => 'fv-1',
                        'issued_on' => $today,
                        'total' => $total,
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            return $this->emptyPage($path);
        });

        $this->runJob($connection);
        $total = '99.00';
        $this->runJob($connection);

        $this->assertSame(1, FactInvoice::query()->count());
        $this->assertSame('99.00', FactInvoice::query()->firstOrFail()->total);
        $connection->refresh();
        $this->assertSame('ok', $connection->status);
    }

    public function test_an_invoice_outside_the_window_is_kept(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $connection = $this->connection($client, 'https://cliente-a.test', self::KEY_A);

        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'vieja',
            'issued_on' => now()->subDays(40)->toDateString(),
            'total' => 10,
        ]);

        Http::fake(fn (Request $request) => $this->emptyPage(parse_url($request->url(), PHP_URL_PATH)));

        $this->runJob($connection);

        $this->assertTrue(FactInvoice::query()->where('external_id', 'vieja')->exists());
        $connection->refresh();
        $this->assertSame('ok', $connection->status);
    }

    public function test_unauthorized_collections_roll_back_the_invoice_from_the_same_run(): void
    {
        $connection = $this->connection($this->client('Cliente A', 'cliente-a'), 'https://cliente-a.test', self::KEY_A);

        Http::fake(function (Request $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === '/api/v1/health') {
                return Http::response('', 200);
            }

            if ($path === '/api/v1/finance/invoices') {
                return Http::response([
                    'data' => [[
                        'id' => 'fv-1',
                        'issued_on' => now()->toDateString(),
                        'total' => 10,
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            if ($path === '/api/v1/finance/collections') {
                return Http::response('no', 401);
            }

            return $this->emptyPage($path);
        });

        try {
            $this->runJob($connection);
            $this->fail('La cobranza en 401 tenía que cortar la sincronización.');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString(self::KEY_A, $e->getMessage());
        }

        $connection->refresh();
        $this->assertSame('error', $connection->status);
        $this->assertStringContainsString('/api/v1/finance/collections', (string) $connection->last_error);
        $this->assertStringContainsString('401', (string) $connection->last_error);
        $this->assertStringNotContainsString(self::KEY_A, (string) $connection->last_error);
        $this->assertSame(0, FactInvoice::query()->count());
    }

    public function test_missing_finance_endpoint_is_an_error(): void
    {
        $connection = $this->connection($this->client('Cliente A', 'cliente-a'), 'https://cliente-a.test', self::KEY_A);

        Http::fake(function (Request $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === '/api/v1/health') {
                return Http::response('', 404);
            }

            return Http::response('', 404);
        });

        try {
            $this->runJob($connection);
            $this->fail('Un 404 de finanzas no es una sincronización exitosa.');
        } catch (RuntimeException) {
        }

        $connection->refresh();
        $this->assertSame('error', $connection->status);
        $this->assertStringContainsString('/api/v1/finance/invoices', (string) $connection->last_error);
        $this->assertStringContainsString('404', (string) $connection->last_error);
        $this->assertNull($connection->last_synced_at);
    }

    public function test_empty_pages_finish_ok_without_new_rows(): void
    {
        $connection = $this->connection($this->client('Cliente A', 'cliente-a'), 'https://cliente-a.test', self::KEY_A);

        Http::fake(fn (Request $request) => $this->emptyPage(parse_url($request->url(), PHP_URL_PATH)));

        $this->runJob($connection);

        $connection->refresh();
        $this->assertSame('ok', $connection->status);
        $this->assertNotNull($connection->last_synced_at);
        $this->assertSame(0, FactInvoice::query()->count());
        $this->assertSame(0, FactCollection::query()->count());
        $this->assertSame(0, FactPayment::query()->count());
    }

    public function test_next_page_is_followed_and_both_invoices_are_stored(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $connection = $this->connection($client, 'https://cliente-a.test', self::KEY_A);
        $today = now()->toDateString();

        Http::fake(function (Request $request) use ($today) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            if ($path === '/api/v1/finance/invoices' && (($query['page'] ?? null) === '2')) {
                return Http::response([
                    'data' => [[
                        'id' => 'fv-2',
                        'issued_on' => $today,
                        'total' => 20,
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            if ($path === '/api/v1/finance/invoices') {
                return Http::response([
                    'data' => [[
                        'id' => 'fv-1',
                        'issued_on' => $today,
                        'total' => 10,
                    ]],
                    'meta' => ['next' => 'https://cliente-a.test/api/v1/finance/invoices?page=2'],
                ]);
            }

            return $this->emptyPage($path);
        });

        $this->runJob($connection);

        $this->assertEqualsCanonicalizing(
            ['fv-1', 'fv-2'],
            FactInvoice::query()->where('client_id', $client->id)->pluck('external_id')->all(),
        );
    }

    public function test_inactive_connection_does_not_call_finance(): void
    {
        $connection = $this->connection($this->client('Cliente A', 'cliente-a'), 'https://cliente-a.test', self::KEY_A);
        $connection->update(['is_active' => false]);

        Http::fake([
            '*' => Http::response('', 500),
        ]);

        $this->runJob($connection);

        Http::assertNothingSent();
        $connection->refresh();
        $this->assertSame('idle', $connection->status);
    }

    public function test_financiero_shows_synced_totals_only_for_that_client(): void
    {
        $this->seed(DashboardDefinitionSeeder::class);

        $clientA = $this->client('Cliente A', 'cliente-a');
        $clientB = $this->client('Cliente B', 'cliente-b');
        $connectionA = $this->connection($clientA, 'https://cliente-a.test', self::KEY_A);
        $dashboardA = $this->financiero($clientA);
        $dashboardB = $this->financiero($clientB);
        $today = now()->toDateString();

        Http::fake(function (Request $request) use ($today) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === '/api/v1/finance/invoices') {
                return Http::response([
                    'data' => [[
                        'id' => 'fv-1',
                        'issued_on' => $today,
                        'total' => '1500.50',
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            if ($path === '/api/v1/finance/collections') {
                return Http::response([
                    'data' => [[
                        'id' => 'cob-1',
                        'collected_on' => $today,
                        'amount' => 200,
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            if ($path === '/api/v1/finance/payments') {
                return Http::response([
                    'data' => [[
                        'id' => 'pag-1',
                        'paid_on' => $today,
                        'amount' => 80,
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            if ($path === '/api/v1/finance/bank-movements') {
                return Http::response([
                    'data' => [[
                        'id' => 'mov-1',
                        'moved_on' => $today,
                        'debit' => 20,
                        'credit' => 50,
                    ]],
                    'meta' => ['next' => null],
                ]);
            }

            return $this->emptyPage($path);
        });

        $this->runJob($connectionA);

        $this->actingAs($this->clientUser($clientA))
            ->get(route('dashboards.show', $dashboardA))
            ->assertOk()
            ->assertSee('$ 1.500,50')
            ->assertSee('$ 200,00')
            ->assertSee('$ 80,00')
            ->assertSee('$ 30,00')
            ->assertDontSee(self::KEY_A);

        $this->actingAs($this->clientUser($clientB))
            ->get(route('dashboards.show', $dashboardB))
            ->assertOk()
            ->assertDontSee('$ 1.500,50')
            ->assertDontSee('$ 200,00')
            ->assertDontSee('$ 80,00')
            ->assertDontSee('$ 30,00')
            ->assertDontSee(self::KEY_A);
    }

    private function runJob(ClientConnection $connection): void
    {
        (new SyncClientConnectionJob($connection->id))->handle(
            app(ConnectorManager::class),
            app(WarehouseWriter::class),
        );
    }

    private function client(string $name, string $slug): Client
    {
        return Client::query()->create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function connection(Client $client, string $baseUrl, string $apiKey): ClientConnection
    {
        return $client->connections()->create([
            'connector' => 'labit',
            'name' => 'ERP',
            'is_active' => true,
            'status' => 'idle',
            'config' => [
                'base_url' => $baseUrl,
                'api_key' => $apiKey,
            ],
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

    private function emptyPage(?string $path): PromiseInterface
    {
        if ($path === '/api/v1/health') {
            return Http::response('', 200);
        }

        return Http::response([
            'data' => [],
            'meta' => ['next' => null],
        ]);
    }
}
