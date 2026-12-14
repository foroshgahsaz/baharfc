<?php

namespace App\Services\Traffic;

final class TrafficDeviceDetector
{
    public function detect(?string $userAgent): string
    {
        $agent = mb_strtolower($userAgent ?? '');

        if ($agent === '') {
            return 'unknown';
        }

        if (str_contains($agent, 'ipad') || str_contains($agent, 'tablet')) {
            return 'tablet';
        }

        if (str_contains($agent, 'mobile') || str_contains($agent, 'android') || str_contains($agent, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }
}
