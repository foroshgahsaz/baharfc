<?php

namespace App\Support;

use GuzzleHttp\Exception\ClientException;
use Throwable;

final class IppanelApiError
{
    /**
     * @return array{message: ?string, message_code: ?string, errors: array<string, mixed>}
     */
    public static function fromThrowable(Throwable $exception): array
    {
        if (! $exception instanceof ClientException) {
            return ['message' => null, 'message_code' => null, 'errors' => []];
        }

        $response = $exception->getResponse();
        if ($response === null) {
            return ['message' => null, 'message_code' => null, 'errors' => []];
        }

        $payload = json_decode((string) $response->getBody(), true);
        if (! is_array($payload)) {
            return ['message' => null, 'message_code' => null, 'errors' => []];
        }

        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

        return [
            'message' => isset($meta['message']) ? (string) $meta['message'] : null,
            'message_code' => isset($meta['message_code']) ? (string) $meta['message_code'] : null,
            'errors' => is_array($meta['errors'] ?? null) ? $meta['errors'] : [],
        ];
    }

    /**
     * @param  array{message: ?string, message_code: ?string, errors: array<string, mixed>}  $apiError
     */
    public static function userMessage(array $apiError, string $fallback): string
    {
        $message = trim((string) ($apiError['message'] ?? ''));
        if ($message === '') {
            return $fallback;
        }

        if (self::mentionsSenderNumber($message)) {
            return 'خط ارسال (سرشماره) در IPPanel معتبر نیست یا به حساب شما تعلق ندارد. در «تنظیمات پیامک» آن را دقیقاً مثل پنل وارد کنید؛ مثال: ‎+983000505';
        }

        if (str_contains($message, 'پترن') || str_contains($message, 'pattern')) {
            return 'کد پترن یا نام متغیرهای OTP با IPPanel هم‌خوان نیست. کد پترن و نام متغیر (مثلاً code) را در تنظیمات پیامک اصلاح کنید.';
        }

        return $message;
    }

    private static function mentionsSenderNumber(string $message): bool
    {
        return str_contains($message, 'سرشماره')
            || str_contains($message, 'سر شماره')
            || str_contains($message, 'from_number')
            || str_contains($message, 'خط ارسال');
    }
}