<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\TaxDueDate;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaxDueCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_client_sees_only_the_dates_for_their_cuit_ending(): void
    {
        $client = $this->client('Cliente A', 'cliente-a', '30-12345678-4');
        $other = $this->client('Cliente B', 'cliente-b', '30-12345678-5');
        $viewer = $this->clientUser($client, 'client_viewer');
        $future = Carbon::now('America/Argentina/Buenos_Aires')->addDays(7)->toDateString();
        $past = Carbon::now('America/Argentina/Buenos_Aires')->subDay()->toDateString();

        $this->actingAs($this->studio())
            ->from(route('admin.tax-dues.index'))
            ->post(route('admin.tax-dues.store'), [
                'authority' => 'arca',
                'cuit_ending' => 10,
                'due_on' => $future,
                'title' => 'Invalido',
            ])
            ->assertRedirect(route('admin.tax-dues.index'))
            ->assertSessionHasErrors('cuit_ending');

        $this->assertDatabaseMissing('tax_due_dates', ['title' => 'Invalido']);

        $this->actingAs($this->studio())
            ->post(route('admin.tax-dues.store'), [
                'authority' => 'arca',
                'cuit_ending' => 4,
                'due_on' => $future,
                'title' => 'IVA',
            ])
            ->assertRedirect(route('admin.tax-dues.index'));

        $this->actingAs($this->studio())
            ->post(route('admin.tax-dues.store'), [
                'authority' => 'dpr',
                'cuit_ending' => 5,
                'due_on' => $future,
                'title' => 'Ganancias',
            ])
            ->assertRedirect(route('admin.tax-dues.index'));

        $this->actingAs($this->studio())
            ->post(route('admin.tax-dues.store'), [
                'authority' => 'convenio',
                'cuit_ending' => 4,
                'due_on' => $past,
                'title' => 'Atrasado',
            ])
            ->assertRedirect(route('admin.tax-dues.index'));

        $this->actingAs($viewer)
            ->get(route('tax-dues.index'))
            ->assertOk()
            ->assertSee('IVA')
            ->assertSee('ARCA')
            ->assertDontSee('Ganancias')
            ->assertDontSee('Atrasado');

        $this->actingAs($viewer)
            ->get(route('tax-dues.index', ['client' => $other->id]))
            ->assertOk()
            ->assertSee('IVA')
            ->assertDontSee('Ganancias');

        $this->actingAs($this->studio())
            ->get(route('tax-dues.index'))
            ->assertOk()
            ->assertSee('Elegí un cliente para ver sus vencimientos.')
            ->assertDontSee('IVA')
            ->assertDontSee('Ganancias');

        $this->actingAs($this->studio())
            ->get(route('tax-dues.index', ['client' => $client->id]))
            ->assertOk()
            ->assertSee('IVA')
            ->assertSee('ARCA')
            ->assertDontSee('Ganancias')
            ->assertDontSee('Atrasado');
    }

    public function test_client_without_cuit_does_not_see_other_endings(): void
    {
        $client = $this->client('Sin CUIT', 'sin-cuit', null);
        $viewer = $this->clientUser($client, 'client_viewer');

        TaxDueDate::query()->create([
            'authority' => 'arca',
            'cuit_ending' => 4,
            'due_on' => Carbon::now('America/Argentina/Buenos_Aires')->addDay()->toDateString(),
            'title' => 'Ajena',
        ]);

        $this->actingAs($viewer)
            ->get(route('tax-dues.index'))
            ->assertOk()
            ->assertSee('El estudio tiene que cargar el CUIT.')
            ->assertDontSee('Ajena');

        $this->actingAs($this->studio())
            ->get(route('tax-dues.index', ['client' => $client->id]))
            ->assertOk()
            ->assertSee('El estudio tiene que cargar el CUIT.')
            ->assertDontSee('Ajena');
    }

    public function test_client_admin_cannot_create_or_delete(): void
    {
        $client = $this->client('Cliente A', 'cliente-a', '30-12345678-4');
        $admin = $this->clientUser($client, 'client_admin');
        $due = TaxDueDate::query()->create([
            'authority' => 'arca',
            'cuit_ending' => 4,
            'due_on' => Carbon::now('America/Argentina/Buenos_Aires')->addDay()->toDateString(),
            'title' => 'IVA',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tax-dues.store'), [
                'authority' => 'arca',
                'cuit_ending' => 4,
                'due_on' => Carbon::now('America/Argentina/Buenos_Aires')->addDays(3)->toDateString(),
                'title' => 'No permitido',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.tax-dues.destroy', $due))
            ->assertForbidden();

        $this->assertDatabaseHas('tax_due_dates', ['title' => 'IVA']);
        $this->assertDatabaseMissing('tax_due_dates', ['title' => 'No permitido']);
    }

    public function test_deleting_a_date_removes_it_from_the_client_screen(): void
    {
        $client = $this->client('Cliente A', 'cliente-a', '30-12345678-4');
        $viewer = $this->clientUser($client, 'client_viewer');
        $due = TaxDueDate::query()->create([
            'authority' => 'convenio',
            'cuit_ending' => 4,
            'due_on' => Carbon::now('America/Argentina/Buenos_Aires')->addDays(2)->toDateString(),
            'title' => 'Convenio',
        ]);

        $this->actingAs($viewer)
            ->get(route('tax-dues.index'))
            ->assertOk()
            ->assertSee('Convenio')
            ->assertSee('Convenio Multilateral');

        $this->actingAs($this->studio())
            ->delete(route('admin.tax-dues.destroy', $due))
            ->assertRedirect(route('admin.tax-dues.index'));

        $this->actingAs($viewer)
            ->get(route('tax-dues.index'))
            ->assertOk()
            ->assertDontSee('Convenio Multilateral');
    }

    private function studio(): User
    {
        $user = User::factory()->create(['client_id' => null]);
        $user->assignRole('super_admin');

        return $user;
    }

    private function client(string $name, string $slug, ?string $cuit): Client
    {
        return Client::query()->create([
            'name' => $name,
            'slug' => $slug,
            'cuit' => $cuit,
            'status' => 'active',
        ]);
    }

    private function clientUser(Client $client, string $role): User
    {
        $user = User::factory()->create([
            'client_id' => $client->id,
            'email' => $role.'@'.$client->slug.'.test',
        ]);
        $user->assignRole($role);

        return $user;
    }
}
