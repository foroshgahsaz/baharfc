<?php

namespace Tests\Unit;

use App\Services\Ippanel\IppanelEdgeClient;
use PHPUnit\Framework\TestCase;

class IppanelEdgeClientTest extends TestCase
{
    public function test_normalize_base_url_appends_api_after_v1(): void
    {
        $this->assertSame(
            'https://edge.ippanel.com/v1/api',
            IppanelEdgeClient::normalizeBaseUrl('https://edge.ippanel.com/v1'),
        );

        $this->assertSame(
            'https://edge.ippanel.com/v1/api',
            IppanelEdgeClient::normalizeBaseUrl('https://edge.ippanel.com/v1/api'),
        );
    }
}