<?php

namespace App\Services\Traffic;

use App\Enums\TrafficEntityType;
use App\Enums\TrafficReferrerSource;
use App\Models\TrafficSession;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class TrafficSessionAnalyticsService
{
    public function __construct(
        private TrafficStatsService $labels,
    ) {}

    public function uniqueSessionsBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) TrafficSession::query()
            ->whereBetween('started_at', [$from, $to])
            ->count();
    }

    public function avgPagesPerSession(CarbonInterface $from, CarbonInterface $to): float
    {
        $avg = TrafficSession::query()
            ->whereBetween('started_at', [$from, $to])
            ->avg('hits_count');

        return round((float) $avg, 2);
    }

    public function avgSessionDurationSeconds(CarbonInterface $from, CarbonInterface $to): int
    {
        $avg = TrafficSession::query()
            ->whereBetween('started_at', [$from, $to])
            ->avg('total_duration_seconds');

        return (int) round((float) $avg);
    }

    public function bounceRatePercent(CarbonInterface $from, CarbonInterface $to): float
    {
        $total = $this->uniqueSessionsBetween($from, $to);
        if ($total === 0) {
            return 0.0;
        }

        $bounces = (int) TrafficSession::query()
            ->whereBetween('started_at', [$from, $to])
            ->where('hits_count', '<=', 1)
            ->count();

        return round(($bounces / $total) * 100, 1);
    }

    /**
     * @return Collection<int, object{source: TrafficReferrerSource, sessions: int}>
     */
    public function sessionsBySource(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return TrafficSession::query()
            ->selectRaw('source, COUNT(*) as session_count')
            ->whereBetween('started_at', [$from, $to])
            ->groupBy('source')
            ->orderByDesc('session_count')
            ->get()
            ->map(function ($row) {
                $rawSource = (string) ($row->getAttributes()['source'] ?? '');
                $row->source = TrafficReferrerSource::tryFrom($rawSource)
                    ?? TrafficReferrerSource::Direct;

                return $row;
            });
    }

    /**
     * @return Collection<int, object{referrer_host: string, sessions: int}>
     */
    public function topReferrerHosts(CarbonInterface $from, CarbonInterface $to, int $limit = 12): Collection
    {
        return TrafficSession::query()
            ->selectRaw('referrer_host, COUNT(*) as session_count')
            ->whereBetween('started_at', [$from, $to])
            ->whereNotNull('referrer_host')
            ->whereNotIn('source', [
                TrafficReferrerSource::Direct->value,
                TrafficReferrerSource::Internal->value,
            ])
            ->groupBy('referrer_host')
            ->orderByDesc('session_count')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, object{landing_path: string, sessions: int}>
     */
    public function topLandingPaths(CarbonInterface $from, CarbonInterface $to, int $limit = 10): Collection
    {
        return TrafficSession::query()
            ->selectRaw('landing_path, COUNT(*) as session_count')
            ->whereBetween('started_at', [$from, $to])
            ->groupBy('landing_path')
            ->orderByDesc('session_count')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, TrafficSession>
     */
    public function recentSessions(CarbonInterface $from, CarbonInterface $to, int $limit = 25): Collection
    {
        return TrafficSession::query()
            ->with(['hits', 'user:id,name,email'])
            ->whereBetween('started_at', [$from, $to])
            ->orderByDesc('started_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, object{device_type: string, sessions: int}>
     */
    public function sessionsByDevice(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return TrafficSession::query()
            ->selectRaw('device_type, COUNT(*) as session_count')
            ->whereBetween('started_at', [$from, $to])
            ->groupBy('device_type')
            ->orderByDesc('session_count')
            ->get();
    }

    public function hitLabel(?TrafficEntityType $type, ?string $key): string
    {
        if ($type === null || $key === null || $key === '') {
            return '—';
        }

        return $this->labels->labelFor($type, $key);
    }

    public function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds.' ثانیه';
        }

        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;
        if ($minutes < 60) {
            return $rest > 0 ? "{$minutes} دقیقه و {$rest} ثانیه" : "{$minutes} دقیقه";
        }

        $hours = intdiv($minutes, 60);
        $minutes = $minutes % 60;

        return "{$hours} ساعت و {$minutes} دقیقه";
    }

    public function deviceLabel(string $device): string
    {
        return match ($device) {
            'mobile' => 'موبایل',
            'desktop' => 'دسکتاپ',
            'tablet' => 'تبلت',
            default => 'نامشخص',
        };
    }
}
