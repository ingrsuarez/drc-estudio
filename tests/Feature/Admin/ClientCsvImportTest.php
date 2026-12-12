<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\ClientConnection;
use App\Models\FactInvoice;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ClientCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'llave-super-secreta';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_owner_imports_an_invoice_and_sees_it_only_on_that_client(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');

        $this->actingAs($this->studio())
            ->post(route('admin.clients.imports.store', $client), [
                'domain' => 'invoices',
                'file' => $this->csv("external_id,total,issued_on\nFAC-1,864.25,2026-12-01\n"),
            ])
            ->assertRedirect(route('admin.clients.warehouse', $client));

        $invoice = FactInvoice::query()->where('client_id', $client->id)->firstOrFail();
        $this->assertSame('csv', $invoice->source);
        $this->assertSame('FAC-1', $invoice->external_id);
        $this->assertSame('864.25', $invoice->total);
        $this->assertTrue(
            ClientConnection::query()
                ->where('client_id', $client->id)
                ->where('connector', 'csv')
                ->where('name', 'CSV')
                ->exists()
        );

        $this->actingAs($this->studio())
            ->get(route('admin.clients.warehouse', $client))
            ->assertOk()
            ->assertSee('$ 864,25');

        $this->actingAs($this->studio())
            ->get(route('admin.clients.warehouse', $other))
            ->assertOk()
            ->assertDontSee('$ 864,25');
    }

    public function test_importing_the_same_external_id_updates_the_row(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        $this->actingAs($this->studio())
            ->post(route('admin.clients.imports.store', $client), [
                'domain' => 'invoices',
                'file' => $this->csv("external_id,issued_on,total\nFAC-1,2026-12-01,864.25\n"),
            ])
            ->assertRedirect();

        $this->actingAs($this->studio())
            ->post(route('admin.clients.imports.store', $client), [
                'domain' => 'invoices',
                'file' => $this->csv("external_id,issued_on,total\nFAC-1,2026-12-01,900.00\n"),
            ])
            ->assertRedirect();

        $this->assertSame(1, FactInvoice::query()->where('client_id', $client->id)->count());
        $this->assertSame('900.00', FactInvoice::query()->where('client_id', $client->id)->value('total'));
        $this->assertSame(1, ClientConnection::query()->where('client_id', $client->id)->where('connector', 'csv')->count());
    }

    public function test_invalid_csv_writes_nothing(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        $this->actingAs($this->studio())
            ->from(route('admin.clients.imports', $client))
            ->post(route('admin.clients.imports.store', $client), [
                'domain' => 'invoices',
                'file' => $this->csv("external_id,issued_on,total\nFAC-1,2026-12-01,864.25\n,2026-12-02,10.00\n"),
            ])
            ->assertRedirect(route('admin.clients.imports', $client))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, FactInvoice::query()->count());
        $this->assertSame(0, ClientConnection::query()->where('connector', 'csv')->count());
    }

    public function test_client_admin_cannot_import(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $user = User::factory()->create(['client_id' => $client->id]);
        $user->assignRole('client_admin');

        $this->actingAs($user)
            ->get(route('admin.clients.imports', $client))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.clients.imports.store', $client), [
                'domain' => 'invoices',
                'file' => $this->csv("external_id,issued_on,total\nFAC-1,2026-12-01,864.25\n"),
            ])
            ->assertForbidden();

        $this->assertSame(0, FactInvoice::query()->count());
    }

    public function test_response_does_not_contain_an_api_key(): void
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

        $response = $this->actingAs($this->studio())
            ->post(route('admin.clients.imports.store', $client), [
                'domain' => 'invoices',
                'file' => $this->csv("external_id,issued_on,total\nFAC-1,2026-12-01,864.25\n"),
            ]);

        $response->assertRedirect(route('admin.clients.warehouse', $client));
        $this->assertStringNotContainsString(self::API_KEY, $response->getContent());

        $this->actingAs($this->studio())
            ->get(route('admin.clients.warehouse', $client))
            ->assertOk()
            ->assertDontSee(self::API_KEY);

        $this->actingAs($this->studio())
            ->get(route('admin.clients.imports', $client))
            ->assertOk()
            ->assertDontSee(self::API_KEY);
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

    private function csv(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('facturas.csv', $contents);
    }
}
