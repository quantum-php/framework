<?php

namespace Quantum\Tests\Unit\Logger\Enums;

use Quantum\Logger\Enums\LoggerType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class LoggerTypeTest extends TestCase
{
    public function testLoggerTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(LoggerType::class));
        $this->assertTrue(is_subclass_of(LoggerType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'SINGLE' => 'single',
            'DAILY' => 'daily',
            'MESSAGE' => 'message',
        ], array_column(LoggerType::cases(), 'value', 'name'));
    }
}
