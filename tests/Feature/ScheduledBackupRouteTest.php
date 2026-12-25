<?php

namespace Tests\Feature;

use App\Support\Admin\BackupSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ScheduledBackupRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_cron_route_requires_token_config(): void
    {
        config(['backup.cron_token' => null]);

        $this->get(route('internal.cron.backup', ['token' => 'x']))->assertNotFound();
    }

    public function test_backup_cron_route_runs_command_with_valid_token(): void
    {
        config(['backup.cron_token' => 'secret-token']);

        Artisan::shouldReceive('call')
            ->once()
            ->with('baharfc:backup', ['--type' => 'all'])
            ->andReturn(0);

        Cache::flush();

        $this->get(route('internal.cron.backup', ['token' => 'secret-token']))
            ->assertOk()
            ->assertSee('ok');

        $this->assertNotNull(BackupSchedule::lastSuccessfulRunAt());
    }

    public function test_backup_cron_route_rejects_invalid_token(): void
    {
        config(['backup.cron_token' => 'secret-token']);

        $this->get(route('internal.cron.backup', ['token' => 'wrong']))->assertForbidden();
    }
}
