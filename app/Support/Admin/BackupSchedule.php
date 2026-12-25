<?php

namespace App\Support\Admin;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

final class BackupSchedule
{
    public const CACHE_KEY_LAST_SUCCESS = 'baharfc.backup.last_success_at';

    public static function recordSuccessfulRun(): void
    {
        Cache::forever(self::CACHE_KEY_LAST_SUCCESS, now()->toIso8601String());
    }

    public static function lastSuccessfulRunAt(): ?Carbon
    {
        $value = Cache::get(self::CACHE_KEY_LAST_SUCCESS);

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function dailyTime(): string
    {
        $time = (string) config('backup.schedule_time', '03:20');
        if (preg_match('/^\d{1,2}:\d{2}$/', $time) !== 1) {
            return '03:20';
        }

        return $time;
    }

    public static function cronToken(): ?string
    {
        $token = config('backup.cron_token');

        return filled($token) ? (string) $token : null;
    }

    public static function isAutomaticRunStale(): bool
    {
        $last = self::lastSuccessfulRunAt();
        if ($last === null) {
            return true;
        }

        return $last->lt(now()->subHours(36));
    }
}
