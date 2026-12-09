<?php

namespace Quantum\Tests\Unit\Cache\Enums;

use Quantum\Cache\Enums\CacheType;
use PHPUnit\Framework\TestCase;
use BackedEnum;

class CacheTypeTest extends TestCase
{
    public function testCacheTypeIsAStringBackedEnum(): void
    {
        $this->assertTrue(enum_exists(CacheType::class));
        $this->assertTrue(is_subclass_of(CacheType::class, BackedEnum::class));
    }

    public function testCasesKeepTheirValues(): void
    {
        $this->assertSame([
            'FILE' => 'file',
            'DATABASE' => 'database',
            'MEMCACHED' => 'memcached',
            'REDIS' => 'redis',
        ], array_column(CacheType::cases(), 'value', 'name'));
    }
}
