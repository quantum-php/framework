<?php

namespace Quantum\Tests\Unit\Session\Enums;

use Quantum\Session\Enums\SessionType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class SessionTypeTest extends TestCase
{
    public function testSessionTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(SessionType::class));
        $this->assertTrue(is_subclass_of(SessionType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'NATIVE' => 'native',
            'DATABASE' => 'database',
        ], array_column(SessionType::cases(), 'value', 'name'));
    }
}
