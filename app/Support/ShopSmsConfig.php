<?php

namespace App\Support;

use App\Models\ShopSetting;
use App\Services\Ippanel\IppanelEdgeClient;
use Ippanel\Client;

final class ShopSmsConfig
{
    private static ?self $resolved = null;

    public function __construct(
        public readonly string $driver,
        public readonly ?string $apiKey,
        public readonly string $fromNumber,
        public readonly ?string $baseUrl,
        public readonly bool $otpEnabled,
        public readonly ?string $otpPatternCode,
        public readonly string $otpPatternParam,
        public readonly bool $orderPaidEnabled,
        public readonly ?string $orderPaidPatternCode,
        public readonly string $orderPaidParamOrder,
        public readonly string $orderPaidParamAmount,
        public readonly bool $orderShippedEnabled,
        public readonly ?string $orderShippedPatternCode,
        public readonly string $orderShippedParamOrder,
    ) {}

    public static function resolve(): self
    {
        if (self::$resolved !== null) {
            return self::$resolved;
        }

        $settings = ShopSetting::current();

        $driver = filled($settings->sms_driver ?? null)
            ? (string) $settings->sms_driver
            : (string) config('sms.driver', 'log');

        $apiKey = filled($settings->sms_ippanel_api_key ?? null)
            ? (string) $settings->sms_ippanel_api_key
            : self::optionalEnvString('IPPANEL_API_KEY');

        $fromNumber = filled($settings->sms_ippanel_from_number ?? null)
            ? (string) $settings->sms_ippanel_from_number
            : (string) config('sms.ippanel.from_number', '');

        $baseUrl = filled($settings->sms_ippanel_base_url ?? null)
            ? (string) $settings->sms_ippanel_base_url
            : (self::optionalEnvString('IPPANEL_BASE_URL') ?: (string) config('ippanel.base_url'));

        if (! SchemaGuard::hasColumn($settings->getTable(), 'sms_otp_enabled')) {
            return self::$resolved = new self(
                driver: $driver,
                apiKey: $apiKey,
                fromNumber: $fromNumber,
                baseUrl: $baseUrl,
                otpEnabled: true,
                otpPatternCode: config('sms.ippanel.login_pattern_code'),
                otpPatternParam: (string) config('sms.ippanel.login_pattern_param', 'code'),
                orderPaidEnabled: true,
                orderPaidPatternCode: null,
                orderPaidParamOrder: 'order_number',
                orderPaidParamAmount: 'amount',
                orderShippedEnabled: true,
                orderShippedPatternCode: null,
                orderShippedParamOrder: 'order_number',
            );
        }

        return self::$resolved = new self(
            driver: $driver,
            apiKey: $apiKey,
            fromNumber: $fromNumber,
            baseUrl: $baseUrl,
            otpEnabled: (bool) ($settings->sms_otp_enabled ?? true),
            otpPatternCode: filled($settings->sms_otp_pattern_code ?? null)
                ? (string) $settings->sms_otp_pattern_code
                : self::optionalEnvString('IPPANEL_LOGIN_PATTERN_CODE'),
            otpPatternParam: filled($settings->sms_otp_pattern_param ?? null)
                ? (string) $settings->sms_otp_pattern_param
                : (string) config('sms.ippanel.login_pattern_param', 'code'),
            orderPaidEnabled: (bool) ($settings->sms_order_paid_enabled ?? true),
            orderPaidPatternCode: filled($settings->sms_order_paid_pattern_code ?? null)
                ? (string) $settings->sms_order_paid_pattern_code
                : null,
            orderPaidParamOrder: (string) ($settings->sms_order_paid_param_order ?: 'order_number'),
            orderPaidParamAmount: (string) ($settings->sms_order_paid_param_amount ?: 'amount'),
            orderShippedEnabled: (bool) ($settings->sms_order_shipped_enabled ?? true),
            orderShippedPatternCode: filled($settings->sms_order_shipped_pattern_code ?? null)
                ? (string) $settings->sms_order_shipped_pattern_code
                : null,
            orderShippedParamOrder: (string) ($settings->sms_order_shipped_param_order ?: 'order_number'),
        );
    }

    public static function forget(): void
    {
        self::$resolved = null;
    }

    public function usesIppanel(): bool
    {
        return $this->driver === 'ippanel' && filled($this->apiKey);
    }

    public function makeClient(): Client
    {
        return new Client(
            (string) $this->apiKey,
            IppanelEdgeClient::normalizeBaseUrl($this->baseUrl),
        );
    }

    private static function optionalEnvString(string $key): ?string
    {
        $value = env($key);

        return filled($value) ? (string) $value : null;
    }
}
