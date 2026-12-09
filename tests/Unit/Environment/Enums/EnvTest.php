<?php

namespace Quantum\Tests\Unit\Environment\Enums;

use Quantum\Environment\Enums\Env;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class EnvTest extends TestCase
{
    public function testEnvIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(Env::class));
        $this->assertTrue(is_subclass_of(Env::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'PRODUCTION' => 'production',
            'STAGING' => 'staging',
            'DEVELOPMENT' => 'development',
            'TESTING' => 'testing',
            'LOCAL' => 'local',
        ], array_column(Env::cases(), 'value', 'name'));
    }
}
