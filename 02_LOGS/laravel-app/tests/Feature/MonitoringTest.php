<?php

namespace Tests\Feature;

use App\Models\MonitoringLog;
use App\Models\User;
use App\Services\MonitoringLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_unexpected_exception_and_http_request_share_a_request_id(): void
    {
        Route::get('/api/testing/unexpected-error', function () {
            throw new RuntimeException('Private diagnostic message.');
        });

        $response = $this->getJson('/api/testing/unexpected-error');

        $response->assertStatus(500)
            ->assertJson([
                'message' => 'Ocurrió un error interno del servidor.',
            ])
            ->assertHeader('X-Request-ID');

        $requestLog = MonitoringLog::where('event_type', 'http.request')->latest('id')->firstOrFail();
        $exceptionLog = MonitoringLog::where('event_type', 'http.exception')->latest('id')->firstOrFail();

        $this->assertSame($requestLog->request_id, $exceptionLog->request_id);
        $this->assertSame('RuntimeException', class_basename($exceptionLog->context['exception_class']));
        $this->assertStringNotContainsString('Private diagnostic message', $exceptionLog->message);
    }

    public function test_sensitive_context_is_redacted_and_repeated_errors_generate_one_alert(): void
    {
        $service = app(MonitoringLogService::class);

        foreach (range(1, 3) as $number) {
            $service->record('ERROR', 'integration.failed', 'Integration failed.', [
                'endpoint' => '/api/integrations',
                'context' => [
                    'password' => 'never-store-this',
                    'nested' => ['access_token' => 'never-store-this-either'],
                ],
            ]);
        }

        $error = MonitoringLog::where('event_type', 'integration.failed')->firstOrFail();

        $this->assertSame('[REDACTED]', $error->context['password']);
        $this->assertSame('[REDACTED]', $error->context['nested']['access_token']);
        $this->assertSame(1, MonitoringLog::where('event_type', 'alert.recurrent')->count());

        $service->record('CRITICAL', 'system.storage.failed', 'Storage service failed.');
        $this->assertSame(1, MonitoringLog::where('event_type', 'alert.critical')->count());
    }

    public function test_admin_can_filter_logs_and_view_statistics_while_regular_user_is_denied(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $regularUser = User::factory()->create(['role' => 'user']);

        app(MonitoringLogService::class)->record('WARNING', 'auth.login.failed', 'Failed login attempt.');

        $this->getJson('/api/monitoring/logs')->assertUnauthorized();

        Sanctum::actingAs($admin);
        $this->getJson('/api/monitoring/logs?level=WARNING&event_type=auth.login.failed&per_page=5')
            ->assertOk()
            ->assertJsonPath('data.0.event_type', 'auth.login.failed');
        $this->getJson('/api/monitoring/statistics')->assertOk()
            ->assertJsonStructure(['data' => ['total_requests', 'by_level']]);
        $this->getJson('/api/monitoring/alerts')->assertOk();

        Sanctum::actingAs($regularUser);
        $this->getJson('/api/monitoring/logs')->assertForbidden();
        $this->getJson('/api/monitoring/statistics')->assertForbidden();
        $this->getJson('/api/monitoring/alerts')->assertForbidden();
    }

    public function test_health_endpoint_reports_server_and_database_status(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'server' => 'ok',
                'database' => 'ok',
            ]);
    }

    public function test_purge_command_is_a_dry_run_unless_force_is_used(): void
    {
        config()->set('monitoring.log_retention_days', 30);

        $oldLog = MonitoringLog::create([
            'level' => 'INFO',
            'event_type' => 'system.old',
            'message' => 'Old record.',
        ]);
        MonitoringLog::whereKey($oldLog->id)->update([
            'created_at' => now()->subDays(31),
            'updated_at' => now()->subDays(31),
        ]);
        $recentLog = MonitoringLog::create([
            'level' => 'INFO',
            'event_type' => 'system.recent',
            'message' => 'Recent record.',
        ]);

        $this->artisan('monitoring:purge')
            ->assertExitCode(0);
        $this->assertDatabaseHas('monitoring_logs', ['id' => $oldLog->id]);

        $this->artisan('monitoring:purge', ['--force' => true])
            ->assertExitCode(0);
        $this->assertDatabaseMissing('monitoring_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('monitoring_logs', ['id' => $recentLog->id]);
    }
}
