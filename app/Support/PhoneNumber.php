<?php

namespace App\Support;

class PhoneNumber
{
    public static function normalize(string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        if (! preg_match('/^09\d{9}$/', $digits)) {
            return null;
        }

        return $digits;
    }

    /**
     * شماره E.164 برای IPPanel (مثال: ‎+989121234567).
     */
    public static function toInternational(string $normalizedDomestic): ?string
    {
        $domestic = self::normalize($normalizedDomestic) ?? (preg_match('/^09\d{9}$/', $normalizedDomestic) ? $normalizedDomestic : null);

        if ($domestic === null) {
            return null;
        }

        return '+98'.substr($domestic, 1);
    }

    /**
     * خط ارسال IPPanel با فرمت E.164 (مثال: ‎+983000505 یا ‎+98BANK).
     */
    public static function normalizeIppanelLine(string $input): ?string
    {
        $input = trim($input);

        if ($input === '') {
            return null;
        }

        if (preg_match('/^\+98[A-Za-z][\w-]*$/', $input)) {
            return $input;
        }

        if (preg_match('/^\+98\d{8,12}$/', $input)) {
            return $input;
        }

        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (preg_match('/^98(3\d{6,11})$/', $digits)) {
            return '+'.$digits;
        }

        if (preg_match('/^0?3\d{6,11}$/', $digits)) {
            $line = ltrim($digits, '0');

            return '+98'.$line;
        }

        return null;
    }
}
