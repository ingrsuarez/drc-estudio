<?php

namespace Tests\Feature\Warehouse;

use App\Jobs\SyncClientConnectionJob;
use App\Models\Client;
use App\Models\ClientConnection;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScheduledLabitSyncTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'llave-super-secreta';

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_active_labit_connection_is_queued(): void
    {
        $connection = $this->connection('labit', true);

        $this->artisan('connections:sync-scheduled')
            ->expectsOutput('Conexiones Labit encoladas: 1')
            ->assertSuccessful();

        Queue::assertPushed(SyncClientConnectionJob::class, function (SyncClientConnectionJob $job) use ($connection) {
            return $job->connectionId === $connection->id;
        });
    }

    public function test_inactive_labit_connection_is_skipped(): void
    {
        $this->connection('labit', false);

        $this->artisan('connections:sync-scheduled')
            ->expectsOutput('Conexiones Labit encoladas: 0')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_other_connector_is_skipped(): void
    {
        $this->connection('csv', true);

        $this->artisan('connections:sync-scheduled')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_output_does_not_contain_the_api_key(): void
    {
        $this->connection('labit', true);

        $this->artisan('connections:sync-scheduled')
            ->doesntExpectOutputToContain(self::API_KEY)
            ->assertSuccessful();
    }

    public function test_schedule_runs_at_six_in_argentina(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'connections:sync-scheduled'));

        $this->assertNotNull($event);
        $this->assertSame('0 6 * * *', $event->expression);
        $this->assertSame('America/Argentina/Buenos_Aires', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);

        Artisan::call('schedule:list', [
            '--timezone' => 'America/Argentina/Buenos_Aires',
            '--json' => true,
        ]);

        $tasks = json_decode(Artisan::output(), true);
        $task = collect($tasks)->first(fn (array $task) => str_contains($task['command'], 'connections:sync-scheduled'));

        $this->assertNotNull($task);
        $this->assertSame('0 6 * * *', $task['expression']);
        $this->assertSame('America/Argentina/Buenos_Aires', $task['timezone']);
        $this->assertStringContainsString('06:00', $task['next_due_date']);
    }

    private function connection(string $connector, bool $active): ClientConnection
    {
        $client = Client::query()->create([
            'name' => 'Cliente '.$connector,
            'slug' => 'cliente-'.$connector,
            'status' => 'active',
        ]);

        return $client->connections()->create([
            'connector' => $connector,
            'name' => 'Origen '.$connector,
            'is_active' => $active,
            'status' => 'idle',
            'config' => [
                'base_url' => 'https://labit.example/'.self::API_KEY,
                'api_key' => self::API_KEY,
            ],
        ]);
    }
}
