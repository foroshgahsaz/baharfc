<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use App\Support\PhoneNumber;
use App\Support\ShopSmsConfig;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Ippanel\Client;
use Ippanel\Responses\SendResponse;

class IppanelSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        $this->dispatch(fn ($client, $from, $recipient) => $client->sendWebservice($message, $from, [$recipient]), $phone);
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
        );
    }

    /**
     * @param  callable(Client, string, string): SendResponse  $sender
     */
    private function dispatch(callable $sender, string $phone): void
    {
        $recipient = PhoneNumber::toInternational($phone);

        if ($recipient === null) {
            throw new SmsDeliveryException('شماره گیرنده برای IPPanel معتبر نیست.');
        }

        $config = ShopSmsConfig::resolve();
        $from = $config->fromNumber;

        if ($from === '') {
            throw new SmsDeliveryException('شماره خط ارسال در تنظیمات پیامک تنظیم نشده است.');
        }

        try {
            $response = $sender($config->makeClient(), $from, $recipient);
        } catch (GuzzleException $exception) {
            Log::error('IPPanel SMS HTTP error', [
                'phone' => $phone,
                'exception' => $exception->getMessage(),
            ]);

            throw new SmsDeliveryException('ارسال پیامک با خطا مواجه شد. لطفاً بعداً تلاش کنید.');
        }

        $this->ensureSuccessful($response);
    }

    private function ensureSuccessful(SendResponse $response): void
    {
        if ($response->isSuccessful()) {
            return;
        }

        Log::warning('IPPanel SMS rejected', [
            'message' => $response->getMessage(),
            'code' => $response->getMessageCode(),
        ]);

        throw new SmsDeliveryException('ارسال پیامک توسط سرویس‌دهنده رد شد.');
    }
}
