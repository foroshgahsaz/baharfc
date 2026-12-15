<?php

namespace App\Services;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::channel('single')->info('SMS', [
            'phone' => $phone,
            'message' => $message,
        ]);
    }

    public function sendPattern(string $phone, string $patternCode, array $parameters): void
    {
        Log::channel('single')->info('SMS Pattern', [
            'phone' => $phone,
            'pattern' => $patternCode,
            'parameters' => $parameters,
        ]);
    }
}
