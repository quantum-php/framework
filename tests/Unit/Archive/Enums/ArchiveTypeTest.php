<?php

namespace Quantum\Tests\Unit\Archive\Enums;

use Quantum\Archive\Enums\ArchiveType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class ArchiveTypeTest extends TestCase
{
    public function testArchiveTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(ArchiveType::class));
        $this->assertTrue(is_subclass_of(ArchiveType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'PHAR' => 'phar',
            'ZIP' => 'zip',
        ], array_column(ArchiveType::cases(), 'value', 'name'));
    }
}
