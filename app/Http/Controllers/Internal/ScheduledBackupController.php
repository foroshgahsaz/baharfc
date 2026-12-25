<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Support\Admin\BackupSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;

class ScheduledBackupController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $configured = BackupSchedule::cronToken();
        if ($configured === null) {
            abort(404);
        }

        $token = (string) ($request->query('token') ?? $request->header('X-Backup-Token'));
        if (! hash_equals($configured, $token)) {
            abort(403);
        }

        $exitCode = Artisan::call('baharfc:backup', ['--type' => 'all']);

        if ($exitCode !== 0) {
            return response('backup failed', 500);
        }

        BackupSchedule::recordSuccessfulRun();

        return response('ok', 200);
    }
}
