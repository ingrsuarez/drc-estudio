<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\FactInvoice;
use App\Models\User;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDashboardBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_studio_creates_two_financial_dashboards_and_edits_one_period(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $definition = $this->financiero();

        $this->actingAs($this->studio())
            ->post(route('admin.entitlements.store', $client), $this->payload($definition, 'Ventas A'))
            ->assertRedirect(route('admin.entitlements.index', $client));

        $this->actingAs($this->studio())
            ->post(route('admin.entitlements.store', $client), $this->payload($definition, 'Cobranzas A', ['collections_total']))
            ->assertRedirect(route('admin.entitlements.index', $client));

        $this->assertSame(2, ClientDashboard::query()->where('client_id', $client->id)->count());

        $first = ClientDashboard::query()->where('title', 'Ventas A')->firstOrFail();
        $second = ClientDashboard::query()->where('title', 'Cobranzas A')->firstOrFail();

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $first]), $this->payload($definition, 'Ventas A', ['sales_total'], 'previous_month'))
            ->assertRedirect(route('admin.entitlements.index', $client));

        $first->refresh();
        $second->refresh();

        $this->assertSame('previous_month', $first->layout['period']['preset']);
        $this->assertSame('current_month', $second->layout['period']['preset']);
        $this->assertNotNull($first->entitlement);
        $this->assertTrue($first->entitlement->is_active);
    }

    public function test_title_is_unique_per_client_only(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $definition = $this->financiero();

        $this->actingAs($this->studio())
            ->post(route('admin.entitlements.store', $client), $this->payload($definition, 'Tablero norte'));

        $this->actingAs($this->studio())
            ->from(route('admin.entitlements.index', $client))
            ->post(route('admin.entitlements.store', $client), $this->payload($definition, 'Tablero norte', ['payments_total']))
            ->assertRedirect(route('admin.entitlements.index', $client))
            ->assertSessionHasErrors('title');

        $this->actingAs($this->studio())
            ->post(route('admin.entitlements.store', $other), $this->payload($definition, 'Tablero norte'))
            ->assertRedirect(route('admin.entitlements.index', $other));

        $this->assertSame(1, ClientDashboard::query()->where('client_id', $other->id)->count());
    }

    public function test_custom_range_requires_the_end_on_or_after_the_start(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        $this->actingAs($this->studio())
            ->from(route('admin.entitlements.index', $client))
            ->post(route('admin.entitlements.store', $client), $this->payload(
                $this->financiero(),
                'Rango mal',
                ['sales_total'],
                'custom',
                '2026-12-10',
                '2026-12-01',
            ))
            ->assertRedirect(route('admin.entitlements.index', $client))
            ->assertSessionHasErrors('period_to');

        $this->assertSame(0, ClientDashboard::query()->count());
    }

    public function test_financial_dashboard_rejects_a_tax_widget(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        $this->actingAs($this->studio())
            ->from(route('admin.entitlements.index', $client))
            ->post(route('admin.entitlements.store', $client), $this->payload($this->financiero(), 'Mezcla', ['tax_obligations']))
            ->assertRedirect(route('admin.entitlements.index', $client))
            ->assertSessionHasErrors('widgets.0');

        $this->assertSame(0, ClientDashboard::query()->count());
    }

    public function test_null_layout_still_shows_the_four_financial_titles(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->openDashboard($client, 'Financiero heredado');

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Ventas del período')
            ->assertSee('Cobranzas del período')
            ->assertSee('Pagos del período')
            ->assertSee('Neto bancario');
    }

    public function test_selected_sales_widget_ignores_a_query_string_period(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->openDashboard($client, 'Solo ventas', [
            'period' => ['preset' => 'current_month', 'from' => null, 'to' => null],
            'widgets' => ['sales_total'],
        ]);

        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'hoy',
            'issued_on' => now()->toDateString(),
            'total' => 1500.50,
        ]);
        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'antes',
            'issued_on' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'total' => 900,
        ]);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard).'?from=2000-01-01&to=2000-01-31')
            ->assertOk()
            ->assertSee('Ventas del período')
            ->assertSee('$ 1.500,50')
            ->assertDontSee('Cobranzas del período')
            ->assertDontSee('$ 900,00');
    }

    public function test_previous_month_includes_that_month_only(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->openDashboard($client, 'Mes pasado', [
            'period' => ['preset' => 'previous_month', 'from' => null, 'to' => null],
            'widgets' => ['sales_total'],
        ]);

        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'pasada',
            'issued_on' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'total' => 800,
        ]);
        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => 'hoy',
            'issued_on' => now()->toDateString(),
            'total' => 100,
        ]);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('$ 800,00')
            ->assertDontSee('$ 100,00');
    }

    public function test_client_cannot_create_or_edit_a_dashboard(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->openDashboard($client, 'Privado');

        $this->actingAs($this->clientUser($client))
            ->post(route('admin.entitlements.store', $client), $this->payload($this->financiero(), 'Intruso'))
            ->assertForbidden();

        $this->actingAs($this->clientUser($client))
            ->get(route('admin.dashboards.edit', [$client, $dashboard]))
            ->assertForbidden();
    }

    public function test_studio_cannot_edit_a_dashboard_from_another_client_url(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->openDashboard($owner, 'De A');

        $this->actingAs($this->studio())
            ->get(route('admin.dashboards.edit', [$other, $dashboard]))
            ->assertNotFound();
    }

    public function test_client_does_not_see_another_clients_dashboard(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->openDashboard($owner, 'Solo de A');
        $this->openDashboard($other, 'Solo de B');

        $this->actingAs($this->clientUser($other))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Solo de B')
            ->assertDontSee('Solo de A');

        $this->actingAs($this->clientUser($other))
            ->get(route('dashboards.show', $dashboard))
            ->assertForbidden();
    }

    public function test_inactive_entitlement_is_hidden_from_the_client_home(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->openDashboard($client, 'Apagado');
        $dashboard->entitlement->update(['is_active' => false]);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Apagado');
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

    private function financiero(): DashboardDefinition
    {
        return DashboardDefinition::query()->where('code', 'financiero')->firstOrFail();
    }

    /**
     * @param  list<string>  $widgets
     * @return array<string, mixed>
     */
    private function payload(
        DashboardDefinition $definition,
        string $title,
        array $widgets = ['sales_total'],
        string $preset = 'current_month',
        ?string $from = null,
        ?string $to = null,
    ): array {
        return [
            'dashboard_definition_id' => $definition->id,
            'title' => $title,
            'period_preset' => $preset,
            'period_from' => $from,
            'period_to' => $to,
            'widgets' => $widgets,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $layout
     */
    private function openDashboard(Client $client, string $title, ?array $layout = null): ClientDashboard
    {
        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $this->financiero()->id,
            'title' => $title,
            'layout' => $layout,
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
