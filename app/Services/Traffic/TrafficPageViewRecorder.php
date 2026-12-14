<?php

namespace App\Services\Traffic;

use App\Enums\TrafficEntityType;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TrafficPageViewRecorder
{
    public function __construct(
        private TrafficStatsService $dailyStats,
        private TrafficSessionRecorder $sessions,
    ) {}

    /**
     * @param  array{type: TrafficEntityType, key: string}|null  $hit
     */
    public function record(
        Request $request,
        ?array $hit,
        Response $response,
        bool $recordDailyStat = true,
        bool $recordSession = true,
    ): void {
        if ($recordDailyStat && $hit !== null) {
            $this->dailyStats->record($hit['type'], $hit['key']);
        }

        if ($recordSession) {
            $this->sessions->record($request, $hit, $response);
        }
    }
}
