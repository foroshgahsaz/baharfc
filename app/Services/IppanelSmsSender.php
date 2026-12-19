<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use App\Services\Ippanel\IppanelEdgeClient;
use App\Support\IppanelApiError;
use App\Support\PhoneNumber;
use App\Support\ShopSmsConfig;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Ippanel\Responses\SendResponse;

class IppanelSmsSender implements SmsSender
{
    public function __construct(
        private readonly IppanelEdgeClient $edge,
    ) {}
    public function send(string $phone, string $message): void
    {
        $this->dispatch(fn ($client, $from, $recipient) => $client->sendWebservice($message, $from, [$recipient]), $phone, 'webservice');
    }

    public function sendPattern(string $phone, string $patternCode, array $parameters): void
    {
        $mapped = [];
        foreach ($parameters as $key => $value) {
            $mapped[(string) $key] = is_scalar($value) || $value === null ? (string) $value : '';
        }

        $this->dispatch(
            fn ($client, $from, $recipient) => $client->sendPattern($patternCode, $from, $recipient, $mapped),
            $phone,
            'pattern',
            ['pattern' => $patternCode],
        );
    }

    /**
     * @param  callable(\Ippanel\Client, string, string): \Ippanel\Responses\SendResponse  $sender
     * @param  array<string, mixed>  $context
     */
    private function dispatch(callable $sender, string $phone, string $mode, array $context = []): void
    {
        $recipient = PhoneNumber::toInternational($phone);

        if ($recipient === null) {
            throw new SmsDeliveryException('شماره گیرنده برای IPPanel معتبر نیست.');
        }

        $config = ShopSmsConfig::resolve();
        $from = PhoneNumber::normalizeIppanelLine($config->fromNumber);

        if ($from === null) {
            throw new SmsDeliveryException(
                'خط ارسال در تنظیمات پیامک نامعتبر است. فرمت صحیح E.164 است، مثال: +983000505 (همان سرشمارهٔ فعال در IPPanel).',
            );
        }

        try {
            $response = $sender($config->makeClient(), $from, $recipient);
        } catch (GuzzleException $exception) {
            $apiError = IppanelApiError::fromThrowable($exception);

            Log::error('IPPanel SMS HTTP error', array_merge([
                'phone' => $phone,
                'mode' => $mode,
                'from_number' => $from,
                'recipient' => $recipient,
                'exception' => $exception->getMessage(),
                'ippanel_message' => $apiError['message'],
                'ippanel_code' => $apiError['message_code'],
                'ippanel_errors' => $apiError['errors'],
            ], $context));

            throw new SmsDeliveryException(
                IppanelApiError::userMessage(
                    $apiError,
                    'ارسال پیامک با خطا مواجه شد. لطفاً تنظیمات IPPanel را بررسی کنید.',
                    $from,
                    $this->allowedLinesForSenderError($config, $apiError),
                ),
            );
        }

        $this->ensureSuccessful($response, $config, $from, $mode, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function ensureSuccessful(SendResponse $response, ShopSmsConfig $config, string $from, string $mode, array $context = []): void
    {
        if ($response->isSuccessful()) {
            return;
        }

        $apiError = [
            'message' => $response->getMessage(),
            'message_code' => $response->getMessageCode(),
            'errors' => $response->getMessageParameters(),
        ];

        Log::warning('IPPanel SMS rejected', array_merge([
            'from_number' => $from,
            'mode' => $mode,
            'message' => $apiError['message'],
            'code' => $apiError['message_code'],
        ], $context));

        throw new SmsDeliveryException(
            IppanelApiError::userMessage(
                $apiError,
                'ارسال پیامک توسط سرویس‌دهنده رد شد.',
                $from,
                $this->allowedLinesForSenderError($config, $apiError),
            ),
        );
    }

    /**
     * @param  array{message: ?string, message_code: ?string, errors: array<string, mixed>}  $apiError
     * @return list<string>
     */
    private function allowedLinesForSenderError(ShopSmsConfig $config, array $apiError): array
    {
        $message = (string) ($apiError['message'] ?? '');
        if (! IppanelApiError::mentionsSenderNumber($message)) {
            return [];
        }

        return $this->edge->listAuthorizedLines($config);
    }
}