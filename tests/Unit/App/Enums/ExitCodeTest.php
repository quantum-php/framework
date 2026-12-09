<?php

namespace Quantum\Tests\Unit\App\Enums;

use Quantum\App\Enums\ExitCode;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class ExitCodeTest extends TestCase
{
    public function testExitCodeIsAnIntBackedEnum(): void
    {
        $this->assertTrue(enum_exists(ExitCode::class));
        $this->assertTrue(is_subclass_of(ExitCode::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'SUCCESS' => 0,
            'FAILURE' => 1,
            'INVALID' => 2,
        ], array_column(ExitCode::cases(), 'value', 'name'));
    }
}
