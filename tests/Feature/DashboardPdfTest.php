<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\FactInvoice;
use App\Models\User;
use App\Services\DashboardMetricsService;
use Database\Seeders\DashboardDefinitionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DashboardDefinitionSeeder::class);
    }

    public function test_client_downloads_a_pdf_named_after_the_dashboard(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Solo ventas');

        $response = $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.pdf', $dashboard));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('solo-ventas.pdf', (string) $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_pdf_view_uses_saved_filters_and_ignores_the_query_string(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Ventas', [
            'filters' => ['counterparty' => 'Acme SA'],
        ]);
        $this->invoice($client, 'a1', 864.25, 'Acme SA');
        $this->invoice($client, 'a2', 975.75, 'Otra SA');

        $html = $this->pdfHtml($dashboard);

        $this->assertStringContainsString('Acme SA', $html);
        $this->assertStringContainsString('864,25', $html);
        $this->assertStringContainsString('Período:', $html);
        $this->assertStringNotContainsString('975,75', $html);
        $this->assertStringNotContainsString('llave-super-secreta', $html);

        $response = $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.pdf', $dashboard).'?counterparty=Otra%20SA&from=2000-01-01&to=2000-01-31');

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame($html, $this->pdfHtml($dashboard->fresh()));
    }

    public function test_pdf_lists_chart_points_without_a_canvas(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Ventas', [
            'charts' => [[
                'id' => 'c1',
                'title' => 'Ventas por mes',
                'type' => 'bar',
                'measure' => 'sales_total',
                'category' => 'month',
            ]],
        ]);
        $this->invoice($client, 'a1', 864.25, 'Acme SA');

        $html = $this->pdfHtml($dashboard);

        $this->assertStringContainsString('Ventas por mes', $html);
        $this->assertStringContainsString('Barras', $html);
        $this->assertStringContainsString('864,25', $html);
        $this->assertStringNotContainsString('<canvas', $html);
    }

    public function test_another_client_cannot_download_the_pdf(): void
    {
        $owner = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $dashboard = $this->dashboard($owner, 'Secreto de A');
        $otherDashboard = $this->dashboard($other, 'De B');
        $this->invoice($owner, 'a1', 864.25, 'Acme solo de A');

        $this->actingAs($this->clientUser($other))
            ->get(route('dashboards.pdf', $dashboard))
            ->assertForbidden();

        $html = $this->pdfHtml($otherDashboard);

        $this->assertStringNotContainsString('Secreto de A', $html);
        $this->assertStringNotContainsString('864,25', $html);
    }

    public function test_inactive_entitlement_cannot_be_downloaded(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Apagado');
        $dashboard->entitlement->update(['is_active' => false]);

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.pdf', $dashboard))
            ->assertForbidden();
    }

    public function test_show_page_links_to_the_pdf(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $dashboard = $this->dashboard($client, 'Solo ventas');

        $this->actingAs($this->clientUser($client))
            ->get(route('dashboards.show', $dashboard))
            ->assertOk()
            ->assertSee('Descargar PDF')
            ->assertSee(route('dashboards.pdf', $dashboard), false);
    }

    private function pdfHtml(ClientDashboard $dashboard): string
    {
        $dashboard->load(['definition', 'client']);

        return view('dashboards.pdf', [
            'dashboard' => $dashboard,
            'metrics' => app(DashboardMetricsService::class)->forDashboard($dashboard),
        ])->render();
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
     * @param  array<string, mixed>  $extra
     */
    private function dashboard(Client $client, string $title, array $extra = []): ClientDashboard
    {
        $definition = DashboardDefinition::query()->where('code', 'financiero')->firstOrFail();

        $dashboard = ClientDashboard::query()->create([
            'client_id' => $client->id,
            'dashboard_definition_id' => $definition->id,
            'title' => $title,
            'layout' => array_merge([
                'period' => ['preset' => 'current_month', 'from' => null, 'to' => null],
                'widgets' => ['sales_total'],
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

    private function invoice(Client $client, string $externalId, float $total, string $name): void
    {
        FactInvoice::query()->create([
            'client_id' => $client->id,
            'source' => 'labit',
            'external_id' => $externalId,
            'issued_on' => now()->toDateString(),
            'total' => $total,
            'counterparty_name' => $name,
            'status' => 'emitida',
        ]);
    }
}
