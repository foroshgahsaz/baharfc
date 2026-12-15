<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Exceptions\SmsDeliveryException;
use App\Support\PhoneNumber;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Ippanel\Client;
use Ippanel\Responses\SendResponse;

class IppanelSmsSender implements SmsSender
{
    public function __construct(
        private readonly Client $ippanel,
    ) {}

    public function send(string $phone, string $message): void
    {
        $recipient = PhoneNumber::toInternational($phone);

        if ($recipient === null) {
            throw new SmsDeliveryException('شماره گیرنده برای IPPanel معتبر نیست.');
        }

        $from = (string) config('sms.ippanel.from_number');

        if ($from === '') {
            throw new SmsDeliveryException('شماره خط ارسال (IPPANEL_FROM_NUMBER) تنظیم نشده است.');
        }

        $patternCode = config('sms.ippanel.login_pattern_code');

        try {
            if (filled($patternCode) && preg_match('/کد\s+ورود[^:]*:\s*(\d+)/u', $message, $matches)) {
                $response = $this->ippanel->sendPattern(
                    (string) $patternCode,
                    $from,
                    $recipient,
                    [
                        (string) config('sms.ippanel.login_pattern_param', 'code') => $matches[1],
                    ],
                );
            } else {
                $response = $this->ippanel->sendWebservice($message, $from, [$recipient]);
            }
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
