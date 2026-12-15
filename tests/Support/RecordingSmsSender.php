<?php

namespace Tests\Support;

use App\Contracts\SmsSender;

class RecordingSmsSender implements SmsSender
{
    /**
     * @var list<array{phone: string, message: string}>
     */
    public array $messages = [];

    public function send(string $phone, string $message): void
    {
        $this->messages[] = [
            'phone' => $phone,
            'message' => $message,
        ];
    }
}
