<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public function test_normalize_iran_mobile(): void
    {
        $this->assertSame('09121234567', PhoneNumber::normalize('0912 123 4567'));
        $this->assertSame('09121234567', PhoneNumber::normalize('+989121234567'));
        $this->assertSame('09121234567', PhoneNumber::normalize('9121234567'));
        $this->assertNull(PhoneNumber::normalize('12345'));
    }

    public function test_to_international(): void
    {
        $this->assertSame('+989121234567', PhoneNumber::toInternational('09121234567'));
        $this->assertSame('+989121234567', PhoneNumber::toInternational('+989121234567'));
    }

    public function test_normalize_ippanel_line(): void
    {
        $this->assertSame('+983000505', PhoneNumber::normalizeIppanelLine('+983000505'));
        $this->assertSame('+983000505', PhoneNumber::normalizeIppanelLine('983000505'));
        $this->assertSame('+983000505', PhoneNumber::normalizeIppanelLine('3000505'));
        $this->assertSame('+983000505', PhoneNumber::normalizeIppanelLine('03000505'));
        $this->assertSame('+98BANK', PhoneNumber::normalizeIppanelLine('+98BANK'));
        $this->assertNull(PhoneNumber::normalizeIppanelLine('abc'));
    }
}
