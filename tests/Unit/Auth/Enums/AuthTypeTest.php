<?php

namespace Quantum\Tests\Unit\Auth\Enums;

use Quantum\Auth\Enums\AuthType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class AuthTypeTest extends TestCase
{
    public function testAuthTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(AuthType::class));
        $this->assertTrue(is_subclass_of(AuthType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'SESSION' => 'session',
            'JWT' => 'jwt',
        ], array_column(AuthType::cases(), 'value', 'name'));
    }
}
