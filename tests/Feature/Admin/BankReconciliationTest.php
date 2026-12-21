<?php

namespace Tests\Feature\Admin;

use App\Models\BankReconciliation;
use App\Models\Client;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactPayment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_studio_sees_the_candidate_of_the_same_client_only(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $this->credit($client, '200.00', '2026-12-10');
        $this->collection($client, '200.00', '2026-12-11', 'Cobro A');
        $this->collection($other, '200.00', '2026-12-11', 'Cobro B');

        $this->actingAs($this->studio())
            ->get(route('admin.clients.reconciliation', ['client' => $client, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('$ 200,00')
            ->assertSee('Cobro A')
            ->assertSee('Sin conciliar')
            ->assertDontSee('Cobro B');
    }

    public function test_studio_can_confirm_a_match(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $movement = $this->credit($client, '200.00', '2026-12-10');
        $collection = $this->collection($client, '200.00', '2026-12-11', 'Cobro A');

        $this->actingAs($this->studio())
            ->post(route('admin.clients.reconciliation.store', $client), [
                'fact_bank_movement_id' => $movement->id,
                'match_type' => 'collection',
                'match_id' => $collection->id,
                'month' => '2026-12',
            ])
            ->assertRedirect(route('admin.clients.reconciliation', ['client' => $client, 'month' => '2026-12']));

        $this->assertDatabaseHas('bank_reconciliations', [
            'client_id' => $client->id,
            'fact_bank_movement_id' => $movement->id,
            'match_type' => 'collection',
            'match_id' => $collection->id,
        ]);

        $this->actingAs($this->studio())
            ->get(route('admin.clients.reconciliation', ['client' => $client, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Conciliado')
            ->assertSee('Movimiento conciliado.');
    }

    public function test_cannot_match_another_clients_collection(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $other = $this->client('Cliente B', 'cliente-b');
        $movement = $this->credit($client, '200.00', '2026-12-10');
        $foreign = $this->collection($other, '200.00', '2026-12-11', 'Cobro B');

        $this->actingAs($this->studio())
            ->post(route('admin.clients.reconciliation.store', $client), [
                'fact_bank_movement_id' => $movement->id,
                'match_type' => 'collection',
                'match_id' => $foreign->id,
                'month' => '2026-12',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('bank_reconciliations', 0);
    }

    public function test_client_admin_cannot_open_the_screen(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');

        foreach (['client_admin', 'client_viewer', 'agent'] as $role) {
            $user = User::factory()->create(['client_id' => $client->id]);
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('admin.clients.reconciliation', $client))
                ->assertForbidden();
        }
    }

    public function test_studio_can_undo_a_match(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $movement = $this->credit($client, '200.00', '2026-12-10');
        $collection = $this->collection($client, '200.00', '2026-12-11', 'Cobro A');

        $link = BankReconciliation::query()->create([
            'client_id' => $client->id,
            'fact_bank_movement_id' => $movement->id,
            'match_type' => 'collection',
            'match_id' => $collection->id,
        ]);

        $this->actingAs($this->studio())
            ->delete(route('admin.clients.reconciliation.destroy', [$client, $link]).'?month=2026-12')
            ->assertRedirect(route('admin.clients.reconciliation', ['client' => $client, 'month' => '2026-12']));

        $this->assertDatabaseCount('bank_reconciliations', 0);

        $this->actingAs($this->studio())
            ->get(route('admin.clients.reconciliation', ['client' => $client, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Sin conciliar')
            ->assertSee('Conciliación deshecha.');
    }

    public function test_a_different_amount_is_not_suggested(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $this->credit($client, '200.00', '2026-12-10');
        $this->collection($client, '150.00', '2026-12-11', 'Cobro distinto');

        $this->actingAs($this->studio())
            ->get(route('admin.clients.reconciliation', ['client' => $client, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Sin conciliar')
            ->assertDontSee('Confirmar cobranza Cobro distinto');
    }

    public function test_a_debit_suggests_the_payment_not_the_collection(): void
    {
        $client = $this->client('Cliente A', 'cliente-a');
        $this->debit($client, '80.00', '2026-12-10');
        $this->payment($client, '80.00', '2026-12-10', 'Pago A');
        $this->collection($client, '80.00', '2026-12-10', 'Cobro A');

        $this->actingAs($this->studio())
            ->get(route('admin.clients.reconciliation', ['client' => $client, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Confirmar pago Pago A')
            ->assertDontSee('Confirmar cobranza Cobro A');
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

    private function credit(Client $client, string $amount, string $movedOn): FactBankMovement
    {
        return FactBankMovement::query()->create([
            'client_id' => $client->id,
            'source' => 'csv',
            'external_id' => 'bank-c-'.$client->id.'-'.$amount,
            'moved_on' => $movedOn,
            'account_name' => 'Cuenta A',
            'debit' => 0,
            'credit' => $amount,
            'currency' => 'ARS',
        ]);
    }

    private function debit(Client $client, string $amount, string $movedOn): FactBankMovement
    {
        return FactBankMovement::query()->create([
            'client_id' => $client->id,
            'source' => 'csv',
            'external_id' => 'bank-d-'.$client->id.'-'.$amount,
            'moved_on' => $movedOn,
            'account_name' => 'Cuenta A',
            'debit' => $amount,
            'credit' => 0,
            'currency' => 'ARS',
        ]);
    }

    private function collection(Client $client, string $amount, string $collectedOn, string $party): FactCollection
    {
        return FactCollection::query()->create([
            'client_id' => $client->id,
            'source' => 'csv',
            'external_id' => 'col-'.$client->id.'-'.$party,
            'collected_on' => $collectedOn,
            'amount' => $amount,
            'currency' => 'ARS',
            'counterparty_name' => $party,
        ]);
    }

    private function payment(Client $client, string $amount, string $paidOn, string $party): FactPayment
    {
        return FactPayment::query()->create([
            'client_id' => $client->id,
            'source' => 'csv',
            'external_id' => 'pay-'.$client->id.'-'.$party,
            'paid_on' => $paidOn,
            'amount' => $amount,
            'currency' => 'ARS',
            'counterparty_name' => $party,
        ]);
    }
}
