<?php

namespace Tests\Feature;

use App\Services\OperationalHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_liveness_is_public_dependency_free_and_secret_safe(): void
    {
        $response = $this->get('/health');

        $response
            ->assertOk()
            ->assertExactJson(['status' => 'ok'])
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=0', (string) $response->headers->get('Cache-Control'));
    }

    public function test_readiness_reports_only_coarse_dependency_statuses(): void
    {
        $this->assertTrue(Schema::hasTable('jobs'));
        $this->assertTrue(Schema::hasTable('failed_jobs'));
        Cache::put(OperationalHealthService::SCHEDULER_HEARTBEAT_KEY, now()->timestamp, 300);

        $this->get('/health/ready')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.scheduler', 'ok')
            ->assertJsonPath('checks.queue', 'ok')
            ->assertJsonMissingPath('checks.database.message')
            ->assertJsonMissingPath('checks.queue.pending');
    }

    public function test_readiness_fails_when_scheduler_heartbeat_is_stale(): void
    {
        Cache::put(
            OperationalHealthService::SCHEDULER_HEARTBEAT_KEY,
            now()->subMinutes(10)->timestamp,
            300,
        );

        $this->get('/health/ready')
            ->assertStatus(503)
            ->assertJsonPath('status', 'unhealthy')
            ->assertJsonPath('checks.scheduler', 'failed');
    }

    public function test_readiness_and_operator_command_fail_for_a_failed_queue_job(): void
    {
        Cache::put(OperationalHealthService::SCHEDULER_HEARTBEAT_KEY, now()->timestamp, 300);
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'Synthetic test failure',
            'failed_at' => now(),
        ]);

        $this->get('/health/ready')
            ->assertStatus(503)
            ->assertJsonPath('checks.queue', 'failed')
            ->assertJsonMissingPath('checks.queue.failed');

        $this->artisan('ops:health')
            ->expectsOutput('database: Database connection is available.')
            ->expectsOutput('scheduler: Scheduler heartbeat is current.')
            ->expectsOutput('queue: Queue requires attention.')
            ->assertFailed();
    }

    public function test_authentication_pages_are_not_browser_cacheable(): void
    {
        $response = $this->get('/login');

        $response
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires');

        foreach (['no-store', 'no-cache', 'must-revalidate', 'private', 'max-age=0'] as $directive) {
            $this->assertStringContainsString($directive, (string) $response->headers->get('Cache-Control'));
        }
    }
}
