<?php

namespace Quantum\Tests\Unit\Captcha\Enums;

use Quantum\Captcha\Enums\CaptchaType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class CaptchaTypeTest extends TestCase
{
    public function testCaptchaTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(CaptchaType::class));
        $this->assertTrue(is_subclass_of(CaptchaType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'HCAPTCHA' => 'hcaptcha',
            'RECAPTCHA' => 'recaptcha',
        ], array_column(CaptchaType::cases(), 'value', 'name'));
    }
}
