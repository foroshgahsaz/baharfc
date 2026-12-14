<?php

namespace App\Services\Traffic;

use App\Enums\TrafficEntityType;
use App\Models\TrafficSession;
use App\Models\TrafficSessionHit;
use App\Support\SchemaGuard;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class TrafficSessionRecorder
{
    public function __construct(
        private TrafficReferrerClassifier $referrers,
        private TrafficDeviceDetector $devices,
    ) {}

    /**
     * @param  array{type: TrafficEntityType, key: string}|null  $hit
     */
    public function record(Request $request, ?array $hit, Response $response): void
    {
        if (! SchemaGuard::hasTable('traffic_sessions')) {
            return;
        }

        $path = '/'.ltrim($request->path(), '/');
        if ($path === '/') {
            $path = '/';
        }

        $now = now();
        $idleMinutes = (int) config('shop.traffic.session_idle_minutes', 30);
        $cookieName = (string) config('shop.traffic.session_cookie', 'bahar_tr_visit');

        $sessionId = $request->cookie($cookieName);
        $session = $this->findActiveSession($sessionId, $idleMinutes, $now);

        if ($session === null) {
            $session = $this->startSession($request, $path, $now);
            $sessionId = $session->id;
        }

        $this->appendHit($session, $path, $hit, $now);

        if ($request->user() !== null && $session->user_id === null) {
            $session->update(['user_id' => $request->user()->id]);
        }

        Cookie::queue(
            cookie(
                name: $cookieName,
                value: $sessionId,
                minutes: 60 * 24 * 30,
                path: '/',
                secure: $request->isSecure(),
                httpOnly: true,
                sameSite: 'lax',
            ),
        );
    }

    public function appendDurationToLastHit(string $sessionId, int $extraSeconds): void
    {
        if (! SchemaGuard::hasTable('traffic_session_hits') || $extraSeconds <= 0) {
            return;
        }

        $session = TrafficSession::query()->find($sessionId);
        if ($session === null) {
            return;
        }

        /** @var TrafficSessionHit|null $lastHit */
        $lastHit = $session->hits()->orderByDesc('viewed_at')->first();
        if ($lastHit === null) {
            return;
        }

        $extraSeconds = min($extraSeconds, 7200);
        $newDuration = (int) ($lastHit->duration_seconds ?? 0) + $extraSeconds;
        $lastHit->update(['duration_seconds' => $newDuration]);

        $session->update([
            'last_activity_at' => now(),
            'total_duration_seconds' => (int) $session->total_duration_seconds + $extraSeconds,
        ]);
    }

    private function findActiveSession(?string $sessionId, int $idleMinutes, Carbon $now): ?TrafficSession
    {
        if (! is_string($sessionId) || $sessionId === '') {
            return null;
        }

        $session = TrafficSession::query()->find($sessionId);
        if ($session === null) {
            return null;
        }

        if ($session->last_activity_at->lt($now->copy()->subMinutes($idleMinutes))) {
            return null;
        }

        return $session;
    }

    private function startSession(Request $request, string $landingPath, Carbon $now): TrafficSession
    {
        $meta = $this->referrers->classify($request);

        return TrafficSession::query()->create([
            'id' => (string) Str::uuid(),
            'started_at' => $now,
            'last_activity_at' => $now,
            'referrer' => $meta['referrer'],
            'referrer_host' => $meta['referrer_host'],
            'source' => $meta['source'],
            'utm_source' => $meta['utm_source'],
            'utm_medium' => $meta['utm_medium'],
            'utm_campaign' => $meta['utm_campaign'],
            'device_type' => $this->devices->detect($request->userAgent()),
            'user_id' => $request->user()?->id,
            'landing_path' => mb_substr($landingPath, 0, 500),
            'exit_path' => mb_substr($landingPath, 0, 500),
            'hits_count' => 0,
            'total_duration_seconds' => 0,
        ]);
    }

    /**
     * @param  array{type: TrafficEntityType, key: string}|null  $hit
     */
    private function appendHit(TrafficSession $session, string $path, ?array $hit, Carbon $now): void
    {
        /** @var TrafficSessionHit|null $previous */
        $previous = $session->hits()->orderByDesc('viewed_at')->first();
        if ($previous !== null) {
            $seconds = (int) max(0, $previous->viewed_at->diffInSeconds($now));
            $seconds = min($seconds, 3600);
            if ($previous->duration_seconds === null) {
                $previous->update(['duration_seconds' => $seconds]);
                $session->increment('total_duration_seconds', $seconds);
            }
        }

        TrafficSessionHit::query()->create([
            'traffic_session_id' => $session->id,
            'viewed_at' => $now,
            'path' => mb_substr($path, 0, 500),
            'entity_type' => $hit['type'] ?? null,
            'entity_key' => isset($hit['key']) ? mb_substr((string) $hit['key'], 0, 191) : null,
        ]);

        $session->increment('hits_count');
        $session->update([
            'last_activity_at' => $now,
            'exit_path' => mb_substr($path, 0, 500),
        ]);
    }
}
