<?php

namespace Quantum\Tests\Unit\RateLimit\Enums;

use Quantum\RateLimit\Enums\RateLimitType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class RateLimitTypeTest extends TestCase
{
    public function testRateLimitTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(RateLimitType::class));
        $this->assertTrue(is_subclass_of(RateLimitType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'FILE' => 'file',
            'REDIS' => 'redis',
        ], array_column(RateLimitType::cases(), 'value', 'name'));
    }
}
