<?php

namespace Tests\Feature\Admin;

use App\Models\CashFlowEntry;
use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\DashboardDefinition;
use App\Models\FactBankMovement;
use App\Models\User;
use App\Services\CashFlowForecast;
use App\Services\DashboardMetricsService;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CashFlowDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_client_sees_a_shortfall_after_the_studio_loads_the_week(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $otherDashboard = $this->otherDashboard($client);
        $monday = Carbon::now('America/Argentina/Buenos_Aires')->startOfWeek(Carbon::MONDAY);

        FactBankMovement::query()->create([
            'client_id' => $client->id,
            'source' => 'csv',
            'external_id' => 'banco-1',
            'moved_on' => $monday->copy()->subDay()->toDateString(),
            'credit' => 100,
            'debit' => 0,
        ]);

        $dashboard = $this->createCashDashboard($client, 'Caja A');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.cash', [$client, $dashboard]), [
                'weeks' => $this->weeks($monday, 150),
            ])
            ->assertRedirect();

        $otherDashboard->refresh();
        $this->assertSame('Norte', $otherDashboard->layout['filters']['counterparty']);
        $this->assertSame('Ventas', $otherDashboard->layout['charts'][0]['title']);

        $viewer = $this->viewer($client);

        $this->actingAs($viewer)
            ->get(route('admin.dashboards.edit', [$client, $dashboard]))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->put(route('admin.dashboards.cash', [$client, $dashboard]), [
                'weeks' => $this->weeks($monday, 1),
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Faltante de caja')
            ->assertSee('$ 150,00')
            ->assertSee('$ 100,00');
    }

    public function test_pdf_lists_the_week_without_a_canvas(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $monday = Carbon::now('America/Argentina/Buenos_Aires')->startOfWeek(Carbon::MONDAY);
        $dashboard = $this->createCashDashboard($client, 'Caja A');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.cash', [$client, $dashboard]), [
                'weeks' => $this->weeks($monday, 150),
            ]);

        $response = $this->actingAs($this->viewer($client))
            ->get(route('dashboards.pdf', $dashboard));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $dashboard->load(['definition', 'client']);
        $html = view('dashboards.pdf', [
            'dashboard' => $dashboard,
            'metrics' => app(DashboardMetricsService::class)->forDashboard($dashboard),
            'cash' => app(CashFlowForecast::class)->present($client),
        ])->render();

        $this->assertStringContainsString($monday->toDateString(), $html);
        $this->assertStringContainsString('Faltante de caja', $html);
        $this->assertStringNotContainsString('canvas', $html);
    }

    public function test_another_client_does_not_see_the_amount_or_the_title(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $monday = Carbon::now('America/Argentina/Buenos_Aires')->startOfWeek(Carbon::MONDAY);
        $dashboard = $this->createCashDashboard($client, 'Caja A');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.cash', [$client, $dashboard]), [
                'weeks' => $this->weeks($monday, 150),
            ]);

        $this->actingAs($this->viewer($other))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Caja A')
            ->assertDontSee('$ 150,00');

        $this->actingAs($this->viewer($other))
            ->get(route('dashboards.show', $dashboard))
            ->assertForbidden();
    }

    public function test_the_url_does_not_change_the_saved_amount(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $monday = Carbon::now('America/Argentina/Buenos_Aires')->startOfWeek(Carbon::MONDAY);
        $dashboard = $this->createCashDashboard($client, 'Caja A');

        $this->actingAs($this->studio())
            ->put(route('admin.dashboards.cash', [$client, $dashboard]), [
                'weeks' => $this->weeks($monday, 150),
            ]);

        $this->actingAs($this->viewer($client))
            ->get(route('dashboards.show', $dashboard).'?expected_out=999')
            ->assertOk()
            ->assertSee('$ 150,00')
            ->assertDontSee('$ 999,00');

        $this->assertSame(
            '150.00',
            CashFlowEntry::query()
                ->where('client_id', $client->id)
                ->whereDate('week_start', $monday->toDateString())
                ->value('expected_out')
        );
    }

    public function test_agent_without_the_permission_cannot_read_the_dashboard(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->createCashDashboard($client, 'Caja A');

        $this->actingAs($this->studio())
            ->post(route('admin.agents.store'), [
                'name' => 'Agente',
                'email' => 'agente-caja@demo.test',
                'password' => 'password',
                'client_id' => $client->id,
                'permissions' => ['dashboard.financiero.view'],
            ])
            ->assertRedirect();

        $this->withToken((string) session('agent_token'))
            ->getJson('/api/v1/dashboards/'.$dashboard->id)
            ->assertForbidden();
    }

    private function studio(): User
    {
        $user = User::factory()->create(['client_id' => null]);
        $user->assignRole('super_admin');

        return $user;
    }

    private function viewer(Client $client): User
    {
        $user = User::factory()->create(['client_id' => $client->id]);
        $user->assignRole('client_admin');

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

    private function createCashDashboard(Client $client, string $title): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', 'caja')->firstOrFail();

        $this->actingAs($this->studio())
            ->post(route('admin.entitlements.store', $client), [
                'dashboard_definition_id' => $definition->id,
                'title' => $title,
                'period_preset' => 'current_month',
                'widgets' => ['cash_13w'],
            ])
            ->assertRedirect();

        return ClientDashboard::query()->where('title', $title)->firstOrFail();
    }

    private function otherDashboard(Client $client): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', 'financiero')->firstOrFail();

        return ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => 'Financiero intacto',
            'is_active' => true,
            'layout' => [
                'filters' => ['counterparty' => 'Norte'],
                'charts' => [['id' => 'c1', 'title' => 'Ventas']],
            ],
        ]);
    }

    /**
     * @return list<array{week_start: string, expected_in: string, expected_out: string}>
     */
    private function weeks(Carbon $monday, int $firstOut): array
    {
        $weeks = [];

        for ($week = 0; $week < 13; $week++) {
            $weeks[] = [
                'week_start' => $monday->copy()->addWeeks($week)->toDateString(),
                'expected_in' => '0',
                'expected_out' => $week === 0 ? (string) $firstOut : '0',
            ];
        }

        return $weeks;
    }
}
