<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_application_and_database_status(): void
    {
        $response = $this->get(route('health'));

        $response
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('application', config('app.name'))
            ->assertJsonPath('checks.database.status', 'ok')
            ->assertJsonStructure([
                'status',
                'application',
                'version',
                'environment',
                'timestamp',
                'checks' => [
                    'database' => ['status', 'latency_ms'],
                ],
            ])
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control');

        $this->assertStringContainsString('+07:00', $response->json('timestamp'));
    }

    public function test_health_endpoint_does_not_expose_database_credentials(): void
    {
        $connection = config('database.connections.pgsql');

        $response = $this->get(route('health'));

        $response->assertOk();

        $this->assertNotEmpty($connection['password']);
        $response->assertDontSee($connection['password']);
        $response->assertDontSee($connection['username']);
        $response->assertDontSee($connection['host']);
    }

    public function test_health_endpoint_returns_service_unavailable_when_database_is_down(): void
    {
        $originalDatabase = config('database.connections.pgsql.database');

        config()->set('database.connections.pgsql.database', 'sim_serti_missing_database');
        DB::purge('pgsql');

        try {
            $this->get(route('health'))
                ->assertStatus(503)
                ->assertJsonPath('status', 'degraded')
                ->assertJsonPath('checks.database.status', 'error');
        } finally {
            config()->set('database.connections.pgsql.database', $originalDatabase);
            DB::purge('pgsql');
        }
    }

    public function test_versioned_api_health_endpoint_is_available(): void
    {
        $this->get('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database.status', 'ok');
    }
}
