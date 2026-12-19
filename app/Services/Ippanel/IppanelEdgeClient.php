<?php

namespace App\Services\Ippanel;

use App\Support\PhoneNumber;
use App\Support\ShopSmsConfig;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;
use Ippanel\Client as SdkClient;

final class IppanelEdgeClient
{
    /**
     * SDK انتظار پایهٔ `…/v1/api` دارد؛ در مستندات Edge often فقط `…/v1` نوشته می‌شود.
     */
    public static function normalizeBaseUrl(?string $baseUrl): string
    {
        $url = rtrim(trim((string) ($baseUrl ?: SdkClient::DEFAULT_BASE_URL)), '/');

        if (preg_match('#/v1$#', $url)) {
            return $url.'/api';
        }

        return $url;
    }

    /**
     * @return list<string>
     */
    public function listAuthorizedLines(ShopSmsConfig $config, bool $useCache = true): array
    {
        if (! filled($config->apiKey)) {
            return [];
        }

        $cacheKey = 'ippanel:lines:'.hash('sha256', (string) $config->apiKey.(string) $config->baseUrl);

        if ($useCache) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $url = self::normalizeBaseUrl($config->baseUrl).'/number/numbers?page=1&per_page=100';

        $http = new HttpClient([
            'timeout' => 15,
            'headers' => [
                'Authorization' => (string) $config->apiKey,
                'Accept' => 'application/json',
            ],
        ]);

        try {
            $response = $http->get($url);
        } catch (GuzzleException) {
            return [];
        }

        $payload = json_decode((string) $response->getBody(), true);
        if (! is_array($payload)) {
            return [];
        }

        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
        if (($meta['status'] ?? false) !== true) {
            return [];
        }

        $lines = [];

        foreach ($payload['data'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $raw = isset($row['number']) ? trim((string) $row['number']) : '';
            if ($raw === '') {
                continue;
            }

            $lines[] = PhoneNumber::normalizeIppanelLine($raw) ?? $raw;
        }

        $lines = array_values(array_unique($lines));

        if ($lines !== []) {
            Cache::put($cacheKey, $lines, now()->addMinutes(10));
        }

        return $lines;
    }
}