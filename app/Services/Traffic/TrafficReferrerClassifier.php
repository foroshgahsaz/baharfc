<?php

namespace App\Services\Traffic;

use App\Enums\TrafficReferrerSource;
use Illuminate\Http\Request;

final class TrafficReferrerClassifier
{
    /**
     * @return array{
     *   source: TrafficReferrerSource,
     *   referrer: ?string,
     *   referrer_host: ?string,
     *   utm_source: ?string,
     *   utm_medium: ?string,
     *   utm_campaign: ?string,
     * }
     */
    public function classify(Request $request): array
    {
        $utmSource = $request->string('utm_source')->trim()->toString();
        $utmMedium = $request->string('utm_medium')->trim()->toString();
        $utmCampaign = $request->string('utm_campaign')->trim()->toString();

        if ($utmSource !== '') {
            return [
                'source' => TrafficReferrerSource::Campaign,
                'referrer' => $this->truncateReferrer($request->header('Referer')),
                'referrer_host' => $this->hostFromUrl($request->header('Referer')),
                'utm_source' => mb_substr($utmSource, 0, 120) ?: null,
                'utm_medium' => mb_substr($utmMedium, 0, 120) ?: null,
                'utm_campaign' => mb_substr($utmCampaign, 0, 191) ?: null,
            ];
        }

        $referrer = $this->truncateReferrer($request->header('Referer'));
        $host = $this->hostFromUrl($referrer);
        $appHost = $request->getHost();

        if ($referrer === null || $host === null) {
            return [
                'source' => TrafficReferrerSource::Direct,
                'referrer' => null,
                'referrer_host' => null,
                'utm_source' => null,
                'utm_medium' => null,
                'utm_campaign' => null,
            ];
        }

        if ($host === $appHost || str_ends_with($host, '.'.$appHost)) {
            return [
                'source' => TrafficReferrerSource::Internal,
                'referrer' => $referrer,
                'referrer_host' => $host,
                'utm_source' => null,
                'utm_medium' => null,
                'utm_campaign' => null,
            ];
        }

        if ($this->isOrganicSearchHost($host)) {
            return [
                'source' => TrafficReferrerSource::OrganicSearch,
                'referrer' => $referrer,
                'referrer_host' => $host,
                'utm_source' => null,
                'utm_medium' => null,
                'utm_campaign' => null,
            ];
        }

        if ($this->isSocialHost($host)) {
            return [
                'source' => TrafficReferrerSource::Social,
                'referrer' => $referrer,
                'referrer_host' => $host,
                'utm_source' => null,
                'utm_medium' => null,
                'utm_campaign' => null,
            ];
        }

        return [
            'source' => TrafficReferrerSource::Referral,
            'referrer' => $referrer,
            'referrer_host' => $host,
            'utm_source' => null,
            'utm_medium' => null,
            'utm_campaign' => null,
        ];
    }

    private function truncateReferrer(?string $referrer): ?string
    {
        if ($referrer === null || trim($referrer) === '') {
            return null;
        }

        return mb_substr(trim($referrer), 0, 500);
    }

    private function hostFromUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? mb_strtolower($host) : null;
    }

    private function isOrganicSearchHost(string $host): bool
    {
        $needles = [
            'google.',
            'bing.com',
            'yahoo.',
            'duckduckgo.com',
            'yandex.',
            'search.brave.com',
            'ecosia.org',
        ];

        foreach ($needles as $needle) {
            if (str_contains($host, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function isSocialHost(string $host): bool
    {
        $needles = [
            'instagram.com',
            'facebook.com',
            'fb.com',
            't.co',
            'twitter.com',
            'x.com',
            'linkedin.com',
            'telegram.org',
            't.me',
            'wa.me',
            'whatsapp.com',
            'pinterest.',
            'tiktok.com',
        ];

        foreach ($needles as $needle) {
            if (str_contains($host, $needle)) {
                return true;
            }
        }

        return false;
    }
}
