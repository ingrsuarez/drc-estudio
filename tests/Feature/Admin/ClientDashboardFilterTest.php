<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\FactTaxObligation;
use App\Models\User;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDashboardFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_counterparty_filter_narrows_sales_and_collections_and_ignores_the_url(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', 'financiero', [
            'sales_total', 'collections_total', 'bank_net',
        ]);

        $this->invoice($client, 'a1', 864.25, 'Acme SA');
        $this->invoice($client, 'a2', 975.75, 'Otra SA');
        $this->collection($client, 'c1', 12.50, 'Acme SA');
        $this->collection($client, 'c2', 13.50, 'Otra SA');
        $this->bank($client, 'b1', 'Cuenta corriente', 0, 40.50);
        $this->bank($client, 'b2', 'Caja chica', 10, 0);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Ventas por mes',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ])
            ->assertRedirect();

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Acme SA',
            ]))
            ->assertRedirect();

        $this->assertSame('Acme SA', $dashboard->refresh()->layout['filters']['counterparty']);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard).'?counterparty=Otra%20SA&status=x&account=y&from=2000-01-01&to=2000-01-31')
            ->assertOk()
            ->assertSee('Filtros:')
            ->assertSee('Contraparte Acme SA')
            ->assertSee('864,25')
            ->assertSee('864.25')
            ->assertSee('12,50')
            ->assertSee('30,50')
            ->assertDontSee('975,75')
            ->assertDontSee('975.75')
            ->assertDontSee('13,50')
            ->assertDontSee('Sin filtrar');
    }

    public function test_status_filter_narrows_sales_and_leaves_collections(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Estados', 'financiero', ['sales_total', 'collections_total']);

        $this->invoice($client, 'e1', 10.50, 'Acme SA', 'emitida');
        $this->invoice($client, 'e2', 20.50, 'Acme SA', 'anulada');
        $this->collection($client, 'c1', 33.25, 'Acme SA');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_status' => 'emitida',
            ]))
            ->assertRedirect();

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('10,50')
            ->assertSee('33,25')
            ->assertDontSee('20,50');
    }

    public function test_account_filter_narrows_the_bank_and_leaves_sales(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Banco', 'financiero', ['sales_total', 'bank_net']);

        $this->invoice($client, 'v1', 50.25, 'Acme SA');
        $this->bank($client, 'b1', 'Cuenta corriente', 0, 40.50, 'secreto-banco');
        $this->bank($client, 'b2', 'Caja chica', 15, 0);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Neto por cuenta',
                'type' => 'bar',
                'measure' => 'bank_net',
                'category' => 'account',
            ]);

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_account' => 'Cuenta corriente',
            ]))
            ->assertRedirect();

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('50,25')
            ->assertSee('40,50')
            ->assertSee('Cuenta corriente')
            ->assertDontSee('25,50')
            ->assertDontSee('Caja chica')
            ->assertDontSee('secreto-banco');
    }

    public function test_tax_status_filter_can_show_a_paid_obligation(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Impuestos', 'impuestos', ['tax_due_total', 'tax_obligations']);

        $this->tax($client, 't1', 70.25, 'pendiente');
        $this->tax($client, 't2', 40.50, 'pagado');

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('70,25')
            ->assertDontSee('40,50');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_status' => 'pagado',
            ]))
            ->assertRedirect();

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('40,50')
            ->assertSee('pagado')
            ->assertDontSee('70,25');
    }

    public function test_tax_dashboard_does_not_store_counterparty_or_account(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Impuestos', 'impuestos', ['tax_due_total']);
        $this->tax($client, 't1', 10, 'pendiente');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Acme SA',
                'filter_account' => 'Cuenta corriente',
                'filter_status' => '',
            ]))
            ->assertRedirect();

        $this->assertSame([], $dashboard->refresh()->layout['filters'] ?? []);
    }

    public function test_unknown_filter_value_is_rejected(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', 'financiero', ['sales_total']);
        $this->invoice($client, 'a1', 10, 'Acme SA');

        $this->actingAs($this->studio())
            ->from(route('admin.dashboards.edit', [$client, $dashboard]))
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Fantasma',
            ]))
            ->assertSessionHasErrors('filter_counterparty');

        $this->assertArrayNotHasKey('filters', $dashboard->refresh()->layout ?? []);
    }

    public function test_saving_filters_keeps_charts_and_saving_a_chart_keeps_filters(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', 'financiero', ['sales_total']);
        $this->invoice($client, 'a1', 10, 'Acme SA');

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Ventas por mes',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ]);

        $chartId = $dashboard->refresh()->layout['charts'][0]['id'];

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Acme SA',
            ]));

        $dashboard->refresh();
        $this->assertSame($chartId, $dashboard->layout['charts'][0]['id']);
        $this->assertSame('Acme SA', $dashboard->layout['filters']['counterparty']);

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.charts.update', [$client, $dashboard, $chartId]), [
                'title' => 'Ventas editadas',
                'type' => 'line',
                'measure' => 'sales_total',
                'category' => 'month',
            ]);

        $dashboard->refresh();
        $this->assertSame('Ventas editadas', $dashboard->layout['charts'][0]['title']);
        $this->assertSame('Acme SA', $dashboard->layout['filters']['counterparty']);
    }

    public function test_client_sees_the_filter_and_cannot_save_it(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', 'financiero', ['sales_total']);
        $this->invoice($client, 'a1', 864.25, 'Acme SA');
        $this->invoice($client, 'a2', 975.75, 'Otra SA');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Acme SA',
            ]));

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Contraparte Acme SA')
            ->assertSee('864,25')
            ->assertDontSee('Sin filtrar')
            ->assertDontSee('975,75');

        $this->actingAs($this->clientUser($client))
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Otra SA',
            ]))
            ->assertForbidden();
    }

    public function test_another_client_does_not_see_the_filter_or_its_options(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->dashboard($owner, 'De A', 'financiero', ['sales_total']);
        $otherDashboard = $this->dashboard($other, 'De B', 'financiero', ['sales_total']);

        $this->invoice($owner, 'a1', 864.25, 'Acme solo de A');
        $this->invoice($other, 'b1', 5, 'Vecino');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$owner, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Acme solo de A',
            ]));

        $this->actingAs($this->clientUser($other))
            ->get(route('dashboards.show', $otherDashboard))
            ->assertOk()
            ->assertDontSee('Acme solo de A')
            ->assertDontSee('864,25');

        $this->actingAs($this->studio())
            ->get(route('admin.dashboards.edit', [$other, $otherDashboard]))
            ->assertOk()
            ->assertDontSee('Acme solo de A')
            ->assertSee('Vecino');
    }

    public function test_empty_counterparty_label_includes_only_blank_names(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', 'financiero', ['sales_total']);
        $this->invoice($client, 'vacio', 12.50, null);
        $this->invoice($client, 'lleno', 9.25, 'Acme SA');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), $this->payload($dashboard, [
                'filter_counterparty' => 'Sin contraparte',
            ]))
            ->assertRedirect();

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('12,50')
            ->assertDontSee('9,25');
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

    /**
     * @param  list<string>  $widgets
     */
    private function dashboard(Client $client, string $title, string $code, array $widgets): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', $code)->firstOrFail();

        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => $title,
            'layout' => [
                'period' => ['preset' => 'current_month', 'from' => null, 'to' => null],
                'widgets' => $widgets,
            ],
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

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function payload(ClientDashboard $dashboard, array $filters): array
    {
        return array_merge([
            'title' => $dashboard->title,
            'period_preset' => 'current_month',
            'widgets' => $dashboard->layout['widgets'],
        ], $filters);
    }

    private function invoice(Client $client, string $externalId, float $total, ?string $name, string $status = 'emitida'): void
    {
        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => $externalId,
            'issued_on' => now()->toDateString(),
            'total' => $total,
            'counterparty_name' => $name,
            'status' => $status,
        ]);
    }

    private function collection(Client $client, string $externalId, float $amount, string $name): void
    {
        FactCollection::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => $externalId,
            'collected_on' => now()->toDateString(),
            'amount' => $amount,
            'counterparty_name' => $name,
        ]);
    }

    private function bank(Client $client, string $externalId, string $account, float $debit, float $credit, string $description = 'movimiento'): void
    {
        FactBankMovement::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => $externalId,
            'moved_on' => now()->toDateString(),
            'account_name' => $account,
            'description' => $description,
            'debit' => $debit,
            'credit' => $credit,
        ]);
    }

    private function tax(Client $client, string $externalId, float $amount, string $status): void
    {
        FactTaxObligation::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => $externalId,
            'tax_code' => 'IVA',
            'period' => now()->format('Y-m'),
            'due_on' => now()->toDateString(),
            'amount' => $amount,
            'status' => $status,
        ]);
    }
}
