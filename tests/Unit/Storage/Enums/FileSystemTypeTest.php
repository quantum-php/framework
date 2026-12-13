<?php

namespace Quantum\Tests\Unit\Storage\Enums;

use Quantum\Storage\Enums\FileSystemType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class FileSystemTypeTest extends TestCase
{
    public function testFileSystemTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(FileSystemType::class));
        $this->assertTrue(is_subclass_of(FileSystemType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'LOCAL' => 'local',
            'DROPBOX' => 'dropbox',
            'GDRIVE' => 'gdrive',
        ], array_column(FileSystemType::cases(), 'value', 'name'));
    }
}
