<?php

namespace App\Contracts;

interface SmsSender
{
    public function send(string $phone, string $message): void;

    /**
     * @param  array<string, scalar|null>  $parameters
     */
    public function sendPattern(string $phone, string $patternCode, array $parameters): void;
}
