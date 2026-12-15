<?php

namespace Tests\Support;

use App\Contracts\SmsSender;

class RecordingSmsSender implements SmsSender
{
    /**
     * @var list<array{phone: string, message: string}>
     */
    public array $messages = [];

    /**
     * @var list<array{phone: string, pattern: string, parameters: array<string, mixed>}>
     */
    public array $patterns = [];

    public function send(string $phone, string $message): void
    {
        $this->messages[] = [
            'phone' => $phone,
            'message' => $message,
        ];
    }

    public function sendPattern(string $phone, string $patternCode, array $parameters): void
    {
        $this->patterns[] = [
            'phone' => $phone,
            'pattern' => $patternCode,
            'parameters' => $parameters,
        ];
    }
}
