<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactInvoice;
use App\Models\User;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_studio_adds_a_sales_bar_chart_and_the_show_includes_the_month_total(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Ventas');
        $dashboard->update(['layout' => null]);

        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'hoy',
            'issued_on' => now()->toDateString(),
            'total' => 1500.50,
        ]);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Ventas por mes',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ])
            ->assertRedirect();

        $dashboard->refresh();
        $this->assertCount(1, $dashboard->layout['charts']);
        $this->assertArrayNotHasKey('widgets', $dashboard->layout);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Ventas por mes')
            ->assertSee(now()->format('Y-m'))
            ->assertSee('1500.5')
            ->assertDontSee('llave-super-secreta');
    }

    public function test_collections_by_counterparty_label_a_missing_name(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Cobranzas');

        foreach (['Obra social' => 10, 'Cliente suelto' => 20, '' => 5] as $name => $amount) {
            FactCollection::query()->create([
                'client_id' => $client->id,
                'source' => 'labit',
                'external_id' => 'cob-'.($name ?: 'vacio'),
                'collected_on' => now()->toDateString(),
                'amount' => $amount,
                'counterparty_name' => $name === '' ? null : $name,
            ]);
        }

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Cobranzas por cliente',
                'type' => 'pie',
                'measure' => 'collections_total',
                'category' => 'counterparty',
            ]);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Obra social')
            ->assertSee('Cliente suelto')
            ->assertSee('Sin contraparte');
    }

    public function test_bank_net_rejects_counterparty_and_groups_by_account(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Banco');

        $this->actingAs($this->studio())
            ->from(route('admin.dashboards.edit', [$client, $dashboard]))
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Neto mal',
                'type' => 'bar',
                'measure' => 'bank_net',
                'category' => 'counterparty',
            ])
            ->assertRedirect(route('admin.dashboards.edit', [$client, $dashboard]))
            ->assertSessionHasErrors('category', null, 'chart');

        FactBankMovement::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'mov-1',
            'moved_on' => now()->toDateString(),
            'account_name' => 'Cuenta corriente',
            'description' => 'secreto-banco',
            'debit' => 20,
            'credit' => 50,
        ]);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Neto por cuenta',
                'type' => 'bar',
                'measure' => 'bank_net',
                'category' => 'account',
            ])
            ->assertRedirect();

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Cuenta corriente')
            ->assertSee('30')
            ->assertDontSee('secreto-banco');
    }

    public function test_measure_must_belong_to_the_dashboard_type(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $financial = $this->dashboard($client, 'Financiero');
        $tax = $this->dashboard($client, 'Impuestos', 'impuestos');

        $this->actingAs($this->studio())
            ->from(route('admin.dashboards.edit', [$client, $financial]))
            ->post(route('admin.dashboards.charts.store', [$client, $financial]), [
                'title' => 'Impuesto en financiero',
                'type' => 'bar',
                'measure' => 'tax_amount',
                'category' => 'tax_code',
            ])
            ->assertSessionHasErrors('measure', null, 'chart');

        $this->actingAs($this->studio())
            ->from(route('admin.dashboards.edit', [$client, $tax]))
            ->post(route('admin.dashboards.charts.store', [$client, $tax]), [
                'title' => 'Ventas en impuestos',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ])
            ->assertSessionHasErrors('measure', null, 'chart');

        $this->assertSame([], $financial->refresh()->layout['charts'] ?? []);
        $this->assertSame([], $tax->refresh()->layout['charts'] ?? []);
    }

    public function test_the_seventh_chart_is_rejected(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Lleno');

        foreach (range(1, 6) as $number) {
            $this->actingAs($this->studio())
                ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), $this->chart('Gráfico '.$number));
        }

        $this->actingAs($this->studio())
            ->from(route('admin.dashboards.edit', [$client, $dashboard]))
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), $this->chart('Gráfico 7'))
            ->assertSessionHasErrors('title', null, 'chart');

        $this->assertCount(6, $dashboard->refresh()->layout['charts']);
    }

    public function test_renaming_a_chart_does_not_create_another_and_delete_removes_it(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Dos');

        $this->actingAs($this->studio())->post(route('admin.dashboards.charts.store', [$client, $dashboard]), $this->chart('Primero'));
        $this->actingAs($this->studio())->post(route('admin.dashboards.charts.store', [$client, $dashboard]), $this->chart('Segundo'));

        $dashboard->refresh();
        $first = $dashboard->layout['charts'][0];
        $second = $dashboard->layout['charts'][1];

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.charts.update', [$client, $dashboard, $first['id']]), $this->chart('Primero editado'))
            ->assertRedirect();

        $dashboard->refresh();
        $this->assertCount(2, $dashboard->layout['charts']);
        $this->assertSame('Primero editado', $dashboard->layout['charts'][0]['title']);
        $this->assertSame($second['id'], $dashboard->layout['charts'][1]['id']);

        $this->actingAs($this->studio())
            ->delete(route('admin.dashboards.charts.destroy', [$client, $dashboard, $first['id']]))
            ->assertRedirect();

        $dashboard->refresh();
        $this->assertCount(1, $dashboard->layout['charts']);
        $this->assertSame('Segundo', $dashboard->layout['charts'][0]['title']);
    }

    public function test_client_cannot_change_charts_but_can_see_them(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Visible');
        $this->actingAs($this->studio())->post(route('admin.dashboards.charts.store', [$client, $dashboard]), $this->chart('Ventas por mes'));
        $chartId = $dashboard->refresh()->layout['charts'][0]['id'];

        $this->actingAs($this->clientUser($client))
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), $this->chart('Intruso'))
            ->assertForbidden();

        $this->actingAs($this->clientUser($client))
            ->delete(route('admin.dashboards.charts.destroy', [$client, $dashboard, $chartId]))
            ->assertForbidden();

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Ventas por mes')
            ->assertDontSee('Quitar');
    }

    public function test_a_chart_of_another_client_is_not_found(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->dashboard($owner, 'De A');
        $this->actingAs($this->studio())->post(route('admin.dashboards.charts.store', [$owner, $dashboard]), $this->chart('Privado'));
        $chartId = $dashboard->refresh()->layout['charts'][0]['id'];

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.charts.update', [$other, $dashboard, $chartId]), $this->chart('Ajeno'))
            ->assertNotFound();
    }

    public function test_another_client_does_not_see_the_chart_title_or_amount(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->dashboard($owner, 'De A');
        $otherDashboard = $this->dashboard($other, 'De B');

        FactInvoice::query()->create([
            'client_id' => $owner->id,
            'source' => 'labit',
            'external_id' => 'secreta',
            'issued_on' => now()->toDateString(),
            'total' => 1500.50,
        ]);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$owner, $dashboard]), $this->chart('Ventas secretas de A'));

        $this->actingAs($this->clientUser($other))
            ->get(route('dashboards.show', $otherDashboard))
            ->assertOk()
            ->assertDontSee('Ventas secretas de A')
            ->assertDontSee('1500.5');

        $this->actingAs($this->clientUser($other))
            ->get(route('dashboards.show', $dashboard))
            ->assertForbidden();
    }

    public function test_an_invoice_outside_the_period_is_left_out(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Mes');

        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'vieja',
            'issued_on' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'total' => 777,
        ]);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), $this->chart('Ventas por mes'));

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertDontSee('777');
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

    private function dashboard(Client $client, string $title, string $code = 'financiero'): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', $code)->firstOrFail();

        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => $title,
            'layout' => [
                'period' => ['preset' => 'current_month', 'from' => null, 'to' => null],
                'widgets' => $code === 'financiero' ? ['sales_total'] : ['tax_due_total'],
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
     * @return array<string, string>
     */
    private function chart(string $title): array
    {
        return [
            'title' => $title,
            'type' => 'bar',
            'measure' => 'sales_total',
            'category' => 'month',
        ];
    }
}
