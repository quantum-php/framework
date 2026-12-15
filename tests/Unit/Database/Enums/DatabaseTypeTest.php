<?php

namespace Quantum\Tests\Unit\Database\Enums;

use Quantum\Database\Enums\DatabaseType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class DatabaseTypeTest extends TestCase
{
    public function testDatabaseTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(DatabaseType::class));
        $this->assertTrue(is_subclass_of(DatabaseType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'SLEEKDB' => 'sleekdb',
            'MYSQL' => 'mysql',
            'SQLITE' => 'sqlite',
            'PGSQL' => 'pgsql',
        ], array_column(DatabaseType::cases(), 'value', 'name'));
    }
}
