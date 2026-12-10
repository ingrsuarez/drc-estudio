<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\User;
use App\Services\DashboardMetricsService;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDashboardOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_the_owner_moves_a_block_and_the_client_sees_that_order(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', ['sales_total', 'bank_net']);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.order', [$client, $dashboard]), [
                'token' => 'widget:bank_net',
                'direction' => 'up',
            ])
            ->assertRedirect();

        $this->assertSame(
            ['widget:bank_net', 'widget:sales_total'],
            $dashboard->refresh()->layout['order'],
        );

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard).'?order=widget:sales_total')
            ->assertOk()
            ->assertSeeInOrder(['Neto bancario', 'Ventas del período']);

        $agent = User::factory()->create(['client_id' => $client->id, 'is_active' => true]);
        $agent->assignRole('agent');
        $agent->givePermissionTo('dashboard.financiero.view');

        $this->withToken($agent->createToken('agent')->plainTextToken)
            ->getJson('/api/v1/dashboards/'.$dashboard->id)
            ->assertOk()
            ->assertJsonPath('order.0', 'widget:bank_net')
            ->assertJsonPath('order.1', 'widget:sales_total');
    }

    public function test_a_chart_can_move_above_the_first_block_on_screen_and_pdf(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Ventas', ['sales_total']);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Ventas por mes',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ])
            ->assertRedirect();

        $chartId = $dashboard->refresh()->layout['charts'][0]['id'];

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.order', [$client, $dashboard]), [
                'token' => 'chart:'.$chartId,
                'direction' => 'up',
            ])
            ->assertRedirect();

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSeeInOrder(['Ventas por mes', 'Ventas del período']);

        $html = $this->pdfHtml($dashboard->fresh());
        $this->assertLessThan(
            strpos($html, 'Ventas del período'),
            strpos($html, 'Ventas por mes'),
        );
    }

    public function test_unchecking_a_block_removes_it_from_the_order(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', ['sales_total', 'bank_net'], [
            'order' => ['widget:bank_net', 'widget:sales_total'],
        ]);

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.update', [$client, $dashboard]), [
                'title' => 'Financiero',
                'period_preset' => 'current_month',
                'widgets' => ['sales_total'],
            ])
            ->assertRedirect();

        $this->assertSame(['widget:sales_total'], $dashboard->refresh()->layout['order']);
    }

    public function test_deleting_a_chart_removes_it_from_the_order(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Ventas', ['sales_total'], [
            'charts' => [[
                'id' => 'c1',
                'title' => 'Ventas por mes',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ]],
            'order' => ['chart:c1', 'widget:sales_total'],
        ]);

        $this->actingAs($this->studio())
            ->delete(route('admin.dashboards.charts.destroy', [$client, $dashboard, 'c1']))
            ->assertRedirect();

        $dashboard->refresh();
        $this->assertSame(['widget:sales_total'], $dashboard->layout['order']);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertDontSee('Ventas por mes');
    }

    public function test_a_client_cannot_reorder_and_another_client_url_is_missing(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->dashboard($owner, 'De A', ['sales_total', 'bank_net']);

        $this->actingAs($this->clientUser($owner))
            ->post(route('admin.dashboards.order', [$owner, $dashboard]), [
                'token' => 'widget:bank_net',
                'direction' => 'up',
            ])
            ->assertForbidden();

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.order', [$other, $dashboard]), [
                'token' => 'widget:bank_net',
                'direction' => 'up',
            ])
            ->assertNotFound();

        $this->assertArrayNotHasKey('order', $dashboard->refresh()->layout);
    }

    public function test_a_dashboard_without_a_saved_order_keeps_blocks_before_charts(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Financiero', ['sales_total', 'bank_net']);

        $this->actingAs($this->studio())
            ->post(route('admin.dashboards.charts.store', [$client, $dashboard]), [
                'title' => 'Ventas por mes',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ])
            ->assertRedirect();

        $this->assertArrayNotHasKey('order', $dashboard->refresh()->layout);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSeeInOrder(['Ventas del período', 'Neto bancario', 'Ventas por mes']);
    }

    private function pdfHtml(ClientDashboard $dashboard): string
    {
        $dashboard->load(['definition', 'client']);

        return view('dashboards.pdf', [
            'dashboard' => $dashboard,
            'metrics' => app(DashboardMetricsService::class)->forDashboard($dashboard),
        ])->render();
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
     * @param  array<string, mixed>  $extra
     */
    private function dashboard(Client $client, string $title, array $widgets, array $extra = []): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', 'financiero')->firstOrFail();

        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => $title,
            'layout' => array_merge([
                'period' => ['preset' => 'current_month', 'from' => null, 'to' => null],
                'widgets' => $widgets,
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
}
