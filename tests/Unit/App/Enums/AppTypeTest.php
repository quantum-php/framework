<?php

namespace Quantum\Tests\Unit\App\Enums;

use Quantum\App\Enums\AppType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class AppTypeTest extends TestCase
{
    public function testAppTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(AppType::class));
        $this->assertTrue(is_subclass_of(AppType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'WEB' => 'web',
            'CONSOLE' => 'console',
        ], array_column(AppType::cases(), 'value', 'name'));
    }
}
